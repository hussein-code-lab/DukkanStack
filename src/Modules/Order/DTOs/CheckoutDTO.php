<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Order\DTOs;

final readonly class CheckoutDTO
{
    public function __construct(
        public string $cartId,
        public ?int $userId,
        public string $customerEmail,
        public string $customerPhone,
        public ShippingAddressDTO $shippingAddress,
    ) {}
}
