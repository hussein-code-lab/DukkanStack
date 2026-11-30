<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Order\DTOs;

use DukkanStack\Modules\Order\Models\OrderItem;
use DukkanStack\Shared\ValueObjects\Money;

final readonly class OrderItemDTO
{
    public function __construct(
        public int $id,
        public string $sku,
        public string $productName,
        public string $variantName,
        public int $quantity,
        public Money $unitPrice,
        public Money $totalPrice,
    ) {}

    public static function fromModel(OrderItem $item): self
    {
        return new self(
            id: $item->id,
            sku: $item->sku,
            productName: $item->product_name,
            variantName: $item->variant_name,
            quantity: $item->quantity,
            unitPrice: $item->unitPrice(),
            totalPrice: $item->totalPrice(),
        );
    }
}
