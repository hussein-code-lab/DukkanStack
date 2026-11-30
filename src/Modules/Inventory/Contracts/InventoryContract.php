<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Inventory\Contracts;

use DukkanStack\Modules\Inventory\DTOs\InventoryAlertMetricsDTO;
use DukkanStack\Modules\Inventory\DTOs\StockStatusDTO;

interface InventoryContract
{
    /**
     * Retrieve the current stock status for a single SKU.
     */
    public function getStockStatus(string $sku): StockStatusDTO;

    /**
     * Retrieve stock statuses indexed by SKU in a single batch query.
     *
     * @param  list<string>  $skus
     * @return array<string, StockStatusDTO>
     */
    public function getStockStatuses(array $skus): array;

    /**
     * Filter a list of candidate SKUs by stock availability.
     *
     * @param  list<string>  $skus
     * @return list<string>
     */
    public function filterSkusByAvailability(array $skus, bool $inStock = true): array;

    /**
     * Atomically reserve stock for an order or checkout reference.
     */
    public function reserveStock(
        string $sku,
        int $quantity,
        string $referenceId,
        string $referenceType = 'order',
        ?string $notes = null,
    ): StockStatusDTO;

    /**
     * Atomically release previously reserved stock back to available inventory.
     */
    public function releaseStock(
        string $sku,
        int $quantity,
        string $referenceId,
        string $referenceType = 'order',
        ?string $notes = null,
    ): StockStatusDTO;

    /**
     * Atomically deduct stock (directly from available stock or from an existing reservation).
     */
    public function deductStock(
        string $sku,
        int $quantity,
        string $referenceId,
        bool $fromReservation = false,
        string $referenceType = 'order',
        ?string $notes = null,
    ): StockStatusDTO;

    /**
     * Atomically replenish available stock for a SKU.
     */
    public function restockStock(
        string $sku,
        int $quantity,
        string $referenceId,
        string $referenceType = 'restock',
        ?string $notes = null,
    ): StockStatusDTO;

    /**
     * Retrieve warehouse low-stock, depleted, and total tracked SKU counts.
     */
    public function getInventoryAlertMetrics(): InventoryAlertMetricsDTO;
}
