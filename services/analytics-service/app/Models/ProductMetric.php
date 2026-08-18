<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class ProductMetric extends Model
{
    use HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'product_id',
        'sku',
        'name',
        'category_id',
        'units_sold',
        'revenue',
        'order_count',
        'review_count',
        'rating_sum',
    ];

    protected function casts(): array
    {
        return [
            'units_sold' => 'integer',
            'revenue' => 'decimal:2',
            'order_count' => 'integer',
            'review_count' => 'integer',
            'rating_sum' => 'decimal:2',
        ];
    }
}
