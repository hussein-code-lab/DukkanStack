<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Catalog\DTOs;

use DukkanStack\Modules\Inventory\DTOs\StockStatusDTO;
use DukkanStack\Shared\ValueObjects\Money;

final readonly class CatalogVariantData
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function __construct(
        public int $id,
        public string $sku,
        public string $name,
        public Money $price,
        public array $attributes,
        public StockStatusDTO $stock,
    ) {}

    /**
     * @return array{
     *     id: int,
     *     sku: string,
     *     name: string,
     *     price_amount: int,
     *     currency: string,
     *     attributes: array<string, mixed>,
     *     stock: array{available_quantity: int, reserved_quantity: int, low_stock_threshold: int}
     * }
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'sku' => $this->sku,
            'name' => $this->name,
            'price_amount' => $this->price->amount,
            'currency' => $this->price->currency,
            'attributes' => $this->attributes,
            'stock' => [
                'available_quantity' => $this->stock->availableQuantity,
                'reserved_quantity' => $this->stock->reservedQuantity,
                'low_stock_threshold' => $this->stock->lowStockThreshold,
            ],
        ];
    }

    /**
     * @param  array{
     *     id: int,
     *     sku: string,
     *     name: string,
     *     price_amount: int,
     *     currency: string,
     *     attributes: array<string, mixed>,
     *     stock: array{available_quantity: int, reserved_quantity: int, low_stock_threshold: int}
     * }  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'],
            sku: $data['sku'],
            name: $data['name'],
            price: new Money($data['price_amount'], $data['currency']),
            attributes: $data['attributes'],
            stock: new StockStatusDTO(
                sku: $data['sku'],
                availableQuantity: $data['stock']['available_quantity'],
                reservedQuantity: $data['stock']['reserved_quantity'],
                lowStockThreshold: $data['stock']['low_stock_threshold'],
            ),
        );
    }
}
