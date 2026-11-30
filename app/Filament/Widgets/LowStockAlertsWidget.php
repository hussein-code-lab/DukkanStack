<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use DukkanStack\Modules\Inventory\Contracts\InventoryContract;
use DukkanStack\Modules\Inventory\Models\StockItem;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class LowStockAlertsWidget extends TableWidget
{
    protected static ?int $sort = 5;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading(__('admin.widgets.low_stock_table.heading'))
            ->query(
                StockItem::query()
                    ->whereColumn('available_quantity', '<=', 'low_stock_threshold')
                    ->orderBy('available_quantity')
                    ->orderBy('sku')
            )
            ->defaultPaginationPageOption(5)
            ->emptyStateHeading(__('admin.widgets.low_stock_table.empty_heading'))
            ->columns([
                TextColumn::make('sku')
                    ->label(__('admin.resources.stock.sku'))
                    ->weight('bold')
                    ->copyable(),

                TextColumn::make('available_quantity')
                    ->label(__('admin.resources.stock.available'))
                    ->numeric()
                    ->badge()
                    ->color(static fn (int $state): string => $state === 0 ? 'danger' : 'warning'),

                TextColumn::make('reserved_quantity')
                    ->label(__('admin.resources.stock.reserved'))
                    ->numeric()
                    ->badge()
                    ->color('info'),

                TextColumn::make('low_stock_threshold')
                    ->label(__('admin.resources.stock.threshold'))
                    ->numeric(),
            ])
            ->recordActions([
                Action::make('restock')
                    ->label(__('admin.widgets.low_stock_table.restock_action'))
                    ->icon(Heroicon::OutlinedPlusCircle)
                    ->color('success')
                    ->schema([
                        TextInput::make('quantity')
                            ->label(__('admin.resources.stock.units_to_add'))
                            ->numeric()
                            ->integer()
                            ->minValue(1)
                            ->default(20)
                            ->required(),
                        TextInput::make('reference_id')
                            ->label(__('admin.resources.stock.reference_id'))
                            ->default('DASHBOARD-RESTOCK')
                            ->required()
                            ->maxLength(100),
                        Textarea::make('notes')
                            ->label(__('admin.resources.stock.notes'))
                            ->maxLength(500),
                    ])
                    ->action(static function (StockItem $record, array $data): void {
                        $quantity = isset($data['quantity']) && is_numeric($data['quantity']) ? (int) $data['quantity'] : 0;
                        $referenceId = isset($data['reference_id']) && is_string($data['reference_id'])
                            ? trim($data['reference_id'])
                            : 'DASHBOARD-RESTOCK';
                        $notes = isset($data['notes']) && is_string($data['notes']) && trim($data['notes']) !== ''
                            ? trim($data['notes'])
                            : null;

                        $status = app(InventoryContract::class)->restockStock(
                            sku: $record->sku,
                            quantity: $quantity,
                            referenceId: $referenceId,
                            referenceType: 'admin_restock',
                            notes: $notes,
                        );

                        Notification::make()
                            ->title(__('admin.resources.stock.restocked_title', ['sku' => $status->sku]))
                            ->body(__('admin.resources.stock.restocked_body', ['qty' => $status->availableQuantity]))
                            ->success()
                            ->send();
                    }),
            ]);
    }
}
