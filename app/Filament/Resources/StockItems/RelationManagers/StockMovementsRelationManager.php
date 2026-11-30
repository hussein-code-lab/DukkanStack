<?php

declare(strict_types=1);

namespace App\Filament\Resources\StockItems\RelationManagers;

use DukkanStack\Modules\Inventory\Enums\StockMovementType;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class StockMovementsRelationManager extends RelationManager
{
    protected static string $relationship = 'movements';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('admin.resources.stock.movements_title');
    }

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('type')
                    ->label(__('admin.resources.stock.movement_type'))
                    ->badge()
                    ->formatStateUsing(static fn (StockMovementType $state): string => __('admin.enums.movement_type.'.$state->value))
                    ->color(static fn (StockMovementType $state): string => match ($state) {
                        StockMovementType::Restock => 'success',
                        StockMovementType::Reserve => 'warning',
                        StockMovementType::Release => 'info',
                        StockMovementType::Deduct => 'danger',
                    }),
                TextColumn::make('quantity')
                    ->label(__('admin.resources.stock.quantity'))
                    ->numeric()
                    ->sortable(),
                TextColumn::make('reference_type')
                    ->label(__('admin.resources.stock.ref_type'))
                    ->placeholder('-'),
                TextColumn::make('reference_id')
                    ->label(__('admin.resources.stock.reference_id'))
                    ->searchable()
                    ->copyable()
                    ->placeholder('-'),
                TextColumn::make('notes')
                    ->label(__('admin.resources.stock.notes'))
                    ->placeholder('-'),
                TextColumn::make('created_at')
                    ->label(__('admin.resources.stock.recorded_at'))
                    ->dateTime()
                    ->sortable(),
            ]);
    }
}
