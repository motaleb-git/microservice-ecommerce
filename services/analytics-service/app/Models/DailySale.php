<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class DailySale extends Model
{
    use HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'sale_date',
        'order_count',
        'paid_order_count',
        'cancelled_order_count',
        'gross_revenue',
        'net_revenue',
        'refund_amount',
        'refund_count',
    ];

    protected function casts(): array
    {
        return [
            'sale_date' => 'date',
            'order_count' => 'integer',
            'paid_order_count' => 'integer',
            'cancelled_order_count' => 'integer',
            'gross_revenue' => 'decimal:2',
            'net_revenue' => 'decimal:2',
            'refund_amount' => 'decimal:2',
            'refund_count' => 'integer',
        ];
    }
}
