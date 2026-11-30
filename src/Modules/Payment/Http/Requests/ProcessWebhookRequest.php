<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Payment\Http\Requests;

use DukkanStack\Modules\Payment\DTOs\ProcessWebhookDTO;
use DukkanStack\Modules\Payment\Exceptions\InvalidWebhookSignatureException;
use Illuminate\Foundation\Http\FormRequest;

class ProcessWebhookRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $gatewayParam = $this->route('gateway');
        $gateway = is_string($gatewayParam) && $gatewayParam !== '' ? $gatewayParam : 'unknown';

        $this->ensureSignaturePresent($gateway);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'event_id' => ['required', 'string', 'max:150'],
            'provider_reference' => ['required', 'string', 'max:150'],
            'status' => ['required', 'string', 'in:paid,failed,refunded'],
        ];
    }

    public function ensureSignaturePresent(string $gateway): string
    {
        $signature = $this->header('X-Webhook-Signature');

        if (! is_string($signature) || trim($signature) === '') {
            throw new InvalidWebhookSignatureException($gateway);
        }

        return trim($signature);
    }

    public function toDTO(string $gateway): ProcessWebhookDTO
    {
        $signature = $this->ensureSignaturePresent($gateway);

        /** @var array{event_id: string, provider_reference: string, status: string} $validated */
        $validated = $this->validated();

        /** @var array<string, mixed> $rawBodyPayload */
        $rawBodyPayload = $this->json()->all();

        return new ProcessWebhookDTO(
            gateway: strtolower(trim($gateway)),
            eventId: trim($validated['event_id']),
            providerReference: trim($validated['provider_reference']),
            status: strtolower(trim($validated['status'])),
            signature: $signature,
            payload: $rawBodyPayload !== [] ? $rawBodyPayload : $this->post(),
        );
    }
}
