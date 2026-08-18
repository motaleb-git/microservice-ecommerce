<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OutboxMessage extends Model
{
    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $table = 'outbox_messages';

    protected $fillable = [
        'id',
        'event_name',
        'routing_key',
        'payload',
        'published_at',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'published_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (OutboxMessage $message): void {
            if ($message->created_at === null) {
                $message->created_at = now();
            }
        });
    }
}
