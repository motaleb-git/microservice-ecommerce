<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class CalculateRatesRequest extends FormRequest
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
            'country' => ['required', 'string', 'size:2'],
            'order_amount' => ['sometimes', 'numeric', 'min:0'],
            'weight_kg' => ['sometimes', 'numeric', 'min:0'],
            'method_code' => ['sometimes', 'string', 'max:50'],
        ];
    }
}
