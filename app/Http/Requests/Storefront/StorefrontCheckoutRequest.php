<?php

declare(strict_types=1);

namespace App\Http\Requests\Storefront;

use DukkanStack\Modules\Order\DTOs\ShippingAddressDTO;
use Illuminate\Foundation\Http\FormRequest;

class StorefrontCheckoutRequest extends FormRequest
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
            'customer_email' => ['required', 'email', 'max:255'],
            'customer_phone' => ['required', 'string', 'max:30'],
            'recipient_name' => ['required', 'string', 'max:255'],
            'line1' => ['required', 'string', 'max:255'],
            'line2' => ['nullable', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:120'],
            'governorate' => ['required', 'string', 'max:120'],
            'postal_code' => ['nullable', 'string', 'max:30'],
            'gateway' => ['required', 'string', 'in:cod,fawaterak'],
        ];
    }

    public function shippingAddressDTO(): ShippingAddressDTO
    {
        /** @var array{
         *     recipient_name: string,
         *     line1: string,
         *     line2?: string|null,
         *     city: string,
         *     governorate: string,
         *     postal_code?: string|null
         * } $validated
         */
        $validated = $this->validated();

        return new ShippingAddressDTO(
            recipientName: trim($validated['recipient_name']),
            line1: trim($validated['line1']),
            line2: isset($validated['line2']) && trim($validated['line2']) !== '' ? trim($validated['line2']) : null,
            city: trim($validated['city']),
            governorate: trim($validated['governorate']),
            postalCode: isset($validated['postal_code']) && trim($validated['postal_code']) !== '' ? trim($validated['postal_code']) : null,
            country: 'EG',
        );
    }
}
