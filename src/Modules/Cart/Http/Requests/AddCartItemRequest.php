<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Cart\Http\Requests;

use DukkanStack\Modules\Cart\DTOs\AddCartItemDTO;

class AddCartItemRequest extends CartContextRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'sku' => ['required', 'string', 'max:100'],
            'quantity' => ['required', 'integer', 'min:1', 'max:999'],
        ];
    }

    public function toDTO(): AddCartItemDTO
    {
        /** @var array{sku: string, quantity: int|numeric-string} $validated */
        $validated = $this->validated();

        return new AddCartItemDTO(
            context: $this->cartContext(),
            sku: trim($validated['sku']),
            quantity: (int) $validated['quantity'],
        );
    }
}
