<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Preference;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Preference */
final class PreferenceResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'language' => $this->language,
            'currency' => $this->currency,
            'notification_email' => $this->notification_email,
            'notification_sms' => $this->notification_sms,
            'notification_push' => $this->notification_push,
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
