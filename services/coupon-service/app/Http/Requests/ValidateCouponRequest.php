<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class ValidateCouponRequest extends FormRequest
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
            'code' => ['required', 'string', 'max:50'],
            'subtotal' => ['required', 'numeric', 'min:0'],
            'shipping_cost' => ['sometimes', 'numeric', 'min:0'],
            'user_id' => ['sometimes', 'uuid'],
            'product_ids' => ['sometimes', 'array'],
            'product_ids.*' => ['uuid'],
            'category_ids' => ['sometimes', 'array'],
            'category_ids.*' => ['uuid'],
        ];
    }
}
