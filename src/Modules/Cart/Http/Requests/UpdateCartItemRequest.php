<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Cart\Http\Requests;

use DukkanStack\Modules\Cart\DTOs\UpdateCartItemDTO;

class UpdateCartItemRequest extends CartContextRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'quantity' => ['required', 'integer', 'min:1', 'max:999'],
        ];
    }

    public function toDTO(string $sku): UpdateCartItemDTO
    {
        /** @var array{quantity: int|numeric-string} $validated */
        $validated = $this->validated();

        return new UpdateCartItemDTO(
            context: $this->cartContext(),
            sku: trim($sku),
            quantity: (int) $validated['quantity'],
        );
    }
}
