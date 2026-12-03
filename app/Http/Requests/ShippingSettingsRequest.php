<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;

class ShippingSettingsRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        // Preserve compatibility with existing clients that only send minutes.
        $this->mergeIfMissing(['reservation_mode' => 'minutes']);
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['shipping_fee_sen' => 'shipping charge (RM)'];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['shipping_fee_sen.max' => 'The shipping charge must not exceed RM 10,000.00.'];
    }

    public function authorize(): bool
    {
        return $this->user()?->role === UserRole::Admin;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'shipping_fee_sen' => ['required', 'integer', 'min:0', 'max:1000000'],
            'shipping_enabled' => ['required', 'boolean'],
            'reservation_mode' => ['required', 'in:minutes,days,date'],
            'reservation_minutes' => ['exclude_unless:reservation_mode,minutes', 'required', 'integer', 'min:5', 'max:120'],
            'reservation_days' => ['exclude_unless:reservation_mode,days', 'required', 'integer', 'min:1', 'max:365'],
            'reservation_until' => ['exclude_unless:reservation_mode,date', 'required', 'date_format:Y-m-d', 'after_or_equal:today'],
        ];
    }
}
