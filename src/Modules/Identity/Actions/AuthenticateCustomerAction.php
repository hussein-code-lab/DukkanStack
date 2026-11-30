<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Identity\Actions;

use App\Models\User;
use DukkanStack\Modules\Identity\DTOs\AuthenticateCustomerDTO;
use DukkanStack\Modules\Identity\DTOs\UserDTO;
use DukkanStack\Modules\Identity\Exceptions\InvalidCredentialsException;
use Illuminate\Support\Facades\Hash;

final readonly class AuthenticateCustomerAction
{
    public function handle(AuthenticateCustomerDTO $dto): UserDTO
    {
        $normalizedEmail = strtolower(trim($dto->email));

        $user = User::query()
            ->where('email', $normalizedEmail)
            ->first();

        if ($user === null || ! Hash::check($dto->password, $user->password)) {
            throw InvalidCredentialsException::invalidEmailOrPassword();
        }

        return UserDTO::fromModel($user);
    }
}
