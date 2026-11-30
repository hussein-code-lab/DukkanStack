<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Cart\Http\Requests;

use DukkanStack\Modules\Cart\DTOs\ApplyCouponDTO;

class ApplyCouponRequest extends CartContextRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'code' => ['required', 'string', 'max:50'],
        ];
    }

    public function toDTO(): ApplyCouponDTO
    {
        /** @var array{code: string} $validated */
        $validated = $this->validated();

        return new ApplyCouponDTO(
            context: $this->cartContext(),
            code: trim($validated['code']),
        );
    }
}
