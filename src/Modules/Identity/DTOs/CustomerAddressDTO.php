<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Identity\DTOs;

final readonly class CustomerAddressDTO
{
    public function __construct(
        public string $line1,
        public ?string $line2,
        public string $city,
        public string $governorate,
        public ?string $postalCode = null,
        public string $country = 'EG',
    ) {}

    /**
     * @return array{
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
    public static function fromArray(array $data): ?self
    {
        $line1 = isset($data['line1']) && is_string($data['line1']) ? trim($data['line1']) : '';
        $city = isset($data['city']) && is_string($data['city']) ? trim($data['city']) : '';
        $governorate = isset($data['governorate']) && is_string($data['governorate']) ? trim($data['governorate']) : '';

        if ($line1 === '' && $city === '' && $governorate === '') {
            return null;
        }

        return new self(
            line1: $line1,
            line2: isset($data['line2']) && is_string($data['line2']) && trim($data['line2']) !== '' ? trim($data['line2']) : null,
            city: $city,
            governorate: $governorate,
            postalCode: isset($data['postal_code']) && is_string($data['postal_code']) && trim($data['postal_code']) !== '' ? trim($data['postal_code']) : null,
            country: isset($data['country']) && is_string($data['country']) && trim($data['country']) !== '' ? strtoupper(trim($data['country'])) : 'EG',
        );
    }
}
