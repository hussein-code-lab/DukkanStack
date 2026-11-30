<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Identity\Services;

use App\Models\User;
use DukkanStack\Modules\Identity\Actions\AuthenticateCustomerAction;
use DukkanStack\Modules\Identity\Actions\RegisterCustomerAction;
use DukkanStack\Modules\Identity\Actions\UpdateCustomerProfileAction;
use DukkanStack\Modules\Identity\Contracts\IdentityContract;
use DukkanStack\Modules\Identity\DTOs\AuthenticateCustomerDTO;
use DukkanStack\Modules\Identity\DTOs\RegisterCustomerDTO;
use DukkanStack\Modules\Identity\DTOs\UpdateCustomerProfileDTO;
use DukkanStack\Modules\Identity\DTOs\UserDTO;

final readonly class IdentityService implements IdentityContract
{
    public function __construct(
        private RegisterCustomerAction $registerCustomerAction,
        private AuthenticateCustomerAction $authenticateCustomerAction,
        private UpdateCustomerProfileAction $updateCustomerProfileAction,
    ) {}

    public function findCustomerById(int $userId): ?UserDTO
    {
        $user = User::query()->whereKey($userId)->first();

        return $user !== null ? UserDTO::fromModel($user) : null;
    }

    public function registerCustomer(RegisterCustomerDTO $dto): UserDTO
    {
        return $this->registerCustomerAction->handle($dto);
    }

    public function authenticateCustomer(AuthenticateCustomerDTO $dto): UserDTO
    {
        return $this->authenticateCustomerAction->handle($dto);
    }

    public function updateCustomerProfile(UpdateCustomerProfileDTO $dto): UserDTO
    {
        return $this->updateCustomerProfileAction->handle($dto);
    }

    public function getCustomerCount(): int
    {
        return User::query()->where('is_admin', false)->count();
    }
}
