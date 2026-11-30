<?php

declare(strict_types=1);

use DukkanStack\Modules\Inventory\Actions\RestockAction;
use DukkanStack\Modules\Inventory\Contracts\InventoryContract;
use DukkanStack\Modules\Inventory\Enums\StockMovementType;
use DukkanStack\Modules\Inventory\Events\LowStockReached;
use DukkanStack\Modules\Inventory\Events\StockDepleted;
use DukkanStack\Modules\Inventory\Exceptions\InsufficientStockException;
use DukkanStack\Modules\Inventory\Exceptions\InvalidStockOperationException;
use DukkanStack\Modules\Inventory\Models\StockItem;
use DukkanStack\Modules\Inventory\Models\StockMovement;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;

test('reserves stock atomically, updates quantities, and records audit movement', function (): void {
    StockItem::factory()->create([
        'sku' => 'SKU-IPHONE-16',
        'available_quantity' => 10,
        'reserved_quantity' => 2,
        'low_stock_threshold' => 3,
    ]);

    $inventory = app(InventoryContract::class);
    $status = $inventory->reserveStock('SKU-IPHONE-16', 4, 'ORD-1001', 'order', 'Checkout reservation');

    expect($status->sku)->toBe('SKU-IPHONE-16')
        ->and($status->availableQuantity)->toBe(6)
        ->and($status->reservedQuantity)->toBe(6)
        ->and($status->inStock)->toBeTrue()
        ->and($status->isLowStock)->toBeFalse();

    $movement = StockMovement::query()->sole();
    expect($movement->type)->toBe(StockMovementType::Reserve)
        ->and($movement->quantity)->toBe(4)
        ->and($movement->reference_type)->toBe('order')
        ->and($movement->reference_id)->toBe('ORD-1001')
        ->and($movement->notes)->toBe('Checkout reservation');
});

test('releases reserved stock back to available quantity and logs release movement', function (): void {
    StockItem::factory()->create([
        'sku' => 'SKU-HEADPHONES',
        'available_quantity' => 3,
        'reserved_quantity' => 5,
    ]);

    $inventory = app(InventoryContract::class);
    $status = $inventory->releaseStock('SKU-HEADPHONES', 4, 'ORD-1002');

    expect($status->availableQuantity)->toBe(7)
        ->and($status->reservedQuantity)->toBe(1);

    $movement = StockMovement::query()->sole();
    expect($movement->type)->toBe(StockMovementType::Release)
        ->and($movement->quantity)->toBe(4)
        ->and($movement->reference_id)->toBe('ORD-1002');
});

test('deducts stock directly from available quantity or from reservation', function (): void {
    StockItem::factory()->create([
        'sku' => 'SKU-MACBOOK',
        'available_quantity' => 8,
        'reserved_quantity' => 3,
    ]);

    $inventory = app(InventoryContract::class);

    $afterDirect = $inventory->deductStock('SKU-MACBOOK', 2, 'ADJ-01', fromReservation: false, referenceType: 'adjustment');
    expect($afterDirect->availableQuantity)->toBe(6)
        ->and($afterDirect->reservedQuantity)->toBe(3);

    $afterReserved = $inventory->deductStock('SKU-MACBOOK', 3, 'ORD-1003', fromReservation: true);
    expect($afterReserved->availableQuantity)->toBe(6)
        ->and($afterReserved->reservedQuantity)->toBe(0);

    expect(StockMovement::query()->where('type', StockMovementType::Deduct)->count())->toBe(2);
});

test('restocks untracked and existing SKUs with restock movement audit trail', function (): void {
    $restock = app(RestockAction::class);

    $created = $restock->handle('SKU-NEW-ITEM', 15, 'PO-500', lowStockThreshold: 4);
    expect($created->availableQuantity)->toBe(15)
        ->and($created->lowStockThreshold)->toBe(4);

    $replenished = $restock->handle('SKU-NEW-ITEM', 10, 'PO-501');
    expect($replenished->availableQuantity)->toBe(25)
        ->and(StockMovement::query()->where('type', StockMovementType::Restock)->count())->toBe(2);
});

test('throws InsufficientStockException when reserving or deducting more than available', function (): void {
    StockItem::factory()->create([
        'sku' => 'SKU-LIMITED',
        'available_quantity' => 2,
        'reserved_quantity' => 1,
    ]);

    $inventory = app(InventoryContract::class);

    expect(fn () => $inventory->reserveStock('SKU-LIMITED', 3, 'ORD-FAIL'))
        ->toThrow(InsufficientStockException::class, 'requested 3, available 2')
        ->and(fn () => $inventory->deductStock('SKU-LIMITED', 3, 'ORD-FAIL'))
        ->toThrow(InsufficientStockException::class)
        ->and(fn () => $inventory->deductStock('SKU-LIMITED', 2, 'ORD-FAIL', fromReservation: true))
        ->toThrow(InsufficientStockException::class, 'requested 2, available 1')
        ->and(fn () => $inventory->reserveStock('SKU-MISSING', 1, 'ORD-FAIL'))
        ->toThrow(InsufficientStockException::class, 'requested 1, available 0');

    expect(StockMovement::query()->count())->toBe(0);
});

test('rejects releasing more than reserved quantity or non-positive quantities', function (): void {
    StockItem::factory()->create([
        'sku' => 'SKU-SAFE',
        'available_quantity' => 5,
        'reserved_quantity' => 2,
    ]);

    $inventory = app(InventoryContract::class);

    expect(fn () => $inventory->releaseStock('SKU-SAFE', 3, 'ORD-OVER'))
        ->toThrow(InvalidStockOperationException::class, 'only 2 units are currently reserved')
        ->and(fn () => $inventory->reserveStock('SKU-SAFE', 0, 'ORD-ZERO'))
        ->toThrow(InvalidStockOperationException::class)
        ->and(fn () => $inventory->releaseStock('SKU-SAFE', -1, 'ORD-NEG'))
        ->toThrow(InvalidStockOperationException::class)
        ->and(fn () => $inventory->deductStock('SKU-SAFE', 0, 'ORD-ZERO'))
        ->toThrow(InvalidStockOperationException::class);
});

test('dispatches LowStockReached when crossing threshold and StockDepleted when hitting zero', function (): void {
    Event::fake([LowStockReached::class, StockDepleted::class]);

    StockItem::factory()->create([
        'sku' => 'SKU-WATCH',
        'available_quantity' => 7,
        'reserved_quantity' => 0,
        'low_stock_threshold' => 5,
    ]);

    $inventory = app(InventoryContract::class);

    // Crosses from 7 -> 5 (threshold = 5): dispatches LowStockReached
    $inventory->reserveStock('SKU-WATCH', 2, 'ORD-1');
    Event::assertDispatchedTimes(LowStockReached::class, 1);
    Event::assertDispatched(LowStockReached::class, static fn (LowStockReached $event): bool => $event->sku === 'SKU-WATCH'
        && $event->availableQuantity === 5
        && $event->threshold === 5
        && $event->referenceId === 'ORD-1'
    );

    // Moves from 5 -> 4 (already below/at threshold): does not re-dispatch LowStockReached
    $inventory->reserveStock('SKU-WATCH', 1, 'ORD-2');
    Event::assertDispatchedTimes(LowStockReached::class, 1);
    Event::assertNotDispatched(StockDepleted::class);

    // Depletes remaining 4 -> 0: dispatches StockDepleted
    $inventory->deductStock('SKU-WATCH', 4, 'ORD-3');
    Event::assertDispatchedTimes(StockDepleted::class, 1);
    Event::assertDispatched(StockDepleted::class, static fn (StockDepleted $event): bool => $event->sku === 'SKU-WATCH'
        && $event->reservedQuantity === 3
        && $event->referenceId === 'ORD-3'
    );
});

test('discards after-commit inventory events when enclosing transaction rolls back', function (): void {
    $dispatchedEvents = [];
    Event::listen(StockDepleted::class, static function (StockDepleted $event) use (&$dispatchedEvents): void {
        $dispatchedEvents[] = $event;
    });

    StockItem::factory()->create([
        'sku' => 'SKU-ROLLBACK',
        'available_quantity' => 2,
        'reserved_quantity' => 0,
    ]);

    $inventory = app(InventoryContract::class);

    try {
        DB::transaction(function () use ($inventory): void {
            $inventory->reserveStock('SKU-ROLLBACK', 2, 'ORD-RB');

            throw new RuntimeException('Simulated downstream payment failure');
        });
    } catch (RuntimeException) {
        // Expected rollback
    }

    expect($dispatchedEvents)->toBeEmpty()
        ->and(StockItem::query()->where('sku', 'SKU-ROLLBACK')->value('available_quantity'))->toBe(2);
});

test('retrieves batch statuses and filters SKUs by availability through InventoryContract', function (): void {
    StockItem::factory()->create(['sku' => 'SKU-IN', 'available_quantity' => 4]);
    StockItem::factory()->outOfStock()->create(['sku' => 'SKU-OUT']);

    $inventory = app(InventoryContract::class);

    $inStock = $inventory->filterSkusByAvailability(['SKU-IN', 'SKU-OUT', 'SKU-UNTRACKED'], inStock: true);
    $outOfStock = $inventory->filterSkusByAvailability(['SKU-IN', 'SKU-OUT', 'SKU-UNTRACKED'], inStock: false);
    $statuses = $inventory->getStockStatuses(['SKU-IN', 'SKU-UNTRACKED']);

    expect($inStock)->toBe(['SKU-IN'])
        ->and($outOfStock)->toBe(['SKU-OUT', 'SKU-UNTRACKED'])
        ->and($statuses['SKU-IN']->inStock)->toBeTrue()
        ->and($statuses['SKU-UNTRACKED']->inStock)->toBeFalse();
});
