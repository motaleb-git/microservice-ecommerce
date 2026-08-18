<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CouponRule extends Model
{
    use HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    public const TYPE_PRODUCT = 'product';

    public const TYPE_CATEGORY = 'category';

    protected $fillable = [
        'id',
        'coupon_id',
        'rule_type',
        'target_id',
    ];

    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }
}
