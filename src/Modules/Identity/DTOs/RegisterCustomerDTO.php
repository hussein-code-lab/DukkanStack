<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Identity\DTOs;

final readonly class RegisterCustomerDTO
{
    public function __construct(
        public string $name,
        public string $email,
        public string $password,
        public ?string $phone = null,
    ) {}
}
