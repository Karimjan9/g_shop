<?php

namespace App\Support;

use App\Models\Category;
use App\Models\ContentBlock;
use App\Models\Feedback;
use App\Models\PortfolioItem;
use App\Models\Product;
use App\Models\SiteSetting;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class GulzodaStorefront
{
    /** @var array<string, string|null> Rebuilt for each data() call. */
    private array $imageUrls = [];

    /** @var array<string, true> */
    private array $externalReferences = [];

    /** @var array<string, array|null> */
    private array $variantGroups = [];

    public function data(?string $locale = null): array
    {
        // Keep this work local to a single render. A reused service must see
        // newly uploaded/deleted files, admin edits, prices and stock changes.
        $this->imageUrls = [];
        $this->variantGroups = [];
        $this->externalReferences = array_fill_keys(array_map(
            static fn (string $file): string => config('gulzoda.asset_path').$file,
            [
                ...array_column(config('gulzoda-collection.products', []), 'image'),
                ...array_column(config('gulzoda-collection.portfolio', []), 'image'),
                'aksessuar-gul-kashtali-xaltacha.jpg',
            ],
        ), true);
        $locale = Locales::isSupported($locale) ? $locale : Locales::current();
        $config = config('gulzoda', []);
        $config = array_replace_recursive($config, Arr::get($config, 'translations.'.$locale, []));
        $settings = SiteSetting::query()->where('is_public', true)->where('key', 'like', 'gulzoda.%')->get(['key', 'value', 'type'])->keyBy('key');
        $blocks = ContentBlock::query()->orderBy('sort_order')->get();
        $activeBlocks = $blocks->where('is_active', true);
        $databaseCategories = Category::query()->whereIn('slug', array_keys($config['categories']))->get()->keyBy('slug');
        $products = $this->products($locale, $databaseCategories);
        $categories = $this->categories($locale, $config, $products, $databaseCategories);
        $content = $this->content($locale, $config, $activeBlocks);
        $reviews = $this->reviews($locale, $config);
        $contact = $this->contact($locale, $config, $activeBlocks, $settings);

        return [
            'locale' => $locale,
            'locales' => ['uz' => 'O‘zbek', 'ru' => 'Русский', 'en' => 'English'],
            'brand' => ['name' => 'Gulzoda', 'focus' => 'kashtachilik'],
            'categories' => $categories,
            'products' => $products,
            'portfolio' => $this->portfolio($locale, $content['gallery'] ?? []),
            'reviews' => $reviews,
            'contact' => $contact,
            'content' => $content,
            'visibility' => $this->visibility($config, $blocks),
            'flags' => [
                'sample_prices' => $this->setting($settings, 'sample_prices', collect($products)->contains('demo', true)),
                'sample_contact' => $contact['demo'],
                'sample_reviews' => collect($reviews)->contains('demo', true),
            ],
        ];
    }

    private function products(string $locale, Collection $categories): array
    {
        $activeCategories = $categories->where('is_active', true)->keyBy('id');

        return Product::query()->where('is_active', true)->whereIn('category_id', $activeCategories->keys())
            ->orderByDesc('is_featured')->orderByDesc('updated_at')->orderBy('id')->get()
            ->map(function (Product $product) use ($locale, $activeCategories): ?array {
                $category = $activeCategories->get($product->category_id);
                $images = collect([$product->main_image, ...(is_array($product->gallery) ? $product->gallery : [])])
                    ->map(fn ($path) => $this->image($path))->filter()->unique()->values()->all();
                if ($images === []) {
                    return null;
                }

                $madeToOrder = $product->is_made_to_order || $product->availability_mode === Product::AVAILABILITY_MADE_TO_ORDER;

                $optionsKey = serialize($product->variant_options);
                if (! array_key_exists($optionsKey, $this->variantGroups)) {
                    try {
                        $this->variantGroups[$optionsKey] = ProductOptions::groups($product, $locale);
                    } catch (ValidationException) {
                        $this->variantGroups[$optionsKey] = null;
                    }
                }
                $variantOptions = $this->variantGroups[$optionsKey];
                if ($variantOptions === null) {
                    return null;
                }

                return [
                    'id' => (string) $product->getKey(), 'sku' => $product->sku,
                    'name' => $product->translated('name', $locale),
                    'category' => $category->slug,
                    'category_name' => $category->translated('name', $locale),
                    'price' => (int) $product->price,
                    'old_price' => $product->old_price === null ? null : (int) $product->old_price,
                    'images' => $images,
                    'description' => $product->translated('full_description', $locale, $product->translated('short_description', $locale, '')),
                    'short_description' => $product->translated('short_description', $locale, ''),
                    'story' => $product->translated('product_story', $locale, ''),
                    'featured' => (bool) $product->is_featured,
                    'material' => $product->translated('material', $locale, ''),
                    'size' => $product->translated('size', $locale, ''),
                    'color' => $product->translated('color', $locale, ''),
                    'method' => $product->translated('craftsmanship_method', $locale, ''),
                    'variant_options' => $variantOptions,
                    'lead_time' => $product->translated('production_time', $locale, ''),
                    'stock_quantity' => (int) $product->stock_quantity,
                    'stock_status' => $product->stock_status,
                    'availability' => $madeToOrder ? Product::AVAILABILITY_MADE_TO_ORDER : Product::AVAILABILITY_AVAILABLE,
                    'is_made_to_order' => $madeToOrder,
                    'custom_order_available' => (bool) $product->custom_order_available,
                    'delivery_available' => (bool) $product->delivery_available,
                    'can_order' => $madeToOrder || ($product->stock_status !== Product::STOCK_OUT && $product->stock_quantity > 0),
                    'demo' => $this->isSampleProduct($product),
                    'external' => $this->isExternalReference($images[0]),
                ];
            })->filter()->values()->all();
    }

    private function categories(string $locale, array $config, array $products, Collection $databaseCategories): array
    {
        $productsByCategory = collect($products)->groupBy('category');

        return collect($config['categories'])->map(function (array $category, string $slug) use ($locale, $config, $productsByCategory, $databaseCategories): array {
            $record = $databaseCategories->get($slug);
            $items = $productsByCategory->get($slug, collect());

            return [
                'id' => $slug,
                'name' => $record?->translated('name', $locale) ?: ($category[$locale] ?? $category['name']),
                'note' => $record?->translated('description', $locale) ?: ($category['notes'][$locale] ?? $category['note']),
                'image' => $this->image($config['asset_path'].$category['image']) ?? $items->first()['images'][0] ?? null,
                'count' => $items->count(),
            ];
        })->values()->all();
    }

    private function content(string $locale, array $config, Collection $blocks): array
    {
        $content = $config['content'];

        foreach ($content as $key => $fallback) {
            $block = $blocks->firstWhere('key', 'gulzoda-'.str_replace('_', '-', $key));
            if (! $block && in_array($key, ['hero', 'about'], true)) {
                $type = $key === 'hero' ? ContentBlock::TYPE_BANNER : ContentBlock::TYPE_ABOUT;
                $block = $blocks->first(fn (ContentBlock $item) => $item->type === $type && $this->belongsToGulzoda($item));
            }
            if (! $block) {
                continue;
            }
            if (array_is_list($fallback)) {
                $items = $block->translatedMeta('items', $locale);
                if ($items !== null) {
                    $content[$key] = $this->listItems($key, $items);
                }

                continue;
            }
            $localizedMeta = Arr::get($block->translations ?? [], $locale.'.meta', []);
            $content[$key] = array_replace_recursive($fallback, $block->meta ?? [], is_array($localizedMeta) ? $localizedMeta : []);
            foreach (['title' => 'title', 'subtitle' => 'eyebrow', 'content' => 'text'] as $attribute => $target) {
                $content[$key][$target] = $block->translated($attribute, $locale, $fallback[$target] ?? '');
            }
            if ($image = $this->image($block->image)) {
                // The approved artwork is a complete reference sheet, cropped by
                // the selected design. It must not replace the hero as a photo.
                if ($key === 'hero' && $image === '/design/gulzoda/assets/approved-atelier-reference.png') {
                    unset($content[$key]['image']);
                } else {
                    $content[$key]['image'] = $image;
                }
            }
            if (filled($block->link) && str_starts_with($block->link, '#')) {
                $content[$key]['primary_link'] = $block->link;
            }
            foreach ($fallback as $field => $value) {
                if (is_string($value) && ! is_string($content[$key][$field] ?? null)) {
                    $content[$key][$field] = $value;
                }
                if (str_ends_with($field, 'image')) {
                    $content[$key][$field] = $this->image($content[$key][$field] ?? null) ?? $this->image($value);
                }
                if (str_ends_with($field, '_link') && ! preg_match('/^#[a-zA-Z][a-zA-Z0-9_-]*$/', $content[$key][$field])) {
                    $content[$key][$field] = $value;
                }
            }
            if (array_key_exists('image', $content[$key])) {
                $image = $this->image($content[$key]['image']);
                if ($key === 'hero' && $image === '/design/gulzoda/assets/approved-atelier-reference.png') {
                    unset($content[$key]['image']);
                } else {
                    $content[$key]['image'] = $image;
                }
            }
        }

        return $content;
    }

    private function visibility(array $config, Collection $blocks): array
    {
        $visibility = [];
        foreach ([...array_keys($config['content']), 'contact', 'portfolio', 'reviews', 'featured', 'catalog', 'order'] as $section) {
            $block = $blocks->firstWhere('key', 'gulzoda-'.str_replace('_', '-', $section));
            $visibility[$section] = $block ? (bool) $block->is_active : true;
        }

        return $visibility;
    }

    private function listItems(string $section, mixed $items): array
    {
        if (! is_array($items)) {
            return [];
        }
        $result = [];
        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }
            if (in_array($section, ['gallery', 'craft_gallery'], true)) {
                $image = $this->image($item['image'] ?? null);
                if ($image) {
                    $result[] = ['image' => $image, 'title' => is_string($item['title'] ?? null) ? $item['title'] : ''];
                }
            } else {
                [$title, $text] = $section === 'faq' ? ['question', 'answer'] : ['title', 'text'];
                if (is_string($item[$title] ?? null) && trim($item[$title]) !== '' && is_string($item[$text] ?? null)) {
                    $result[] = [$title => $item[$title], $text => $item[$text]];
                }
            }
        }

        return $result;
    }

    private function portfolio(string $locale, array $fallback): array
    {
        $items = PortfolioItem::query()->where('is_active', true)->orderByDesc('is_featured')->orderBy('sort_order')->get()
            ->map(function (PortfolioItem $item) use ($locale): ?array {
                $image = $this->image($item->cover_image);
                if (! $image) {
                    return null;
                }

                return [
                    'id' => (string) $item->getKey(), 'title' => $item->translated('title', $locale),
                    'type' => $item->translated('project_type', $locale, ''),
                    'description' => $item->translated('description', $locale, $item->translated('excerpt', $locale, '')),
                    'image' => $image,
                    'images' => collect([$image, ...(is_array($item->gallery) ? $item->gallery : [])])->map(fn ($path) => $this->image($path))->filter()->unique()->values()->all(),
                    'featured' => (bool) $item->is_featured,
                    'external' => $this->isExternalReference($image),
                ];
            })->filter()->values()->all();

        if ($items !== [] || PortfolioItem::query()->exists()) {
            return $items;
        }

        return collect($fallback)->map(fn (array $item, int $index) => [
            'id' => 'collection-'.$index, 'title' => $item['title'], 'type' => '', 'description' => '',
            'image' => $item['image'], 'images' => [$item['image']], 'featured' => false,
        ])->all();
    }

    private function reviews(string $locale, array $config): array
    {
        $reviews = Feedback::query()->where('is_approved', true)
            ->where(fn ($query) => $query->whereNull('published_at')->orWhere('published_at', '<=', now()))
            ->orderByDesc('is_featured')->orderByDesc('published_at')->orderByDesc('created_at')->limit(12)->get()
            ->map(fn (Feedback $feedback) => [
                'id' => (string) $feedback->getKey(), 'name' => $feedback->translated('customer_name', $locale),
                'city' => $feedback->translated('city', $locale, ''), 'quote' => $feedback->translated('content', $locale),
                'rating' => max(1, min(5, (int) $feedback->rating)),
                'published_at' => $feedback->published_at?->toIso8601String(), 'demo' => false,
            ])->all();

        return $reviews !== [] ? $reviews : $config['demo_reviews'];
    }

    private function contact(string $locale, array $config, Collection $blocks, Collection $settings): array
    {
        $contact = $config['contact'];
        $block = $blocks->firstWhere('key', 'gulzoda-contact') ?: $blocks->first(fn (ContentBlock $item) => $item->type === ContentBlock::TYPE_CONTACT && $this->belongsToGulzoda($item));
        if ($block) {
            foreach (['phone' => 'phone_value', 'telegram' => 'telegram_value', 'instagram' => 'instagram_value', 'address' => 'address_value', 'hours' => 'hours_value'] as $field => $metaKey) {
                $contact[$field] = $block->translatedMeta($metaKey, $locale, $contact[$field]);
            }
            $contact['demo'] = (bool) Arr::get($block->meta ?? [], 'is_demo', true);
            foreach (['lat' => 'map_latitude', 'lng' => 'map_longitude', 'zoom' => 'map_zoom'] as $field => $metaKey) {
                $contact['map'][$field] = Arr::get($block->meta ?? [], $metaKey, $contact['map'][$field]);
            }
            $contact['map']['query'] = Arr::get($block->meta ?? [], 'map_query', '');
            foreach (['telegram', 'instagram'] as $social) {
                $contact[$social.'_url'] = Arr::get($block->meta ?? [], $social.'_url');
            }
        }
        $contact = array_replace_recursive($contact, (array) $this->setting($settings, 'contact', []));
        foreach (['phone', 'telegram', 'instagram', 'address', 'hours'] as $field) {
            $contact[$field] = $this->setting($settings, $field, $contact[$field]);
            if (! is_string($contact[$field])) {
                $contact[$field] = $config['contact'][$field];
            }
        }
        $contact['demo'] = (bool) $this->setting($settings, 'contact_demo', $contact['demo']);
        if (! $contact['demo']) {
            foreach (['phone', 'telegram', 'instagram', 'address', 'hours'] as $field) {
                $sampleValues = [$config['contact'][$field], config('gulzoda.contact.'.$field)];
                foreach ($sampleValues as $sample) {
                    $actual = $field === 'phone' ? preg_replace('/\D/', '', $contact[$field]) : trim($contact[$field]);
                    $example = $field === 'phone' ? preg_replace('/\D/', '', $sample) : trim($sample);
                    if (Str::lower($actual) === Str::lower($example)) {
                        $contact[$field] = '';
                    }
                }
            }
        }
        $contact['phone_url'] = $contact['demo'] || $contact['phone'] === '' ? null : 'tel:'.preg_replace('/[^+\d]/', '', $contact['phone']);
        foreach (['telegram' => 'https://t.me/', 'instagram' => 'https://www.instagram.com/'] as $field => $prefix) {
            $url = filled($contact[$field.'_url'] ?? null) ? $contact[$field.'_url'] : $contact[$field];
            $contact[$field.'_url'] = $contact['demo'] ? null : $this->socialUrl($url, $prefix);
            if (str_contains((string) $contact[$field.'_url'], 'gulzoda_atelier_test')) {
                $contact[$field.'_url'] = null;
            }
        }
        // A verified bot can be live while phone/address/social samples remain marked as demo.
        $contact['telegram_is_bot'] = false;
        $botUsername = config('gulzoda.telegram_bot_username', '');
        if (empty($contact['telegram_url']) && is_string($botUsername) && preg_match('/\A[A-Za-z][A-Za-z0-9_]{4,31}\z/', $botUsername) && str_ends_with(strtolower($botUsername), 'bot')) {
            $contact['telegram'] = '@'.$botUsername;
            $contact['telegram_url'] = 'https://t.me/'.$botUsername;
            $contact['telegram_is_bot'] = true;
        }
        $contact['map'] = is_array($contact['map']) ? array_replace($config['contact']['map'], $contact['map']) : $config['contact']['map'];
        $zoom = is_numeric($contact['map']['zoom']) ? max(1, min(19, (int) $contact['map']['zoom'])) : 13;
        $lat = is_numeric($contact['map']['lat']) ? (float) $contact['map']['lat'] : null;
        $lng = is_numeric($contact['map']['lng']) ? (float) $contact['map']['lng'] : null;
        $sampleMap = $lat !== null && $lng !== null && abs($lat - $config['contact']['map']['lat']) < 0.000001 && abs($lng - $config['contact']['map']['lng']) < 0.000001;
        $validCoordinates = $lat !== null && $lng !== null && abs($lat) <= 90 && abs($lng) <= 180 && ($contact['demo'] || ! $sampleMap);
        $addressQuery = $contact['map']['query'] ?? '';
        $addressQuery = is_string($addressQuery) ? trim($addressQuery) : '';
        if ($validCoordinates) {
            $query = $lat.','.$lng;
            $contact['map'] = [
                'lat' => $lat, 'lng' => $lng, 'zoom' => $zoom,
                'embed_url' => 'https://www.google.com/maps?q='.rawurlencode($query).'&z='.$zoom.'&output=embed',
                'url' => 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($query),
            ];
        } elseif (! $contact['demo'] && $contact['address'] !== '' && $addressQuery !== '' && mb_strlen($addressQuery) <= 500) {
            // An address search never claims that a house's exact coordinates are known.
            $contact['map'] = [
                'mode' => 'search', 'query' => $addressQuery, 'lat' => null, 'lng' => null, 'zoom' => $zoom,
                'embed_url' => 'https://www.google.com/maps?q='.rawurlencode($addressQuery).'&z='.$zoom.'&output=embed',
                'url' => 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($addressQuery),
            ];
        } else {
            $contact['map'] = null;
        }

        return $contact;
    }

    private function belongsToGulzoda(ContentBlock $block): bool
    {
        return str_starts_with($block->key, 'gulzoda-') || (bool) Arr::get($block->meta, 'gulzoda')
            || str_contains(Str::lower($block->title.' '.$block->subtitle.' '.$block->content), 'gulzoda')
            || ($block->type === ContentBlock::TYPE_CONTACT && array_key_exists('is_demo', $block->meta ?? []));
    }

    private function setting(Collection $settings, string $key, mixed $fallback): mixed
    {
        $setting = $settings->get('gulzoda.'.$key);
        if (! $setting || $setting->value === null) {
            return $fallback;
        }
        if ($setting->type === 'json') {
            return json_decode($setting->value, true) ?? $fallback;
        }
        if (is_bool($fallback)) {
            return filter_var($setting->value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? $fallback;
        }

        return $setting->value;
    }

    private function socialUrl(mixed $value, string $prefix): ?string
    {
        if (! is_string($value)) {
            return null;
        }
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }
        if (preg_match('/^@[a-zA-Z0-9_.]+$/', $value)) {
            return $prefix.ltrim($value, '@');
        }
        // Browsers treat a backslash as a slash in an HTTPS URL, whereas
        // parse_url can interpret it as userinfo before an allowed host.
        if (preg_match('/[\x00-\x20\x7f\\\\]/', $value) || filter_var($value, FILTER_VALIDATE_URL) === false) {
            return null;
        }
        $parts = parse_url($value);
        $host = strtolower($parts['host'] ?? '');
        $allowedHosts = $prefix === 'https://t.me/' ? ['t.me', 'telegram.me'] : ['instagram.com', 'www.instagram.com'];

        return strtolower($parts['scheme'] ?? '') === 'https'
            && ! isset($parts['user']) && ! isset($parts['pass'])
            && (! isset($parts['port']) || $parts['port'] === 443)
            && in_array($host, $allowedHosts, true) ? $value : null;
    }

    private function isSampleProduct(Product $product): bool
    {
        return preg_match('/^GZ-\d{3}$/', (string) $product->sku) === 1 && $product->slug === 'gulzoda-'.Str::lower($product->sku);
    }

    private function isExternalReference(string $image): bool
    {
        return isset($this->externalReferences[$image]);
    }

    private function image(mixed $path): ?string
    {
        if (! is_string($path)) {
            return null;
        }
        $url = UploadedMedia::url($path);
        if (! $url || ! str_starts_with($url, '/') || str_starts_with($url, '//') || str_contains(rawurldecode($url), '..') || str_contains($url, '?') || str_contains($url, '#') || str_contains(rawurldecode($url), "\0") || str_contains($url, '\\')) {
            return null;
        }
        if (array_key_exists($url, $this->imageUrls)) {
            return $this->imageUrls[$url];
        }
        if (str_starts_with($url, '/storage/')) {
            return $this->imageUrls[$url] = Storage::disk('public')->exists(substr($url, 9)) ? $url : null;
        }

        return $this->imageUrls[$url] = is_file(public_path(ltrim($url, '/'))) ? $url : null;
    }
}
