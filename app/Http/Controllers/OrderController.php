<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use App\Support\CustomerContact;
use App\Support\ProductOptions;
use App\Support\SubmissionKey;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'client_request_id' => ['nullable', 'uuid'],
            'customer_name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:30', 'regex:'.CustomerContact::PHONE_PATTERN],
            'telegram' => ['nullable', 'string', 'max:120'],
            'instagram' => ['nullable', 'string', 'max:120'],
            'address' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.id' => ['required', 'integer', 'min:1'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:99'],
            'items.*.options' => ['sometimes', 'array:material,size,color,method', 'max:4'],
            'items.*.options.*' => ['required', 'string', 'max:64', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/D'],
        ], [
            ...trans('storefront.validation'),
            'items.*.options.array' => trans('storefront.options_invalid'),
            'items.*.options.*.regex' => trans('storefront.options_invalid'),
        ], trans('storefront.attributes'));

        $validated['phone'] = CustomerContact::normalizePhone($validated['phone']);
        $validated['items'] = array_map(function (array $item): array {
            $normalized = ['id' => (int) $item['id'], 'quantity' => (int) $item['quantity']];
            if (! empty($item['options'])) {
                ksort($item['options']);
                $normalized['options'] = $item['options'];
            }

            return $normalized;
        }, $validated['items']);
        $seenLines = [];
        foreach ($validated['items'] as $index => $item) {
            $lineKey = $item['id'].'|'.json_encode($item['options'] ?? [], JSON_THROW_ON_ERROR);
            if (isset($seenLines[$lineKey])) {
                throw ValidationException::withMessages([
                    "items.$index.id" => trans('storefront.options_duplicate'),
                    'items.'.$seenLines[$lineKey].'.id' => trans('storefront.options_duplicate'),
                ]);
            }
            $seenLines[$lineKey] = $index;
        }
        $fingerprintPayload = $validated;
        usort($fingerprintPayload['items'], fn (array $a, array $b): int => ($a['id'] <=> $b['id']) ?: strcmp(
            json_encode($a['options'] ?? [], JSON_THROW_ON_ERROR),
            json_encode($b['options'] ?? [], JSON_THROW_ON_ERROR),
        ));
        $key = $validated['client_request_id'] ?? null;
        $hash = SubmissionKey::fingerprint($fingerprintPayload);

        if ($existing = SubmissionKey::existing(Order::class, $key, $hash)) {
            return $this->submitted($existing, 200);
        }

        try {
            $order = DB::transaction(function () use ($validated, $key, $hash): Order {
                $products = Product::query()
                    ->with('category')
                    ->whereIn('id', array_column($validated['items'], 'id'))
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                $snapshots = [];
                $productQuantities = [];
                foreach ($validated['items'] as $item) {
                    $productQuantities[$item['id']] = ($productQuantities[$item['id']] ?? 0) + $item['quantity'];
                }

                foreach ($validated['items'] as $index => $item) {
                    $product = $products->get((int) $item['id']);

                    if (! $product || ! $product->is_active || ! $product->category?->is_active
                        || ! in_array($product->category->slug, CustomerContact::CATEGORY_SLUGS, true)) {
                        throw ValidationException::withMessages([
                            "items.$index.id" => trans('storefront.product_missing'),
                        ]);
                    }

                    $quantity = (int) $item['quantity'];
                    $aggregateQuantity = $productQuantities[$product->id];
                    $madeToOrder = $product->is_made_to_order || $product->availability_mode === Product::AVAILABILITY_MADE_TO_ORDER;

                    if ($aggregateQuantity > 99) {
                        throw ValidationException::withMessages([
                            "items.$index.quantity" => trans('storefront.quantity_limit'),
                        ]);
                    }

                    if (! $madeToOrder && ($product->stock_status === Product::STOCK_OUT || $aggregateQuantity > $product->stock_quantity)) {
                        throw ValidationException::withMessages([
                            "items.$index.quantity" => trans('storefront.quantity_unavailable'),
                        ]);
                    }

                    $selectedOptions = ProductOptions::selection($product, $item['options'] ?? [], "items.$index.options");

                    $images = array_values(array_unique(array_filter(array_merge(
                        [$product->main_image],
                        array_filter($product->gallery ?? [], 'is_string'),
                    ))));

                    $snapshots[] = [
                        'product_id' => (string) $product->id,
                        'product_title' => $product->name,
                        'category_label' => $product->category->name,
                        'image_label' => 'Asosiy surat',
                        'short_description' => $product->short_description,
                        'full_description' => $product->full_description,
                        'material' => $selectedOptions['material']['label'] ?? $product->material,
                        'size' => $selectedOptions['size']['label'] ?? $product->size,
                        'color' => $selectedOptions['color']['label'] ?? $product->color,
                        'selected_options' => $selectedOptions,
                        'availability' => $madeToOrder ? 'Buyurtma asosida' : 'Mavjud',
                        'lead_time' => $product->production_time,
                        'images' => $images,
                        'unit_price' => (int) $product->price,
                        'quantity' => $quantity,
                        'total_price' => (int) $product->price * $quantity,
                    ];
                }

                $customer = CustomerContact::saveCustomer($validated);

                $order = Order::create([
                    'customer_id' => $customer->id,
                    'order_number' => $this->generateOrderNumber(),
                    'client_request_id' => $key,
                    'request_hash' => $hash,
                    'customer_name' => $validated['customer_name'],
                    'phone' => $validated['phone'],
                    'telegram' => $validated['telegram'] ?? null,
                    'instagram' => $validated['instagram'] ?? null,
                    'address' => $validated['address'] ?? null,
                    'notes' => $validated['notes'] ?? null,
                    'status' => Order::STATUS_NEW,
                    'shipping_status' => Order::SHIPPING_PENDING,
                    'total_items' => array_sum(array_column($snapshots, 'quantity')),
                    'total_amount' => array_sum(array_column($snapshots, 'total_price')),
                ]);

                $order->items()->createMany($snapshots);

                return $order;
            });
        } catch (QueryException $exception) {
            if ($existing = SubmissionKey::existing(Order::class, $key, $hash)) {
                return $this->submitted($existing, 200);
            }

            throw $exception;
        }

        return $this->submitted($order);
    }

    private function submitted(Order $order, int $status = 201): JsonResponse
    {
        $order->loadMissing('items');

        return response()->json([
            'message' => trans('storefront.order_received'),
            'order_number' => $order->order_number,
            'status' => $order->status,
            'total_items' => (int) $order->total_items,
            'total_amount' => (int) $order->total_amount,
            'items' => $order->items->map(fn ($item): array => [
                'id' => $item->product_id,
                'name' => $item->product_title,
                'quantity' => (int) $item->quantity,
                'price' => (int) $item->unit_price,
                'total' => (int) $item->total_price,
                'selected_options' => (object) ($item->selected_options ?? []),
            ])->values(),
        ], $status);
    }

    protected function generateOrderNumber(): string
    {
        do {
            $number = 'GZ-'.now()->format('Ymd').'-'.Str::upper(Str::random(6));
        } while (Order::query()->where('order_number', $number)->exists());

        return $number;
    }
}
