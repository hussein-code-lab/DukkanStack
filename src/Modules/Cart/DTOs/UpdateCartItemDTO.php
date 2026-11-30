<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Cart\DTOs;

final readonly class UpdateCartItemDTO
{
    public function __construct(
        public CartContextDTO $context,
        public string $sku,
        public int $quantity,
    ) {}
}
