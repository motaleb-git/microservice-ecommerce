<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class ConsumeEventRequest extends FormRequest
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
            'event' => ['required', 'string', 'max:100'],
            'event_id' => ['required', 'uuid'],
            'occurred_at' => ['sometimes', 'date'],
            'version' => ['sometimes', 'integer'],
            'data' => ['required', 'array'],
        ];
    }
}
