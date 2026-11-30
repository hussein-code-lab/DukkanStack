<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Identity\DTOs;

use App\Models\User;
use Carbon\CarbonInterface;

final readonly class UserDTO
{
    public function __construct(
        public int $id,
        public string $name,
        public string $email,
        public ?string $phone,
        public bool $isAdmin,
        public ?CustomerAddressDTO $defaultShippingAddress = null,
        public ?CarbonInterface $createdAt = null,
    ) {}

    public static function fromModel(User $user): self
    {
        $rawPhone = $user->getAttribute('phone');

        return new self(
            id: $user->id,
            name: $user->name,
            email: $user->email,
            phone: is_string($rawPhone) && trim($rawPhone) !== '' ? trim($rawPhone) : null,
            isAdmin: $user->is_admin,
            defaultShippingAddress: CustomerAddressDTO::fromArray($user->defaultShippingAddressData()),
            createdAt: $user->created_at,
        );
    }
}
