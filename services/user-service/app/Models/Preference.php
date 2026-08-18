<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Preference extends Model
{
    use HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'auth_user_id',
        'language',
        'currency',
        'notification_email',
        'notification_sms',
        'notification_push',
    ];

    protected function casts(): array
    {
        return [
            'notification_email' => 'boolean',
            'notification_sms' => 'boolean',
            'notification_push' => 'boolean',
        ];
    }
}
