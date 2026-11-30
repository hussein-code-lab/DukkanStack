<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Identity\Contracts;

use DukkanStack\Modules\Identity\DTOs\AuthenticateCustomerDTO;
use DukkanStack\Modules\Identity\DTOs\RegisterCustomerDTO;
use DukkanStack\Modules\Identity\DTOs\UpdateCustomerProfileDTO;
use DukkanStack\Modules\Identity\DTOs\UserDTO;

interface IdentityContract
{
    public function findCustomerById(int $userId): ?UserDTO;

    public function registerCustomer(RegisterCustomerDTO $dto): UserDTO;

    public function authenticateCustomer(AuthenticateCustomerDTO $dto): UserDTO;

    public function updateCustomerProfile(UpdateCustomerProfileDTO $dto): UserDTO;

    public function getCustomerCount(): int;
}
