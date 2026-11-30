<?php

declare(strict_types=1);

use DukkanStack\Modules\Order\Enums\OrderStatus;
use DukkanStack\Modules\Order\Exceptions\InvalidOrderStateTransitionException;
use DukkanStack\Modules\Order\States\CancelledOrderState;
use DukkanStack\Modules\Order\States\DeliveredOrderState;
use DukkanStack\Modules\Order\States\OrderState;
use DukkanStack\Modules\Order\States\PaidOrderState;
use DukkanStack\Modules\Order\States\PendingOrderState;
use DukkanStack\Modules\Order\States\ProcessingOrderState;
use DukkanStack\Modules\Order\States\ShippedOrderState;

test('resolves concrete state class for every OrderStatus enum case', function (): void {
    expect(OrderState::fromStatus(OrderStatus::Pending))->toBeInstanceOf(PendingOrderState::class)
        ->and(OrderState::fromStatus(OrderStatus::Paid))->toBeInstanceOf(PaidOrderState::class)
        ->and(OrderState::fromStatus(OrderStatus::Processing))->toBeInstanceOf(ProcessingOrderState::class)
        ->and(OrderState::fromStatus(OrderStatus::Shipped))->toBeInstanceOf(ShippedOrderState::class)
        ->and(OrderState::fromStatus(OrderStatus::Delivered))->toBeInstanceOf(DeliveredOrderState::class)
        ->and(OrderState::fromStatus(OrderStatus::Cancelled))->toBeInstanceOf(CancelledOrderState::class);
});

test('permits every valid order lifecycle transition', function (OrderStatus $from, OrderStatus $to): void {
    $currentState = OrderState::fromStatus($from);

    expect($currentState->canTransitionTo($to))->toBeTrue();

    $nextState = $currentState->transitionTo($to);
    expect($nextState->status())->toBe($to);
})->with([
    'Pending -> Paid' => [OrderStatus::Pending, OrderStatus::Paid],
    'Pending -> Processing (COD)' => [OrderStatus::Pending, OrderStatus::Processing],
    'Pending -> Cancelled' => [OrderStatus::Pending, OrderStatus::Cancelled],
    'Paid -> Processing' => [OrderStatus::Paid, OrderStatus::Processing],
    'Paid -> Cancelled' => [OrderStatus::Paid, OrderStatus::Cancelled],
    'Processing -> Shipped' => [OrderStatus::Processing, OrderStatus::Shipped],
    'Shipped -> Delivered' => [OrderStatus::Shipped, OrderStatus::Delivered],
]);

test('supports explicit convenience transition methods on OrderState', function (): void {
    $state = OrderState::fromStatus(OrderStatus::Pending)
        ->toPaid()
        ->toProcessing()
        ->toShipped()
        ->toDelivered();

    expect($state)->toBeInstanceOf(DeliveredOrderState::class)
        ->and($state->status())->toBe(OrderStatus::Delivered);
});

/**
 * @return array<string, array{OrderStatus, OrderStatus}>
 */
function invalidTransitionPairs(): array
{
    $allowedMap = [
        OrderStatus::Pending->value => [OrderStatus::Paid, OrderStatus::Processing, OrderStatus::Cancelled],
        OrderStatus::Paid->value => [OrderStatus::Processing, OrderStatus::Cancelled],
        OrderStatus::Processing->value => [OrderStatus::Shipped],
        OrderStatus::Shipped->value => [OrderStatus::Delivered],
        OrderStatus::Delivered->value => [],
        OrderStatus::Cancelled->value => [],
    ];

    $pairs = [];

    foreach (OrderStatus::cases() as $from) {
        foreach (OrderStatus::cases() as $to) {
            if (! in_array($to, $allowedMap[$from->value], true)) {
                $pairs["{$from->value} -> {$to->value}"] = [$from, $to];
            }
        }
    }

    return $pairs;
}

test('rejects every disallowed state transition across all 6 states', function (OrderStatus $from, OrderStatus $to): void {
    $state = OrderState::fromStatus($from);

    expect($state->canTransitionTo($to))->toBeFalse();

    try {
        $state->transitionTo($to);
        $this->fail("Expected InvalidOrderStateTransitionException for {$from->value} -> {$to->value}");
    } catch (InvalidOrderStateTransitionException $exception) {
        expect($exception->fromStatus)->toBe($from)
            ->and($exception->toStatus)->toBe($to);
    }
})->with(invalidTransitionPairs());
