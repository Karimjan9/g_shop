<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class CustomOrder extends Model
{
    public const STATUS_NEW = 'new';

    public const STATUS_REVIEWING = 'reviewing';

    public const STATUS_CONFIRMED = 'confirmed';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'customer_id',
        'order_number',
        'client_request_id',
        'request_hash',
        'customer_name',
        'phone',
        'telegram',
        'product_name',
        'description',
        'material',
        'size',
        'color',
        'budget',
        'category_slug',
        'inquiry_type',
        'sample_image',
        'status',
        'admin_notes',
    ];

    protected static function booted(): void
    {
        static::deleted(function (CustomOrder $order): void {
            $path = $order->sample_image;

            if (! is_string($path) || ! preg_match('/\Acustom-order-samples\/[a-zA-Z0-9]+\.(?:jpe?g|png|webp)\z/D', $path)) {
                return;
            }

            $order->getConnection()->afterCommit(static function () use ($path): void {
                Storage::disk('local')->delete($path);
            });
        });
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public static function statusOptions(): array
    {
        return [
            static::STATUS_NEW => 'Yangi',
            static::STATUS_REVIEWING => 'Ko\'rib chiqilmoqda',
            static::STATUS_CONFIRMED => 'Tasdiqlangan',
            static::STATUS_COMPLETED => 'Yakunlangan',
            static::STATUS_CANCELLED => 'Bekor qilingan',
        ];
    }
}
