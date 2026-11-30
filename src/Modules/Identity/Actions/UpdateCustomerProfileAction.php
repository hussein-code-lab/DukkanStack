<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Identity\Actions;

use App\Models\User;
use DomainException;
use DukkanStack\Modules\Identity\DTOs\UpdateCustomerProfileDTO;
use DukkanStack\Modules\Identity\DTOs\UserDTO;
use Illuminate\Support\Facades\DB;

final readonly class UpdateCustomerProfileAction
{
    public function handle(UpdateCustomerProfileDTO $dto): UserDTO
    {
        return DB::transaction(static function () use ($dto): UserDTO {
            $user = User::query()
                ->whereKey($dto->userId)
                ->lockForUpdate()
                ->first();

            if ($user === null) {
                throw new DomainException('Customer account not found.');
            }

            $user->name = trim($dto->name);
            $user->email = strtolower(trim($dto->email));
            $user->setAttribute('phone', $dto->phone !== null && trim($dto->phone) !== '' ? trim($dto->phone) : null);
            $user->setAttribute(
                'default_shipping_address',
                $dto->defaultShippingAddress?->toArray(),
            );
            $user->save();

            return UserDTO::fromModel($user);
        });
    }
}
