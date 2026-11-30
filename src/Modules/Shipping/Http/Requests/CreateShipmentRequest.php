<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Shipping\Http\Requests;

use DukkanStack\Modules\Shipping\DTOs\CreateShipmentDTO;
use Illuminate\Foundation\Http\FormRequest;

class CreateShipmentRequest extends FormRequest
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
            'order_id' => ['required', 'uuid'],
            'provider' => ['required', 'string', 'max:50'],
        ];
    }

    public function toDTO(): CreateShipmentDTO
    {
        /** @var array{order_id: string, provider: string} $validated */
        $validated = $this->validated();

        return new CreateShipmentDTO(
            orderId: $validated['order_id'],
            provider: strtolower(trim($validated['provider'])),
        );
    }
}
