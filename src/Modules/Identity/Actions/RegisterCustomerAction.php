<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Identity\Actions;

use App\Models\User;
use DukkanStack\Modules\Identity\DTOs\RegisterCustomerDTO;
use DukkanStack\Modules\Identity\DTOs\UserDTO;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

final readonly class RegisterCustomerAction
{
    public function handle(RegisterCustomerDTO $dto): UserDTO
    {
        return DB::transaction(static function () use ($dto): UserDTO {
            $user = User::query()->create([
                'name' => trim($dto->name),
                'email' => strtolower(trim($dto->email)),
                'phone' => $dto->phone !== null && trim($dto->phone) !== '' ? trim($dto->phone) : null,
                'password' => Hash::make($dto->password),
                'is_admin' => false,
            ]);

            return UserDTO::fromModel($user);
        });
    }
}
