<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class ProvisionUserRequest extends FormRequest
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
            'user_id' => ['required', 'uuid'],
            'email' => ['required', 'email'],
            'name' => ['sometimes', 'string', 'max:255'],
            'event_id' => ['sometimes', 'uuid'],
        ];
    }
}
