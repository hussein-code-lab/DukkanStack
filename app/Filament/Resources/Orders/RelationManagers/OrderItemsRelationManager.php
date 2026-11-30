<?php

declare(strict_types=1);

namespace App\Filament\Resources\Orders\RelationManagers;

use DukkanStack\Modules\Order\Models\OrderItem;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class OrderItemsRelationManager extends RelationManager
{
    protected static string $relationship = 'items';

    protected static ?string $title = 'Order Line Items (Checkout Price Snapshots)';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('sku')
                    ->label('SKU')
                    ->copyable(),
                TextColumn::make('product_name')
                    ->label('Product'),
                TextColumn::make('variant_name')
                    ->label('Variant'),
                TextColumn::make('quantity')
                    ->numeric(),
                TextColumn::make('unit_price_amount')
                    ->label('Unit Price Snapshot')
                    ->formatStateUsing(static fn (int $state, OrderItem $record): string => $record->unitPrice()->format()),
                TextColumn::make('total_price_amount')
                    ->label('Line Total')
                    ->formatStateUsing(static fn (int $state, OrderItem $record): string => $record->totalPrice()->format()),
            ]);
    }
}
