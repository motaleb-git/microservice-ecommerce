<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class CategoryMetric extends Model
{
    use HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'category_id',
        'units_sold',
        'revenue',
        'order_count',
        'product_count',
    ];

    protected function casts(): array
    {
        return [
            'units_sold' => 'integer',
            'revenue' => 'decimal:2',
            'order_count' => 'integer',
            'product_count' => 'integer',
        ];
    }
}
