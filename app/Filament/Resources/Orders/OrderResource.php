<?php

declare(strict_types=1);

namespace App\Filament\Resources\Orders;

use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Filament\Resources\Orders\Pages\ViewOrder;
use App\Filament\Resources\Orders\RelationManagers\OrderItemsRelationManager;
use BackedEnum;
use DukkanStack\Modules\Order\Contracts\OrderContract;
use DukkanStack\Modules\Order\Enums\OrderStatus;
use DukkanStack\Modules\Order\Models\Order;
use DukkanStack\Modules\Shipping\Contracts\ShippingContract;
use DukkanStack\Modules\Shipping\DTOs\CreateShipmentDTO;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

/**
 * @extends resource<Order>
 */
class OrderResource extends Resource
{
    protected static ?string $model = Order::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static string|UnitEnum|null $navigationGroup = 'Sales & Fulfillment';

    protected static ?int $navigationSort = 1;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    /**
     * @return Builder<Order>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withCount('items');
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Order Summary')
                    ->schema([
                        TextEntry::make('order_number')
                            ->label('Order #')
                            ->copyable(),
                        TextEntry::make('status')
                            ->badge()
                            ->formatStateUsing(static fn (OrderStatus $state): string => ucfirst($state->value))
                            ->color(static fn (OrderStatus $state): string => self::statusColor($state)),
                        TextEntry::make('customer_email')
                            ->label('Customer Email')
                            ->copyable(),
                        TextEntry::make('customer_phone')
                            ->label('Customer Phone'),
                        TextEntry::make('payment_reference')
                            ->label('Payment Reference')
                            ->placeholder('-'),
                        TextEntry::make('coupon_code')
                            ->label('Coupon')
                            ->placeholder('-'),
                        TextEntry::make('shipment_tracking')
                            ->label('Shipment Tracking')
                            ->state(static function (Order $record): string {
                                $shipment = app(ShippingContract::class)->findByOrderId($record->id);

                                return $shipment !== null
                                    ? strtoupper($shipment->provider)." — {$shipment->trackingNumber}"
                                    : 'Not dispatched yet';
                            }),
                        TextEntry::make('cancellation_reason')
                            ->label('Cancellation Reason')
                            ->placeholder('-'),
                    ])
                    ->columns(4),

                Section::make('Financial Breakdown')
                    ->schema([
                        TextEntry::make('subtotal_amount')
                            ->label('Subtotal')
                            ->formatStateUsing(static fn (int $state, Order $record): string => $record->subtotal()->format()),
                        TextEntry::make('discount_amount')
                            ->label('Discount')
                            ->formatStateUsing(static fn (int $state, Order $record): string => $record->discount()->format()),
                        TextEntry::make('tax_amount')
                            ->label('VAT Tax')
                            ->formatStateUsing(static fn (int $state, Order $record): string => $record->tax()->format()),
                        TextEntry::make('shipping_fee_amount')
                            ->label('Shipping Fee')
                            ->formatStateUsing(static fn (int $state, Order $record): string => $record->shippingFee()->format()),
                        TextEntry::make('total_amount')
                            ->label('Grand Total')
                            ->weight('bold')
                            ->formatStateUsing(static fn (int $state, Order $record): string => $record->total()->format()),
                    ])
                    ->columns(5),

                Section::make('Shipping Destination')
                    ->schema([
                        TextEntry::make('recipient')
                            ->label('Recipient')
                            ->state(static fn (Order $record): string => (string) ($record->shippingAddressData()['recipient_name'] ?? '-')),
                        TextEntry::make('street')
                            ->label('Address')
                            ->state(static function (Order $record): string {
                                $addr = $record->shippingAddressData();
                                $parts = array_filter([
                                    $addr['line1'] ?? null,
                                    $addr['line2'] ?? null,
                                ], static fn (mixed $v): bool => is_string($v) && $v !== '');

                                return $parts !== [] ? implode(', ', $parts) : '-';
                            }),
                        TextEntry::make('city_gov')
                            ->label('City / Governorate')
                            ->state(static function (Order $record): string {
                                $addr = $record->shippingAddressData();
                                $city = is_string($addr['city'] ?? null) ? $addr['city'] : '';
                                $gov = is_string($addr['governorate'] ?? null) ? $addr['governorate'] : '';

                                return trim("{$city}, {$gov}", ', ');
                            }),
                        TextEntry::make('country')
                            ->label('Country')
                            ->state(static fn (Order $record): string => (string) ($record->shippingAddressData()['country'] ?? 'EG')),
                    ])
                    ->columns(4),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('order_number')
                    ->label('Order #')
                    ->searchable()
                    ->sortable()
                    ->copyable(),
                TextColumn::make('customer_email')
                    ->label('Customer')
                    ->searchable(),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(static fn (OrderStatus $state): string => ucfirst($state->value))
                    ->color(static fn (OrderStatus $state): string => self::statusColor($state)),
                TextColumn::make('items_count')
                    ->label('Items')
                    ->numeric(),
                TextColumn::make('total_amount')
                    ->label('Total')
                    ->formatStateUsing(static fn (int $state, Order $record): string => $record->total()->format())
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label('Placed At')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        OrderStatus::Pending->value => 'Pending',
                        OrderStatus::Paid->value => 'Paid',
                        OrderStatus::Processing->value => 'Processing',
                        OrderStatus::Shipped->value => 'Shipped',
                        OrderStatus::Delivered->value => 'Delivered',
                        OrderStatus::Cancelled->value => 'Cancelled',
                    ]),
            ])
            ->recordActions([
                ViewAction::make(),
                ...self::lifecycleActions(),
            ]);
    }

    /**
     * @return list<Action>
     */
    public static function lifecycleActions(): array
    {
        return [
            Action::make('markProcessing')
                ->label('Mark Processing')
                ->icon(Heroicon::OutlinedCog6Tooth)
                ->color('info')
                ->requiresConfirmation()
                ->visible(static fn (Order $record): bool => $record->status === OrderStatus::Paid
                    && $record->state()->canTransitionTo(OrderStatus::Processing))
                ->action(static function (Order $record): void {
                    app(OrderContract::class)->transitionStatus($record->id, OrderStatus::Processing);
                    $record->refresh();

                    Notification::make()
                        ->title("Order {$record->order_number} moved to Processing")
                        ->success()
                        ->send();
                }),

            Action::make('dispatchShipment')
                ->label('Dispatch Shipment')
                ->icon(Heroicon::OutlinedTruck)
                ->color('primary')
                ->visible(static fn (Order $record): bool => ($record->status === OrderStatus::Paid || $record->status === OrderStatus::Processing)
                    && app(ShippingContract::class)->findByOrderId($record->id) === null)
                ->schema([
                    Select::make('provider')
                        ->label('Shipping Carrier')
                        ->options([
                            'bosta' => 'Bosta Express',
                            'aramex' => 'Aramex',
                        ])
                        ->default('bosta')
                        ->required(),
                ])
                ->action(static function (Order $record, array $data): void {
                    $provider = isset($data['provider']) && is_string($data['provider'])
                        ? $data['provider']
                        : 'bosta';

                    $shipment = app(ShippingContract::class)->createShipment(new CreateShipmentDTO(
                        orderId: $record->id,
                        provider: $provider,
                    ));
                    $record->refresh();

                    Notification::make()
                        ->title("Shipment Created ({$shipment->trackingNumber})")
                        ->body("Order {$record->order_number} is now Shipped via ".strtoupper($shipment->provider).'.')
                        ->success()
                        ->send();
                }),

            Action::make('markDelivered')
                ->label('Mark Delivered')
                ->icon(Heroicon::OutlinedCheckBadge)
                ->color('success')
                ->requiresConfirmation()
                ->visible(static fn (Order $record): bool => $record->status === OrderStatus::Shipped
                    && $record->state()->canTransitionTo(OrderStatus::Delivered))
                ->action(static function (Order $record): void {
                    app(OrderContract::class)->transitionStatus($record->id, OrderStatus::Delivered);
                    $record->refresh();

                    Notification::make()
                        ->title("Order {$record->order_number} marked as Delivered")
                        ->success()
                        ->send();
                }),

            Action::make('cancelOrder')
                ->label('Cancel Order')
                ->icon(Heroicon::OutlinedXCircle)
                ->color('danger')
                ->visible(static fn (Order $record): bool => $record->state()->canTransitionTo(OrderStatus::Cancelled))
                ->schema([
                    Textarea::make('reason')
                        ->label('Cancellation Reason')
                        ->required()
                        ->maxLength(255),
                ])
                ->action(static function (Order $record, array $data): void {
                    $reason = isset($data['reason']) && is_string($data['reason'])
                        ? trim($data['reason'])
                        : 'Cancelled by operations admin';

                    app(OrderContract::class)->cancelOrder($record->id, $reason);
                    $record->refresh();

                    Notification::make()
                        ->title("Order {$record->order_number} Cancelled")
                        ->body('Inventory reservations/allocations were reconciled automatically.')
                        ->warning()
                        ->send();
                }),
        ];
    }

    public static function statusColor(OrderStatus $status): string
    {
        return match ($status) {
            OrderStatus::Pending => 'warning',
            OrderStatus::Paid => 'info',
            OrderStatus::Processing => 'primary',
            OrderStatus::Shipped => 'info',
            OrderStatus::Delivered => 'success',
            OrderStatus::Cancelled => 'danger',
        };
    }

    public static function getRelations(): array
    {
        return [
            OrderItemsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOrders::route('/'),
            'view' => ViewOrder::route('/{record}'),
        ];
    }
}
