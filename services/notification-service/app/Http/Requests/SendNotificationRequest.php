<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Notification;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class SendNotificationRequest extends FormRequest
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
            'user_id' => ['sometimes', 'nullable', 'uuid'],
            'channel' => ['required', Rule::in(Notification::CHANNELS)],
            'template_code' => ['sometimes', 'nullable', 'string', 'max:100'],
            'recipient' => ['sometimes', 'nullable', 'string', 'max:255'],
            'subject' => ['sometimes', 'nullable', 'string', 'max:255'],
            'body' => ['sometimes', 'nullable', 'string'],
            'variables' => ['sometimes', 'array'],
            'payload' => ['sometimes', 'array'],
            'event_type' => ['sometimes', 'nullable', 'string', 'max:100'],
            'event_id' => ['sometimes', 'nullable', 'uuid'],
        ];
    }
}
