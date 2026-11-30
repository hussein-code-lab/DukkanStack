<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Filament\Resources\Orders\OrderResource;
use DukkanStack\Modules\Order\Enums\OrderStatus;
use DukkanStack\Modules\Order\Models\Order;
use DukkanStack\Modules\Payment\Contracts\PaymentContract;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class LatestOrdersWidget extends TableWidget
{
    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = 'full';

    /**
     * @var array<string, string>|null
     */
    private ?array $gatewayByOrderId = null;

    public function table(Table $table): Table
    {
        return $table
            ->heading(__('admin.widgets.latest_orders.heading'))
            ->query(
                Order::query()
                    ->withCount('items')
                    ->latest('created_at')
                    ->limit(5)
            )
            ->paginated(false)
            ->emptyStateHeading(__('admin.widgets.latest_orders.empty_heading'))
            ->columns([
                TextColumn::make('order_number')
                    ->label(__('admin.resources.order.order_number'))
                    ->weight('bold')
                    ->copyable(),

                TextColumn::make('customer_display')
                    ->label(__('admin.widgets.latest_orders.customer'))
                    ->state(static function (Order $record): string {
                        $recipient = $record->shippingAddressData()['recipient_name'] ?? null;

                        return is_string($recipient) && trim($recipient) !== ''
                            ? trim($recipient)." ({$record->customer_email})"
                            : $record->customer_email;
                    }),

                TextColumn::make('status')
                    ->label(__('admin.resources.order.status'))
                    ->badge()
                    ->formatStateUsing(static fn (OrderStatus $state): string => __('admin.enums.order_status.'.$state->value))
                    ->color(static fn (OrderStatus $state): string => OrderResource::statusColor($state)),

                TextColumn::make('payment_gateway')
                    ->label(__('admin.widgets.latest_orders.gateway'))
                    ->badge()
                    ->color('gray')
                    ->state(fn (Order $record): string => $this->gatewaysForLatestOrders()[$record->id]
                        ?? __('admin.widgets.latest_orders.unassigned_gateway')),

                TextColumn::make('total_amount')
                    ->label(__('admin.resources.order.grand_total'))
                    ->weight('bold')
                    ->formatStateUsing(static fn (int $state, Order $record): string => $record->total()->formatLocalized()),

                TextColumn::make('created_at')
                    ->label(__('admin.resources.order.placed_at'))
                    ->dateTime(),
            ])
            ->recordActions([
                Action::make('manageOrder')
                    ->label(__('admin.widgets.latest_orders.manage_action'))
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->color('primary')
                    ->url(static fn (Order $record): string => OrderResource::getUrl('view', ['record' => $record])),
            ]);
    }

    /**
     * Batch-resolve payment gateways for the 5 latest orders in a single query.
     *
     * @return array<string, string>
     */
    private function gatewaysForLatestOrders(): array
    {
        if ($this->gatewayByOrderId !== null) {
            return $this->gatewayByOrderId;
        }

        /** @var list<string> $latestIds */
        $latestIds = array_values(array_map(
            static fn (mixed $id): string => (string) $id,
            Order::query()->latest('created_at')->limit(5)->pluck('id')->all(),
        ));

        $payments = app(PaymentContract::class)->getLatestByOrderIds($latestIds);
        $resolved = [];

        foreach ($payments as $orderId => $payment) {
            $resolved[$orderId] = strtoupper($payment->gateway);
        }

        return $this->gatewayByOrderId = $resolved;
    }
}
