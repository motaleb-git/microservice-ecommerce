<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class BulkIndexProductsRequest extends FormRequest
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
            'products' => ['required', 'array', 'min:1'],
            'products.*.id' => ['required', 'uuid'],
            'products.*.name' => ['required', 'string', 'max:255'],
            'products.*.sku' => ['required', 'string', 'max:100'],
            'products.*.price' => ['required', 'numeric', 'min:0'],
            'products.*.status' => ['required', 'string', 'in:active,inactive,draft'],
            'products.*.description' => ['sometimes', 'nullable', 'string'],
            'products.*.category_id' => ['sometimes', 'nullable', 'uuid'],
            'products.*.brand_id' => ['sometimes', 'nullable', 'uuid'],
            'products.*.rating' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:5'],
            'products.*.tags' => ['sometimes', 'array'],
            'products.*.tags.*' => ['string'],
            'products.*.featured' => ['sometimes', 'boolean'],
        ];
    }
}
