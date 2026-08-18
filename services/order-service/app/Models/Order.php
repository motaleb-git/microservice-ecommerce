<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    use HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    public const STATUS_PENDING = 'PENDING';

    public const STATUS_PAYMENT_PENDING = 'PAYMENT_PENDING';

    public const STATUS_PAID = 'PAID';

    public const STATUS_PROCESSING = 'PROCESSING';

    public const STATUS_SHIPPED = 'SHIPPED';

    public const STATUS_DELIVERED = 'DELIVERED';

    public const STATUS_CANCELLED = 'CANCELLED';

    public const STATUS_RETURN_REQUESTED = 'RETURN_REQUESTED';

    public const STATUS_RETURNED = 'RETURNED';

    public const STATUS_REFUNDED = 'REFUNDED';

    protected $fillable = [
        'id',
        'order_number',
        'user_id',
        'cart_id',
        'stock_reservation_id',
        'status',
        'subtotal',
        'discount',
        'tax',
        'shipping_cost',
        'total',
        'currency',
        'coupon_code',
        'shipping_address',
        'billing_address',
        'idempotency_key',
        'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'discount' => 'decimal:2',
            'tax' => 'decimal:2',
            'shipping_cost' => 'decimal:2',
            'total' => 'decimal:2',
            'shipping_address' => 'array',
            'billing_address' => 'array',
            'cancelled_at' => 'datetime',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->orderBy('created_at');
    }

    public function invoice(): HasOne
    {
        return $this->hasOne(Invoice::class);
    }
}
