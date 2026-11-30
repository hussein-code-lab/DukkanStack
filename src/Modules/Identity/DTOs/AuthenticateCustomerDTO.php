<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Identity\DTOs;

final readonly class AuthenticateCustomerDTO
{
    public function __construct(
        public string $email,
        public string $password,
    ) {}
}
