<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Order\Http\Requests;

use DukkanStack\Modules\Order\DTOs\CheckoutDTO;
use DukkanStack\Modules\Order\DTOs\ShippingAddressDTO;
use Illuminate\Foundation\Http\FormRequest;

class PlaceOrderRequest extends FormRequest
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
            'cart_id' => ['required', 'uuid'],
            'customer_email' => ['required', 'email', 'max:255'],
            'customer_phone' => ['required', 'string', 'max:30'],
            'shipping_address' => ['required', 'array'],
            'shipping_address.recipient_name' => ['required', 'string', 'max:255'],
            'shipping_address.line1' => ['required', 'string', 'max:255'],
            'shipping_address.line2' => ['nullable', 'string', 'max:255'],
            'shipping_address.city' => ['required', 'string', 'max:120'],
            'shipping_address.governorate' => ['required', 'string', 'max:120'],
            'shipping_address.postal_code' => ['nullable', 'string', 'max:30'],
            'shipping_address.country' => ['nullable', 'string', 'size:2'],
        ];
    }

    public function toDTO(): CheckoutDTO
    {
        /** @var array{
         *     cart_id: string,
         *     customer_email: string,
         *     customer_phone: string,
         *     shipping_address: array{
         *         recipient_name: string,
         *         line1: string,
         *         line2?: string|null,
         *         city: string,
         *         governorate: string,
         *         postal_code?: string|null,
         *         country?: string|null
         *     }
         * } $validated
         */
        $validated = $this->validated();

        $authId = $this->user()?->getAuthIdentifier();
        $userId = is_numeric($authId) ? (int) $authId : null;
        $address = $validated['shipping_address'];

        return new CheckoutDTO(
            cartId: $validated['cart_id'],
            userId: $userId,
            customerEmail: trim($validated['customer_email']),
            customerPhone: trim($validated['customer_phone']),
            shippingAddress: new ShippingAddressDTO(
                recipientName: trim($address['recipient_name']),
                line1: trim($address['line1']),
                line2: isset($address['line2']) && trim($address['line2']) !== '' ? trim($address['line2']) : null,
                city: trim($address['city']),
                governorate: trim($address['governorate']),
                postalCode: isset($address['postal_code']) && trim($address['postal_code']) !== '' ? trim($address['postal_code']) : null,
                country: isset($address['country']) && trim($address['country']) !== '' ? strtoupper(trim($address['country'])) : 'EG',
            ),
        );
    }
}
