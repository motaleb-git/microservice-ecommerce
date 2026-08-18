<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class MediaFile extends Model
{
    use HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'original_name',
        'mime_type',
        'size',
        'disk',
        'path',
        'url',
        'visibility',
        'type',
        'owner_id',
        'product_id',
        'variants',
    ];

    protected function casts(): array
    {
        return [
            'size' => 'integer',
            'variants' => 'array',
        ];
    }
}
