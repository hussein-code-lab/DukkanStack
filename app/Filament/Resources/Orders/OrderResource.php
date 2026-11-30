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

    protected static ?int $navigationSort = 1;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('admin.nav.sales');
    }

    public static function getModelLabel(): string
    {
        return __('admin.resources.order.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.resources.order.plural');
    }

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
                Section::make(__('admin.resources.order.summary_section'))
                    ->schema([
                        TextEntry::make('order_number')
                            ->label(__('admin.resources.order.order_number'))
                            ->copyable(),
                        TextEntry::make('status')
                            ->label(__('admin.resources.order.status'))
                            ->badge()
                            ->formatStateUsing(static fn (OrderStatus $state): string => __('admin.enums.order_status.'.$state->value))
                            ->color(static fn (OrderStatus $state): string => self::statusColor($state)),
                        TextEntry::make('customer_email')
                            ->label(__('admin.resources.order.customer_email'))
                            ->copyable(),
                        TextEntry::make('customer_phone')
                            ->label(__('admin.resources.order.customer_phone')),
                        TextEntry::make('payment_reference')
                            ->label(__('admin.resources.order.payment_ref'))
                            ->placeholder('-'),
                        TextEntry::make('coupon_code')
                            ->label(__('admin.resources.order.coupon'))
                            ->placeholder('-'),
                        TextEntry::make('shipment_tracking')
                            ->label(__('admin.resources.order.shipment_tracking'))
                            ->state(static function (Order $record): string {
                                $shipment = app(ShippingContract::class)->findByOrderId($record->id);

                                return $shipment !== null
                                    ? strtoupper($shipment->provider)." — {$shipment->trackingNumber}"
                                    : __('admin.resources.order.not_dispatched');
                            }),
                        TextEntry::make('cancellation_reason')
                            ->label(__('admin.resources.order.cancel_reason'))
                            ->placeholder('-'),
                    ])
                    ->columns(4),

                Section::make(__('admin.resources.order.financial_section'))
                    ->schema([
                        TextEntry::make('subtotal_amount')
                            ->label(__('admin.resources.order.subtotal'))
                            ->formatStateUsing(static fn (int $state, Order $record): string => $record->subtotal()->formatLocalized()),
                        TextEntry::make('discount_amount')
                            ->label(__('admin.resources.order.discount'))
                            ->formatStateUsing(static fn (int $state, Order $record): string => $record->discount()->formatLocalized()),
                        TextEntry::make('tax_amount')
                            ->label(__('admin.resources.order.tax'))
                            ->formatStateUsing(static fn (int $state, Order $record): string => $record->tax()->formatLocalized()),
                        TextEntry::make('shipping_fee_amount')
                            ->label(__('admin.resources.order.shipping_fee'))
                            ->formatStateUsing(static fn (int $state, Order $record): string => $record->shippingFee()->formatLocalized()),
                        TextEntry::make('total_amount')
                            ->label(__('admin.resources.order.grand_total'))
                            ->weight('bold')
                            ->formatStateUsing(static fn (int $state, Order $record): string => $record->total()->formatLocalized()),
                    ])
                    ->columns(5),

                Section::make(__('admin.resources.order.destination_section'))
                    ->schema([
                        TextEntry::make('recipient')
                            ->label(__('admin.resources.order.recipient'))
                            ->state(static fn (Order $record): string => (string) ($record->shippingAddressData()['recipient_name'] ?? '-')),
                        TextEntry::make('street')
                            ->label(__('admin.resources.order.address'))
                            ->state(static function (Order $record): string {
                                $addr = $record->shippingAddressData();
                                $parts = array_filter([
                                    $addr['line1'] ?? null,
                                    $addr['line2'] ?? null,
                                ], static fn (mixed $v): bool => is_string($v) && $v !== '');

                                return $parts !== [] ? implode(', ', $parts) : '-';
                            }),
                        TextEntry::make('city_gov')
                            ->label(__('admin.resources.order.city_gov'))
                            ->state(static function (Order $record): string {
                                $addr = $record->shippingAddressData();
                                $city = is_string($addr['city'] ?? null) ? $addr['city'] : '';
                                $gov = is_string($addr['governorate'] ?? null) ? $addr['governorate'] : '';

                                return trim("{$city}, {$gov}", ', ');
                            }),
                        TextEntry::make('country')
                            ->label(__('admin.resources.order.country'))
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
                    ->label(__('admin.resources.order.order_number'))
                    ->searchable()
                    ->sortable()
                    ->copyable(),
                TextColumn::make('customer_email')
                    ->label(__('admin.resources.order.customer_email'))
                    ->searchable(),
                TextColumn::make('status')
                    ->label(__('admin.resources.order.status'))
                    ->badge()
                    ->formatStateUsing(static fn (OrderStatus $state): string => __('admin.enums.order_status.'.$state->value))
                    ->color(static fn (OrderStatus $state): string => self::statusColor($state)),
                TextColumn::make('items_count')
                    ->label(__('admin.resources.order.items_count'))
                    ->numeric(),
                TextColumn::make('total_amount')
                    ->label(__('admin.resources.order.grand_total'))
                    ->formatStateUsing(static fn (int $state, Order $record): string => $record->total()->formatLocalized())
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label(__('admin.resources.order.placed_at'))
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label(__('admin.resources.order.status'))
                    ->options([
                        OrderStatus::Pending->value => __('admin.enums.order_status.pending'),
                        OrderStatus::Paid->value => __('admin.enums.order_status.paid'),
                        OrderStatus::Processing->value => __('admin.enums.order_status.processing'),
                        OrderStatus::Shipped->value => __('admin.enums.order_status.shipped'),
                        OrderStatus::Delivered->value => __('admin.enums.order_status.delivered'),
                        OrderStatus::Cancelled->value => __('admin.enums.order_status.cancelled'),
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
                ->label(__('admin.resources.order.mark_processing'))
                ->icon(Heroicon::OutlinedCog6Tooth)
                ->color('info')
                ->requiresConfirmation()
                ->visible(static fn (Order $record): bool => $record->status === OrderStatus::Paid
                    && $record->state()->canTransitionTo(OrderStatus::Processing))
                ->action(static function (Order $record): void {
                    app(OrderContract::class)->transitionStatus($record->id, OrderStatus::Processing);
                    $record->refresh();

                    Notification::make()
                        ->title(__('admin.resources.order.moved_processing_title', ['number' => $record->order_number]))
                        ->success()
                        ->send();
                }),

            Action::make('dispatchShipment')
                ->label(__('admin.resources.order.dispatch_shipment'))
                ->icon(Heroicon::OutlinedTruck)
                ->color('primary')
                ->visible(static fn (Order $record): bool => ($record->status === OrderStatus::Paid || $record->status === OrderStatus::Processing)
                    && app(ShippingContract::class)->findByOrderId($record->id) === null)
                ->schema([
                    Select::make('provider')
                        ->label(__('admin.resources.order.carrier'))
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
                        ->title(__('admin.resources.order.shipment_created_title', ['tracking' => $shipment->trackingNumber]))
                        ->body(__('admin.resources.order.shipment_created_body', [
                            'number' => $record->order_number,
                            'provider' => strtoupper($shipment->provider),
                        ]))
                        ->success()
                        ->send();
                }),

            Action::make('markDelivered')
                ->label(__('admin.resources.order.mark_delivered'))
                ->icon(Heroicon::OutlinedCheckBadge)
                ->color('success')
                ->requiresConfirmation()
                ->visible(static fn (Order $record): bool => $record->status === OrderStatus::Shipped
                    && $record->state()->canTransitionTo(OrderStatus::Delivered))
                ->action(static function (Order $record): void {
                    app(OrderContract::class)->transitionStatus($record->id, OrderStatus::Delivered);
                    $record->refresh();

                    Notification::make()
                        ->title(__('admin.resources.order.marked_delivered_title', ['number' => $record->order_number]))
                        ->success()
                        ->send();
                }),

            Action::make('cancelOrder')
                ->label(__('admin.resources.order.cancel_order'))
                ->icon(Heroicon::OutlinedXCircle)
                ->color('danger')
                ->visible(static fn (Order $record): bool => $record->state()->canTransitionTo(OrderStatus::Cancelled))
                ->schema([
                    Textarea::make('reason')
                        ->label(__('admin.resources.order.cancel_reason'))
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
                        ->title(__('admin.resources.order.order_cancelled_title', ['number' => $record->order_number]))
                        ->body(__('admin.resources.order.order_cancelled_body'))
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
