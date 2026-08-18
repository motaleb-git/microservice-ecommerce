<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class ReleaseStockRequest extends FormRequest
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
            'reservation_id' => ['nullable', 'uuid', 'exists:stock_reservations,id'],
            'order_id' => ['nullable', 'uuid'],
            'reason' => ['required', Rule::in(['payment_failed', 'order_cancelled', 'expired'])],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            if (! $this->input('reservation_id') && ! $this->input('order_id')) {
                $validator->errors()->add('order_id', 'Either reservation_id or order_id is required.');
            }
        });
    }
}
