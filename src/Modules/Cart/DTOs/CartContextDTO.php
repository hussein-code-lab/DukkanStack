<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Cart\DTOs;

final readonly class CartContextDTO
{
    public function __construct(
        public ?int $userId,
        public ?string $guestToken,
    ) {}
}
