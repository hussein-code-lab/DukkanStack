<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Payment\Http\Requests;

use DukkanStack\Modules\Payment\DTOs\InitiatePaymentDTO;
use Illuminate\Foundation\Http\FormRequest;

class InitiatePaymentRequest extends FormRequest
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
            'gateway' => ['required', 'string', 'max:50'],
            'idempotency_key' => ['nullable', 'string', 'max:150'],
        ];
    }

    public function toDTO(): InitiatePaymentDTO
    {
        /** @var array{order_id: string, gateway: string, idempotency_key?: string|null} $validated */
        $validated = $this->validated();

        $headerIdempotency = $this->header('Idempotency-Key');
        $resolvedIdempotency = isset($validated['idempotency_key']) && trim($validated['idempotency_key']) !== ''
            ? trim($validated['idempotency_key'])
            : (is_string($headerIdempotency) && trim($headerIdempotency) !== '' ? trim($headerIdempotency) : null);

        $authId = $this->user()?->getAuthIdentifier();
        $actorUserId = is_numeric($authId) ? (int) $authId : null;

        return new InitiatePaymentDTO(
            orderId: $validated['order_id'],
            gateway: strtolower(trim($validated['gateway'])),
            idempotencyKey: $resolvedIdempotency,
            actorUserId: $actorUserId,
            enforceOwnership: true,
        );
    }
}
