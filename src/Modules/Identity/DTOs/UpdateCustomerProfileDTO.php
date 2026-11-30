<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Identity\DTOs;

final readonly class UpdateCustomerProfileDTO
{
    public function __construct(
        public int $userId,
        public string $name,
        public string $email,
        public ?string $phone = null,
        public ?CustomerAddressDTO $defaultShippingAddress = null,
    ) {}
}
