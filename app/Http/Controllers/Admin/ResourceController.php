<?php

namespace App\Http\Controllers\Admin;

use App\Admin\Support\AdminResourceRegistry;
use App\Models\User;
use App\Rules\SafeRasterImage;
use App\Support\Locales;
use App\Support\UploadedMedia;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Controller;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class ResourceController extends Controller
{
    private array $newMediaPaths = [];

    private array $mediaToDelete = [];

    public function index(Request $request, string $resource): View
    {
        $resource = AdminResourceRegistry::find($resource);

        if ($resource['singleton']) {
            $record = $this->existingSingleton($resource);
            abort_unless($record || $resource['create'], 404);

            return $this->editor($resource, $record);
        }

        $filterRules = ['search' => ['nullable', 'string', 'max:255']];
        foreach ($resource['filters'] as $filter) {
            $filterRules[$filter['name']] = ['nullable', 'string', 'max:255'];
            if (($filter['type'] ?? 'text') === 'select') {
                $filterRules[$filter['name']][] = Rule::in(array_map('strval', array_keys(AdminResourceRegistry::options($filter))));
            }
        }
        $request->validate($filterRules);
        $modelClass = $resource['model'];
        $query = $modelClass::query();

        foreach ($resource['with'] as $relation) {
            $query->with($relation);
        }

        if (isset($resource['scope']) && is_callable($resource['scope'])) {
            $query = $this->invokeCallback($resource['scope'], [$query, $request]) ?? $query;
        }
        $canCreate = $resource['create'] && (! ($resource['singleton'] ?? false) || ! (clone $query)->exists());

        $this->applySearch($query, $resource, $request->string('search')->toString());
        $this->applyFilters($query, $resource, $request);

        if (isset($resource['default_sort'])) {
            $query->orderBy(
                $resource['default_sort']['column'],
                $resource['default_sort']['direction'] ?? 'asc',
            );
        }

        return view('admin.resources.index', [
            'resource' => $resource,
            'records' => $query->paginate(12)->withQueryString(),
            'pageTitle' => $resource['label'],
            'pageDescription' => $resource['description'],
            'currentPage' => $resource['key'],
            'canCreate' => $canCreate,
        ]);
    }

    public function create(string $resource): View|RedirectResponse
    {
        $resource = AdminResourceRegistry::find($resource);
        abort_unless($resource['create'], 404);

        if ($record = $this->existingSingleton($resource)) {
            return redirect()->to(route('admin.resources.edit', ['resource' => $resource['key'], 'record' => $record->getKey()], false));
        }

        return $this->editor($resource);
    }

    public function store(Request $request, string $resource): RedirectResponse
    {
        $resource = AdminResourceRegistry::find($resource);
        abort_unless($resource['create'], 404);

        if ($this->existingSingleton($resource)) {
            throw ValidationException::withMessages(['title' => 'Bu bo‘lim mavjud. Mavjud yozuvni tahrirlang.']);
        }

        $modelClass = $resource['model'];
        $record = new $modelClass;

        return $this->persist($request, $resource, $record, true);
    }

    public function edit(string $resource, int|string $record): View
    {
        $resource = AdminResourceRegistry::find($resource);
        $record = $this->resolveRecord($resource, $record);

        return $this->editor($resource, $record);
    }

    private function editor(array $resource, ?Model $record = null): View
    {
        return view('admin.resources.form', [
            'resource' => $resource,
            'record' => $record,
            'formData' => $this->formData($resource, $record),
            'isSingleton' => $resource['singleton'],
            'pageTitle' => $resource['singleton']
                ? $resource['label']
                : $resource['singular'].($record ? ' tahrirlash' : ' yaratish'),
            'pageDescription' => $resource['description'],
            'currentPage' => $resource['key'],
        ]);
    }

    public function update(Request $request, string $resource, int|string $record): RedirectResponse
    {
        $resource = AdminResourceRegistry::find($resource);
        $record = $this->resolveRecord($resource, $record);

        return $this->persist($request, $resource, $record, false);
    }

    public function destroy(string $resource, int|string $record): RedirectResponse
    {
        $resource = AdminResourceRegistry::find($resource);
        abort_unless($resource['delete'], 404);

        $record = $this->resolveRecord($resource, $record);
        $this->protectAdministrator($record, deleting: true);
        $media = $this->recordMedia($resource, $record);
        $record->delete();
        $media->each(fn (mixed $path) => $this->deleteManagedMedia($path));

        return redirect()
            ->to(route('admin.resources.index', ['resource' => $resource['key']], false))
            ->with('status', $resource['singular'].' o‘chirildi.');
    }

    private function persist(Request $request, array $resource, Model $record, bool $creating): RedirectResponse
    {
        $this->newMediaPaths = [];
        $this->mediaToDelete = [];

        try {
            DB::transaction(function () use ($request, $resource, $record): void {
                $payload = $this->validatedPayload($request, $resource, $record->exists ? $record : null);
                $this->protectAdministrator($record, $payload);

                if (array_key_exists('sort_order', $payload) && $payload['sort_order'] === null) {
                    $payload['sort_order'] = $record->getAttribute('sort_order') ?? 0;
                }

                $fillableNames = collect(array_merge(AdminResourceRegistry::fieldNames($resource), $resource['persist_fields'] ?? []))
                    ->reject(fn (string $field): bool => $field === 'role')
                    ->values()->all();

                $record->fill(Arr::only($payload, $fillableNames));
                $record->save();

                if (isset($resource['after_save']) && is_callable($resource['after_save'])) {
                    $this->invokeCallback($resource['after_save'], [$record, $payload, $request]);
                }
            });
        } catch (Throwable $exception) {
            foreach ($this->newMediaPaths as $path) {
                $this->deleteManagedMedia($path);
            }

            throw $exception;
        }

        $retained = $this->recordMedia($resource, $record)->all();
        collect($this->mediaToDelete)->unique()->reject(fn ($path) => in_array($path, $retained, true))
            ->each(fn ($path) => $this->deleteManagedMedia($path));

        $returnUrl = $resource['singleton']
            ? route('admin.resources.index', ['resource' => $resource['key']], false)
            : route('admin.resources.edit', ['resource' => $resource['key'], 'record' => $record->getKey()], false);

        return redirect()
            ->to($returnUrl)
            ->with('status', $creating ? $resource['singular'].' yaratildi.' : $resource['singular'].' saqlandi.');
    }

    private function resolveRecord(array $resource, int|string $id): Model
    {
        $modelClass = $resource['model'];
        $query = $modelClass::query();

        foreach ($resource['with'] as $relation) {
            $query->with($relation);
        }

        if (isset($resource['scope']) && is_callable($resource['scope'])) {
            $query = $this->invokeCallback($resource['scope'], [$query]) ?? $query;
        }

        return $query->findOrFail($id);
    }

    private function existingSingleton(array $resource): ?Model
    {
        if (! ($resource['singleton'] ?? false)) {
            return null;
        }

        $modelClass = $resource['model'];
        $query = $modelClass::query();
        if (isset($resource['scope'])) {
            $query = $this->invokeCallback($resource['scope'], [$query]) ?? $query;
        }

        return $query->first();
    }

    private function protectAdministrator(Model $record, array $payload = [], bool $deleting = false): void
    {
        if (! $record instanceof User || ! $record->exists) {
            return;
        }

        $removingAdmin = $deleting || (($payload['role'] ?? 'admin') !== 'admin' && $record->hasRole('admin'));

        if (! $removingAdmin) {
            return;
        }

        if ($record->getKey() === auth()->id()) {
            throw ValidationException::withMessages([
                'role' => 'Joriy admin akkauntini o‘chirish yoki admin huquqini olib tashlash mumkin emas.',
            ]);
        }

        if ($record->hasRole('admin') && ! User::role('admin')->whereKeyNot($record->getKey())->exists()) {
            throw ValidationException::withMessages([
                'role' => 'Kamida bitta admin akkaunti qolishi kerak.',
            ]);
        }
    }

    private function formData(array $resource, ?Model $record): array
    {
        $data = $resource['defaults'];

        foreach (AdminResourceRegistry::fields($resource) as $field) {
            $name = $field['name'] ?? null;

            if (! $name) {
                continue;
            }

            $value = $record?->{$name} ?? $data[$name] ?? null;

            if ($field['type'] === 'json' && is_array($value)) {
                $value = json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
            }

            if ($field['type'] === 'array_lines') {
                $value = is_array($value) ? implode(PHP_EOL, $value) : $value;
            }

            if ($field['type'] === 'images') {
                $value = Arr::wrap($value);
            }

            if ($field['type'] === 'datetime-local' && filled($value)) {
                $value = Carbon::parse($value)->format('Y-m-d\TH:i');
            }

            $data[$name] = $value;
        }

        if (isset($resource['prepare_form_data']) && is_callable($resource['prepare_form_data'])) {
            $data = $this->invokeCallback($resource['prepare_form_data'], [$record, $data]);
        }

        return $data;
    }

    private function validatedPayload(Request $request, array $resource, ?Model $record): array
    {
        $this->prepareAutomaticSlug($request, $resource, $record);
        $rules = [];

        foreach (AdminResourceRegistry::fields($resource) as $field) {
            $name = $field['name'] ?? null;

            if (! $name) {
                continue;
            }

            $fieldRules = $field['rules'] ?? ['nullable'];

            if (is_callable($fieldRules)) {
                $fieldRules = $this->invokeCallback($fieldRules, [$record, $resource, $request]);
            }

            $rules[$name] = $fieldRules;

            if (($field['type'] ?? 'text') === 'image') {
                $rules[$name] = array_merge(['bail'], $fieldRules, SafeRasterImage::rules());
            }

            if (($field['type'] ?? 'text') === 'images') {
                $rules[$name][] = 'max:20';
                $rules[$name.'.*'] = array_merge(['bail'], $field['file_rules'] ?? ['image', 'max:5120'], SafeRasterImage::rules());
            }

            if (($field['type'] ?? 'text') === 'translations') {
                $rules[$name.'.*'] = ['nullable', 'array'];
                $rules[$name.'.*.meta'] = ['nullable', 'array'];
                foreach ($field['fields'] ?? [] as $translationField) {
                    $rules[$name.'.*.'.$translationField['name']] = ['nullable', 'string', ($translationField['type'] ?? 'text') === 'textarea' ? 'max:10000' : 'max:255'];
                }
                foreach ($field['meta_fields'] ?? [] as $translationField) {
                    $rules[$name.'.*.meta.'.$translationField['name']] = ['nullable', 'string', ($translationField['type'] ?? 'text') === 'textarea' ? 'max:10000' : 'max:255'];
                }
            }

            if (($field['type'] ?? 'text') === 'list_items') {
                $rules[$name.'.*'] = ['array'];
                $rules[$name.'.*._remove'] = ['nullable', 'boolean'];
                foreach ($field['fields'] as $childField) {
                    $rules[$name.'.*.'.$childField['name']] = $childField['rules'];
                    if (($childField['type'] ?? 'text') === 'image') {
                        $rules[$name.'.*.'.$childField['name']] = array_merge(['bail'], $childField['rules'], SafeRasterImage::rules());
                    }
                }
            }
        }

        $data = $request->validate($rules);

        foreach (AdminResourceRegistry::fields($resource) as $field) {
            $name = $field['name'] ?? null;

            if (! $name) {
                continue;
            }

            $data[$name] = match ($field['type']) {
                'checkbox' => $request->boolean($name),
                'image' => $this->storeUploadedImage($request, $record, $name),
                'images' => $this->storeUploadedImages($request, $record, $name),
                'json' => blank($data[$name] ?? null) ? [] : json_decode($data[$name], true, 512, JSON_THROW_ON_ERROR),
                'translations' => $this->cleanTranslations($data[$name] ?? [], $field),
                'list_items' => $this->prepareListItems($request, $record, $field, $data[$name] ?? []),
                'array_lines' => collect(preg_split('/\r\n|\r|\n/', (string) ($data[$name] ?? '')))
                    ->map(fn (string $item): string => trim($item))
                    ->filter()
                    ->values()
                    ->all(),
                'datetime-local' => blank($data[$name] ?? null) ? null : Carbon::parse($data[$name]),
                'password' => blank($data[$name] ?? null) && $record ? null : ($data[$name] ?? null),
                default => $data[$name] ?? null,
            };

            if ($field['type'] === 'password' && $data[$name] === null) {
                unset($data[$name]);
            }
        }

        if (isset($resource['mutate_before_save']) && is_callable($resource['mutate_before_save'])) {
            $data = $this->invokeCallback($resource['mutate_before_save'], [$data, $record, $request]);
        }

        return $data;
    }

    private function prepareAutomaticSlug(Request $request, array $resource, ?Model $record): void
    {
        $titleField = match ($resource['key']) {
            'products' => 'name',
            'portfolio-items' => 'title',
            default => null,
        };

        if ($titleField === null) {
            return;
        }

        $slug = $request->input('slug');
        if ($slug !== null && (! is_string($slug) || trim($slug) !== '')) {
            return;
        }

        if ($record && is_string($record->slug) && $record->slug !== '') {
            $request->merge(['slug' => $record->slug]);

            return;
        }

        $title = $request->input($titleField);
        if (! is_string($title) || trim($title) === '' || mb_strlen($title) > 255) {
            return;
        }

        $base = Str::slug($title);
        $base = substr($base !== '' ? $base : ($resource['key'] === 'products' ? 'mahsulot' : 'ish'), 0, 255);
        $candidate = $base;
        $suffix = 2;
        $modelClass = $resource['model'];

        while ($modelClass::query()->where('slug', $candidate)->exists()) {
            $ending = '-'.$suffix++;
            $candidate = rtrim(substr($base, 0, 255 - strlen($ending)), '-').$ending;
        }

        $request->merge(['slug' => $candidate]);
    }

    private function applySearch(Builder $query, array $resource, string $search): void
    {
        if ($search === '' || empty($resource['search'])) {
            return;
        }

        $query->where(function (Builder $builder) use ($resource, $search): void {
            foreach ($resource['search'] as $column) {
                if (str_contains($column, '.')) {
                    [$relation, $nestedColumn] = explode('.', $column, 2);

                    $builder->orWhereHas($relation, function (Builder $relationQuery) use ($nestedColumn, $search): void {
                        $relationQuery->where($nestedColumn, 'like', '%'.$search.'%');
                    });

                    continue;
                }

                $builder->orWhere($column, 'like', '%'.$search.'%');
            }
        });
    }

    private function prepareListItems(Request $request, ?Model $record, array $field, array $input): array
    {
        $name = $field['name'];
        $existing = Arr::wrap(data_get($record?->meta, 'items', $field['default_items'] ?? []));
        $rows = [];

        foreach ($input as $index => $values) {
            if (filter_var($values['_remove'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
                continue;
            }

            $row = [];
            foreach ($field['fields'] as $child) {
                $childName = $child['name'];
                $row[$childName] = $child['type'] === 'image'
                    ? ($request->file($name.'.'.$index.'.'.$childName) ?? ($existing[$index][$childName] ?? null))
                    : trim((string) ($values[$childName] ?? ''));
            }

            if (collect($row)->every(fn (mixed $value): bool => blank($value))) {
                continue;
            }

            foreach ($field['fields'] as $child) {
                if (blank($row[$child['name']])) {
                    throw ValidationException::withMessages([$name.'.'.$index.'.'.$child['name'] => ($index + 1).'-karta: '.$child['label'].' maydonini to‘ldiring.']);
                }
            }
            $rows[$index] = $row;
        }

        if ($rows === []) {
            throw ValidationException::withMessages([$name => 'Kamida bitta to‘liq karta qo‘shing.']);
        }

        $retained = [];
        foreach ($rows as $index => &$row) {
            foreach ($field['fields'] as $child) {
                if ($child['type'] !== 'image') {
                    continue;
                }
                $key = $child['name'];
                if ($row[$key] instanceof UploadedFile) {
                    $row[$key] = $this->storeImageFile($row[$key], $name);
                }
                $retained[] = $row[$key];
            }
        }
        unset($row);

        foreach ($existing as $row) {
            foreach ($field['fields'] as $child) {
                $path = $child['type'] === 'image' ? ($row[$child['name']] ?? null) : null;
                if ($path && ! in_array($path, $retained, true)) {
                    $this->mediaToDelete[] = $path;
                }
            }
        }

        return array_values($rows);
    }

    private function cleanTranslations(mixed $translations, array $field): array
    {
        $allowedFields = collect($field['fields'] ?? [])->pluck('name')->filter()->all();
        $allowedMetaFields = collect($field['meta_fields'] ?? [])->pluck('name')->filter()->all();

        return collect(Arr::wrap($translations))
            ->only(array_values(array_diff(Locales::SUPPORTED, [Locales::DEFAULT])))
            ->map(function (mixed $localeValues) use ($allowedFields, $allowedMetaFields): array {
                $localeValues = Arr::wrap($localeValues);
                $clean = [];

                foreach ($allowedFields as $name) {
                    $value = trim((string) ($localeValues[$name] ?? ''));

                    if ($value !== '') {
                        $clean[$name] = $value;
                    }
                }

                foreach ($allowedMetaFields as $name) {
                    $value = trim((string) Arr::get($localeValues, 'meta.'.$name, ''));

                    if ($value !== '') {
                        $clean['meta'][$name] = $value;
                    }
                }

                return $clean;
            })
            ->filter()
            ->all();
    }

    private function applyFilters(Builder $query, array $resource, Request $request): void
    {
        foreach ($resource['filters'] as $filter) {
            $value = $request->input($filter['name']);

            if ($value === null || $value === '') {
                continue;
            }

            if (($filter['type'] ?? 'text') === 'text') {
                $query->where($filter['name'], 'like', '%'.$value.'%');

                continue;
            }

            $query->where($filter['name'], $value);
        }
    }

    private function invokeCallback(callable $callback, array $arguments): mixed
    {
        $reflection = new \ReflectionFunction(\Closure::fromCallable($callback));

        return $callback(...array_slice($arguments, 0, $reflection->getNumberOfParameters()));
    }

    private function storeUploadedImage(Request $request, ?Model $record, string $name): ?string
    {
        $currentValue = $this->currentFieldValue($record, $name);

        if ($request->hasFile($name)) {
            $newPath = $this->storeImageFile($request->file($name), $name);
            $this->mediaToDelete[] = $currentValue;

            return $newPath;
        }

        if ($request->boolean($this->clearFieldName($name))) {
            $this->mediaToDelete[] = $currentValue;

            return null;
        }

        return $currentValue;
    }

    private function storeUploadedImages(Request $request, ?Model $record, string $name): array
    {
        $existing = collect(Arr::wrap($record?->{$name}))
            ->filter(fn (mixed $path): bool => filled($path))
            ->values()
            ->all();

        if ($request->hasFile($name)) {
            foreach ($existing as $path) {
                $this->mediaToDelete[] = $path;
            }

            return collect(Arr::wrap($request->file($name)))
                ->filter(fn (mixed $file): bool => $file instanceof UploadedFile)
                ->map(fn (UploadedFile $file): string => $this->storeImageFile($file, $name))
                ->values()
                ->all();
        }

        if ($request->boolean($this->clearFieldName($name))) {
            foreach ($existing as $path) {
                $this->mediaToDelete[] = $path;
            }

            return [];
        }

        return $existing;
    }

    private function storeImageFile(UploadedFile $file, string $name): string
    {
        $path = $file->store('admin-uploads/'.$name, 'public');
        if (! is_string($path) || $path === '') {
            throw new RuntimeException(trans('storefront.image_storage_failed'));
        }
        $this->newMediaPaths[] = $path;

        return $path;
    }

    private function recordMedia(array $resource, Model $record): Collection
    {
        return collect(AdminResourceRegistry::fields($resource))->flatMap(function (array $field) use ($record): array {
            if (in_array($field['type'], ['image', 'images'], true)) {
                return Arr::wrap($this->currentFieldValue($record, $field['name']));
            }
            if ($field['type'] === 'list_items') {
                return collect(Arr::wrap(data_get($record->meta, 'items', [])))->flatMap(function ($row) use ($field): array {
                    return collect($field['fields'])->where('type', 'image')->map(fn ($child) => $row[$child['name']] ?? null)->filter()->all();
                })->all();
            }

            return [];
        })->filter()->unique()->values();
    }

    private function deleteManagedMedia(mixed $path): void
    {
        if (! is_string($path) || ! UploadedMedia::isManaged($path) || str_contains($path, '..') || str_contains($path, '\\')) {
            return;
        }

        Storage::disk('public')->delete($path);
    }

    private function clearFieldName(string $name): string
    {
        return 'clear_'.$name;
    }

    private function currentFieldValue(?Model $record, string $name): mixed
    {
        if (! $record) {
            return null;
        }

        $attributeValue = $record->getAttribute($name);

        if ($attributeValue !== null) {
            return $attributeValue;
        }

        $meta = Arr::wrap($record->getAttribute('meta'));

        return $meta[$name] ?? null;
    }
}
