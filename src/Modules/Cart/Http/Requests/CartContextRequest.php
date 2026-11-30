<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Cart\Http\Requests;

use DukkanStack\Modules\Cart\DTOs\CartContextDTO;
use Illuminate\Foundation\Http\FormRequest;

class CartContextRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $headerToken = $this->header('X-Cart-Token');

        if (is_string($headerToken)) {
            $this->merge([
                'x_cart_token' => trim($headerToken),
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'x_cart_token' => ['nullable', 'string', 'max:100'],
        ];
    }

    public function cartContext(): CartContextDTO
    {
        $authId = $this->user()?->getAuthIdentifier();
        $userId = is_numeric($authId) ? (int) $authId : null;

        $headerToken = $this->header('X-Cart-Token');
        $guestToken = is_string($headerToken) && trim($headerToken) !== ''
            ? trim($headerToken)
            : null;

        return new CartContextDTO(
            userId: $userId,
            guestToken: $guestToken,
        );
    }
}
