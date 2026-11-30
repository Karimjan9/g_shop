<?php

namespace App\Http\Controllers;

use App\Models\CustomOrder;
use App\Rules\SafeRasterImage;
use App\Support\CustomerContact;
use App\Support\SubmissionKey;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class CustomOrderController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'client_request_id' => ['nullable', 'uuid'],
            'customer_name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:30', 'regex:'.CustomerContact::PHONE_PATTERN],
            'telegram' => ['nullable', 'string', 'max:120'],
            'type' => ['required', Rule::in(['custom', 'consultation'])],
            'category' => ['nullable', Rule::in(CustomerContact::CATEGORY_SLUGS)],
            'product_name' => ['nullable', 'string', 'max:160'],
            'notes' => ['required_if:type,custom', 'nullable', 'string', 'max:5000'],
            'material' => ['nullable', 'string', 'max:160'],
            'size' => ['nullable', 'string', 'max:120'],
            'color' => ['nullable', 'string', 'max:120'],
            'budget' => ['nullable', 'string', 'max:120'],
            'sample_image' => ['bail', 'nullable', 'file', 'image', 'max:5120', ...SafeRasterImage::rules()],
        ], trans('storefront.validation'), trans('storefront.attributes'));

        $validated['phone'] = CustomerContact::normalizePhone($validated['phone']);
        $image = $request->file('sample_image');
        unset($validated['sample_image']);
        $hash = SubmissionKey::fingerprint($validated + ['sample_hash' => $image ? hash_file('sha256', $image->getRealPath()) : null]);
        $key = $validated['client_request_id'] ?? null;

        if ($existing = SubmissionKey::existing(CustomOrder::class, $key, $hash)) {
            return $this->submitted($existing, 200);
        }

        $imagePath = null;

        try {
            if ($image) {
                $imagePath = $image->store('custom-order-samples', 'local');

                if (! $imagePath) {
                    throw new RuntimeException(trans('storefront.image_storage_failed'));
                }
            }

            $order = DB::transaction(function () use ($validated, $key, $hash, $imagePath): CustomOrder {
                $customer = CustomerContact::saveCustomer($validated);

                return CustomOrder::create([
                    'customer_id' => $customer->id,
                    'client_request_id' => $key,
                    'request_hash' => $hash,
                    'order_number' => $this->generateOrderNumber(),
                    'customer_name' => $validated['customer_name'],
                    'phone' => $validated['phone'],
                    'telegram' => $validated['telegram'] ?? null,
                    'product_name' => $validated['product_name'] ?? ($validated['type'] === 'consultation' ? 'Kashta bo‘yicha maslahat' : 'Maxsus kashta buyurtmasi'),
                    'description' => $validated['notes'] ?? null,
                    'category_slug' => $validated['category'] ?? null,
                    'inquiry_type' => $validated['type'],
                    'material' => $validated['material'] ?? null,
                    'size' => $validated['size'] ?? null,
                    'color' => $validated['color'] ?? null,
                    'budget' => $validated['budget'] ?? null,
                    'sample_image' => $imagePath,
                    'status' => CustomOrder::STATUS_NEW,
                ]);
            });
        } catch (Throwable $exception) {
            if ($imagePath) {
                Storage::disk('local')->delete($imagePath);
            }

            if ($exception instanceof QueryException && ($existing = SubmissionKey::existing(CustomOrder::class, $key, $hash))) {
                return $this->submitted($existing, 200);
            }

            throw $exception;
        }

        return $this->submitted($order);
    }

    public function sampleImage(CustomOrder $customOrder): StreamedResponse
    {
        $path = $customOrder->sample_image;
        abort_unless($path && preg_match('/\Acustom-order-samples\/[a-zA-Z0-9]+\.(?:jpe?g|png|webp)\z/D', $path) && Storage::disk('local')->exists($path), 404);

        $filename = preg_replace('/[^A-Za-z0-9_-]/', '', $customOrder->order_number) ?: 'sample';

        return Storage::disk('local')->download($path, $filename.'.'.pathinfo($path, PATHINFO_EXTENSION), [
            'Content-Type' => 'application/octet-stream',
            'Cache-Control' => 'private, no-store, max-age=0',
            'Pragma' => 'no-cache',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function submitted(CustomOrder $order, int $status = 201): JsonResponse
    {
        return response()->json([
            'message' => trans('storefront.custom_received'),
            'order_number' => $order->order_number,
            'status' => $order->status,
            'type' => $order->inquiry_type,
        ], $status);
    }

    private function generateOrderNumber(): string
    {
        do {
            $number = 'GZ-K-'.now()->format('Ymd').'-'.Str::upper(Str::random(6));
        } while (CustomOrder::query()->where('order_number', $number)->exists());

        return $number;
    }
}
