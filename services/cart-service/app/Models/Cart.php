<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Cart extends Model
{
    use HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_CHECKED_OUT = 'checked_out';

    protected $fillable = [
        'auth_user_id',
        'guest_token',
        'status',
        'coupon_code',
        'coupon_discount',
        'currency',
        'expires_at',
        'checked_out_at',
    ];

    protected function casts(): array
    {
        return [
            'coupon_discount' => 'decimal:2',
            'expires_at' => 'datetime',
            'checked_out_at' => 'datetime',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(CartItem::class);
    }
}
