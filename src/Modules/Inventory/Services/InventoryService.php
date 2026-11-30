<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Inventory\Services;

use DukkanStack\Modules\Inventory\Actions\DeductStockAction;
use DukkanStack\Modules\Inventory\Actions\ReleaseStockAction;
use DukkanStack\Modules\Inventory\Actions\ReserveStockAction;
use DukkanStack\Modules\Inventory\Actions\RestockAction;
use DukkanStack\Modules\Inventory\Contracts\InventoryContract;
use DukkanStack\Modules\Inventory\DTOs\InventoryAlertMetricsDTO;
use DukkanStack\Modules\Inventory\DTOs\StockStatusDTO;
use DukkanStack\Modules\Inventory\Models\StockItem;

final readonly class InventoryService implements InventoryContract
{
    public function __construct(
        private ReserveStockAction $reserveStockAction,
        private ReleaseStockAction $releaseStockAction,
        private DeductStockAction $deductStockAction,
        private RestockAction $restockAction,
    ) {}

    public function getStockStatus(string $sku): StockStatusDTO
    {
        $stockItem = StockItem::query()->where('sku', $sku)->first();

        return $stockItem !== null
            ? StockStatusDTO::fromModel($stockItem)
            : StockStatusDTO::untracked($sku);
    }

    /**
     * @param  list<string>  $skus
     * @return array<string, StockStatusDTO>
     */
    public function getStockStatuses(array $skus): array
    {
        if ($skus === []) {
            return [];
        }

        $uniqueSkus = array_values(array_unique($skus));

        $itemsBySku = StockItem::query()
            ->whereIn('sku', $uniqueSkus)
            ->get()
            ->keyBy('sku');

        $statuses = [];

        foreach ($uniqueSkus as $sku) {
            $stockItem = $itemsBySku->get($sku);
            $statuses[$sku] = $stockItem !== null
                ? StockStatusDTO::fromModel($stockItem)
                : StockStatusDTO::untracked($sku);
        }

        return $statuses;
    }

    /**
     * @param  list<string>  $skus
     * @return list<string>
     */
    public function filterSkusByAvailability(array $skus, bool $inStock = true): array
    {
        if ($skus === []) {
            return [];
        }

        $uniqueSkus = array_values(array_unique($skus));

        /** @var list<string> $inStockSkus */
        $inStockSkus = StockItem::query()
            ->whereIn('sku', $uniqueSkus)
            ->inStock()
            ->pluck('sku')
            ->all();

        if ($inStock) {
            return $inStockSkus;
        }

        $inStockLookup = array_flip($inStockSkus);

        return array_values(array_filter(
            $uniqueSkus,
            static fn (string $sku): bool => ! isset($inStockLookup[$sku]),
        ));
    }

    public function reserveStock(
        string $sku,
        int $quantity,
        string $referenceId,
        string $referenceType = 'order',
        ?string $notes = null,
    ): StockStatusDTO {
        return $this->reserveStockAction->handle(
            sku: $sku,
            quantity: $quantity,
            referenceId: $referenceId,
            referenceType: $referenceType,
            notes: $notes,
        );
    }

    public function releaseStock(
        string $sku,
        int $quantity,
        string $referenceId,
        string $referenceType = 'order',
        ?string $notes = null,
    ): StockStatusDTO {
        return $this->releaseStockAction->handle(
            sku: $sku,
            quantity: $quantity,
            referenceId: $referenceId,
            referenceType: $referenceType,
            notes: $notes,
        );
    }

    public function deductStock(
        string $sku,
        int $quantity,
        string $referenceId,
        bool $fromReservation = false,
        string $referenceType = 'order',
        ?string $notes = null,
    ): StockStatusDTO {
        return $this->deductStockAction->handle(
            sku: $sku,
            quantity: $quantity,
            referenceId: $referenceId,
            fromReservation: $fromReservation,
            referenceType: $referenceType,
            notes: $notes,
        );
    }

    public function restockStock(
        string $sku,
        int $quantity,
        string $referenceId,
        string $referenceType = 'restock',
        ?string $notes = null,
    ): StockStatusDTO {
        return $this->restockAction->handle(
            sku: $sku,
            quantity: $quantity,
            referenceId: $referenceId,
            referenceType: $referenceType,
            notes: $notes,
        );
    }

    public function getInventoryAlertMetrics(): InventoryAlertMetricsDTO
    {
        $lowStockCount = StockItem::query()
            ->whereColumn('available_quantity', '<=', 'low_stock_threshold')
            ->count();

        $outOfStockCount = StockItem::query()
            ->where('available_quantity', 0)
            ->count();

        $totalSkusCount = StockItem::query()->count();

        return new InventoryAlertMetricsDTO(
            lowStockCount: $lowStockCount,
            outOfStockCount: $outOfStockCount,
            totalSkusCount: $totalSkusCount,
        );
    }
}
