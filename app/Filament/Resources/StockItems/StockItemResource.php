<?php

declare(strict_types=1);

namespace App\Filament\Resources\StockItems;

use App\Filament\Resources\StockItems\Pages\ListStockItems;
use App\Filament\Resources\StockItems\Pages\ViewStockItem;
use App\Filament\Resources\StockItems\RelationManagers\StockMovementsRelationManager;
use BackedEnum;
use DukkanStack\Modules\Inventory\Contracts\InventoryContract;
use DukkanStack\Modules\Inventory\Models\StockItem;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

/**
 * @extends resource<StockItem>
 */
class StockItemResource extends Resource
{
    protected static ?string $model = StockItem::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArchiveBox;

    protected static string|UnitEnum|null $navigationGroup = 'Inventory';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Stock Levels';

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

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Inventory Snapshot')
                    ->schema([
                        TextEntry::make('sku')
                            ->label('SKU')
                            ->copyable(),
                        TextEntry::make('available_quantity')
                            ->label('Available Quantity')
                            ->badge()
                            ->color(static fn (int $state, StockItem $record): string => match (true) {
                                $state === 0 => 'danger',
                                $state <= $record->low_stock_threshold => 'warning',
                                default => 'success',
                            }),
                        TextEntry::make('reserved_quantity')
                            ->label('Reserved Quantity')
                            ->badge()
                            ->color('info'),
                        TextEntry::make('low_stock_threshold')
                            ->label('Low-Stock Threshold'),
                    ])
                    ->columns(4),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('sku')
                    ->label('SKU')
                    ->searchable()
                    ->sortable()
                    ->copyable(),
                TextColumn::make('available_quantity')
                    ->label('Available')
                    ->numeric()
                    ->sortable()
                    ->badge()
                    ->color(static fn (int $state, StockItem $record): string => match (true) {
                        $state === 0 => 'danger',
                        $state <= $record->low_stock_threshold => 'warning',
                        default => 'success',
                    }),
                TextColumn::make('reserved_quantity')
                    ->label('Reserved')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('low_stock_threshold')
                    ->label('Threshold')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                Filter::make('low_stock')
                    ->label('Low or Out of Stock')
                    ->query(static fn (Builder $query): Builder => $query->whereColumn('available_quantity', '<=', 'low_stock_threshold')),
            ])
            ->recordActions([
                ViewAction::make(),
                self::makeRestockRowAction(),
            ]);
    }

    public static function makeRestockRowAction(): Action
    {
        return Action::make('restock')
            ->label('Restock Inventory')
            ->icon(Heroicon::OutlinedPlusCircle)
            ->color('success')
            ->schema([
                TextInput::make('quantity')
                    ->label('Units to Add')
                    ->numeric()
                    ->integer()
                    ->minValue(1)
                    ->required(),
                TextInput::make('reference_id')
                    ->label('Purchase Order / Reference ID')
                    ->default('ADMIN-RESTOCK')
                    ->required()
                    ->maxLength(100),
                Textarea::make('notes')
                    ->label('Audit Notes')
                    ->maxLength(500),
            ])
            ->action(static function (StockItem $record, array $data): void {
                $quantity = isset($data['quantity']) && is_numeric($data['quantity']) ? (int) $data['quantity'] : 0;
                $referenceId = isset($data['reference_id']) && is_string($data['reference_id'])
                    ? trim($data['reference_id'])
                    : 'ADMIN-RESTOCK';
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
                    ->title("Restocked {$status->sku}")
                    ->body("Available quantity is now {$status->availableQuantity} units.")
                    ->success()
                    ->send();
            });
    }

    public static function getRelations(): array
    {
        return [
            StockMovementsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListStockItems::route('/'),
            'view' => ViewStockItem::route('/{record}'),
        ];
    }
}
