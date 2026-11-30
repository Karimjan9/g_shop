<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use App\Support\CustomerContact;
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
            'items.*.id' => ['required', 'integer', 'min:1', 'distinct'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:99'],
        ], trans('storefront.validation'), trans('storefront.attributes'));

        $validated['phone'] = CustomerContact::normalizePhone($validated['phone']);
        $validated['items'] = array_map(fn (array $item): array => [
            'id' => (int) $item['id'],
            'quantity' => (int) $item['quantity'],
        ], $validated['items']);
        $fingerprintPayload = $validated;
        usort($fingerprintPayload['items'], fn (array $a, array $b): int => $a['id'] <=> $b['id']);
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

                foreach ($validated['items'] as $index => $item) {
                    $product = $products->get((int) $item['id']);

                    if (! $product || ! $product->is_active || ! $product->category?->is_active
                        || ! in_array($product->category->slug, CustomerContact::CATEGORY_SLUGS, true)) {
                        throw ValidationException::withMessages([
                            "items.$index.id" => trans('storefront.product_missing'),
                        ]);
                    }

                    $quantity = (int) $item['quantity'];
                    $madeToOrder = $product->is_made_to_order || $product->availability_mode === Product::AVAILABILITY_MADE_TO_ORDER;

                    if (! $madeToOrder && ($product->stock_status === Product::STOCK_OUT || $quantity > $product->stock_quantity)) {
                        throw ValidationException::withMessages([
                            "items.$index.quantity" => trans('storefront.quantity_unavailable'),
                        ]);
                    }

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
                        'material' => $product->material,
                        'size' => $product->size,
                        'color' => $product->color,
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
