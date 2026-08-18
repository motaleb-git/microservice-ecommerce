<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Profile extends Model
{
    use HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'auth_user_id',
        'name',
        'email',
        'phone',
        'avatar_url',
    ];

    public function addresses(): HasMany
    {
        return $this->hasMany(Address::class, 'auth_user_id', 'auth_user_id');
    }

    public function preference(): HasOne
    {
        return $this->hasOne(Preference::class, 'auth_user_id', 'auth_user_id');
    }
}
