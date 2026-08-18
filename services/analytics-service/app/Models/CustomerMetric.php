<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class CustomerMetric extends Model
{
    use HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'metric_date',
        'new_customers',
        'total_customers',
    ];

    protected function casts(): array
    {
        return [
            'metric_date' => 'date',
            'new_customers' => 'integer',
            'total_customers' => 'integer',
        ];
    }
}
