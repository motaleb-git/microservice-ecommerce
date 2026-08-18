<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReviewModerationLog extends Model
{
    use HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $table = 'review_moderation_log';

    protected $fillable = [
        'id',
        'review_id',
        'moderator_id',
        'from_status',
        'to_status',
        'note',
    ];

    public function review(): BelongsTo
    {
        return $this->belongsTo(Review::class);
    }
}
