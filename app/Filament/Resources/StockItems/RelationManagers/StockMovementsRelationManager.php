<?php

declare(strict_types=1);

namespace App\Filament\Resources\StockItems\RelationManagers;

use DukkanStack\Modules\Inventory\Enums\StockMovementType;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class StockMovementsRelationManager extends RelationManager
{
    protected static string $relationship = 'movements';

    protected static ?string $title = 'Stock Movement Audit Log';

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
                    ->badge()
                    ->formatStateUsing(static fn (StockMovementType $state): string => ucfirst($state->value))
                    ->color(static fn (StockMovementType $state): string => match ($state) {
                        StockMovementType::Restock => 'success',
                        StockMovementType::Reserve => 'warning',
                        StockMovementType::Release => 'info',
                        StockMovementType::Deduct => 'danger',
                    }),
                TextColumn::make('quantity')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('reference_type')
                    ->label('Ref Type')
                    ->placeholder('-'),
                TextColumn::make('reference_id')
                    ->label('Reference ID')
                    ->searchable()
                    ->copyable()
                    ->placeholder('-'),
                TextColumn::make('notes')
                    ->placeholder('-'),
                TextColumn::make('created_at')
                    ->label('Recorded At')
                    ->dateTime()
                    ->sortable(),
            ]);
    }
}
