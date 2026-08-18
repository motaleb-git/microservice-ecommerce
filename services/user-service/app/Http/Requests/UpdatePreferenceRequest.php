<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class UpdatePreferenceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'language' => ['sometimes', 'string', 'max:10'],
            'currency' => ['sometimes', 'string', 'size:3'],
            'notification_email' => ['sometimes', 'boolean'],
            'notification_sms' => ['sometimes', 'boolean'],
            'notification_push' => ['sometimes', 'boolean'],
        ];
    }
}
