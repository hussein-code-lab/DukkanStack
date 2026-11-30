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

    protected static ?int $navigationSort = 1;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('admin.nav.inventory');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.resources.stock.plural');
    }

    public static function getModelLabel(): string
    {
        return __('admin.resources.stock.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.resources.stock.plural');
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

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('admin.resources.stock.section'))
                    ->schema([
                        TextEntry::make('sku')
                            ->label(__('admin.resources.stock.sku'))
                            ->copyable(),
                        TextEntry::make('available_quantity')
                            ->label(__('admin.resources.stock.available'))
                            ->badge()
                            ->color(static fn (int $state, StockItem $record): string => match (true) {
                                $state === 0 => 'danger',
                                $state <= $record->low_stock_threshold => 'warning',
                                default => 'success',
                            }),
                        TextEntry::make('reserved_quantity')
                            ->label(__('admin.resources.stock.reserved'))
                            ->badge()
                            ->color('info'),
                        TextEntry::make('low_stock_threshold')
                            ->label(__('admin.resources.stock.threshold')),
                    ])
                    ->columns(4),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('sku')
                    ->label(__('admin.resources.stock.sku'))
                    ->searchable()
                    ->sortable()
                    ->copyable(),
                TextColumn::make('available_quantity')
                    ->label(__('admin.resources.stock.available'))
                    ->numeric()
                    ->sortable()
                    ->badge()
                    ->color(static fn (int $state, StockItem $record): string => match (true) {
                        $state === 0 => 'danger',
                        $state <= $record->low_stock_threshold => 'warning',
                        default => 'success',
                    }),
                TextColumn::make('reserved_quantity')
                    ->label(__('admin.resources.stock.reserved'))
                    ->numeric()
                    ->sortable(),
                TextColumn::make('low_stock_threshold')
                    ->label(__('admin.resources.stock.threshold'))
                    ->numeric()
                    ->sortable(),
                TextColumn::make('updated_at')
                    ->label(__('admin.resources.category.updated_at'))
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                Filter::make('low_stock')
                    ->label(__('admin.resources.stock.low_filter'))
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
            ->label(__('admin.resources.stock.restock_action'))
            ->icon(Heroicon::OutlinedPlusCircle)
            ->color('success')
            ->schema([
                TextInput::make('quantity')
                    ->label(__('admin.resources.stock.units_to_add'))
                    ->numeric()
                    ->integer()
                    ->minValue(1)
                    ->required(),
                TextInput::make('reference_id')
                    ->label(__('admin.resources.stock.reference_id'))
                    ->default('ADMIN-RESTOCK')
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
                    ->title(__('admin.resources.stock.restocked_title', ['sku' => $status->sku]))
                    ->body(__('admin.resources.stock.restocked_body', ['qty' => $status->availableQuantity]))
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
