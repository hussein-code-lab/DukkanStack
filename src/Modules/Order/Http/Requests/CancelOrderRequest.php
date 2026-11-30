<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Order\Http\Requests;

use DukkanStack\Modules\Order\DTOs\CancelOrderDTO;
use Illuminate\Foundation\Http\FormRequest;

class CancelOrderRequest extends FormRequest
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
            'reason' => ['required', 'string', 'max:255'],
        ];
    }

    public function toDTO(string $orderId): CancelOrderDTO
    {
        /** @var array{reason: string} $validated */
        $validated = $this->validated();

        $authId = $this->user()?->getAuthIdentifier();
        $actorUserId = is_numeric($authId) ? (int) $authId : null;

        return new CancelOrderDTO(
            orderId: $orderId,
            actorUserId: $actorUserId,
            reason: trim($validated['reason']),
        );
    }
}
