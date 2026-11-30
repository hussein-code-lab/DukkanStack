<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Order\DTOs;

final readonly class ShippingAddressDTO
{
    public function __construct(
        public string $recipientName,
        public string $line1,
        public ?string $line2,
        public string $city,
        public string $governorate,
        public ?string $postalCode,
        public string $country = 'EG',
    ) {}

    /**
     * @return array{
     *     recipient_name: string,
     *     line1: string,
     *     line2: string|null,
     *     city: string,
     *     governorate: string,
     *     postal_code: string|null,
     *     country: string
     * }
     */
    public function toArray(): array
    {
        return [
            'recipient_name' => $this->recipientName,
            'line1' => $this->line1,
            'line2' => $this->line2,
            'city' => $this->city,
            'governorate' => $this->governorate,
            'postal_code' => $this->postalCode,
            'country' => $this->country,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            recipientName: is_string($data['recipient_name'] ?? null) ? $data['recipient_name'] : '',
            line1: is_string($data['line1'] ?? null) ? $data['line1'] : '',
            line2: is_string($data['line2'] ?? null) && $data['line2'] !== '' ? $data['line2'] : null,
            city: is_string($data['city'] ?? null) ? $data['city'] : '',
            governorate: is_string($data['governorate'] ?? null) ? $data['governorate'] : '',
            postalCode: is_string($data['postal_code'] ?? null) && $data['postal_code'] !== '' ? $data['postal_code'] : null,
            country: is_string($data['country'] ?? null) && $data['country'] !== '' ? $data['country'] : 'EG',
        );
    }
}
