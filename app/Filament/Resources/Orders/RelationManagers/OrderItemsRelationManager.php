<?php

declare(strict_types=1);

namespace App\Filament\Resources\Orders\RelationManagers;

use DukkanStack\Modules\Order\Models\OrderItem;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class OrderItemsRelationManager extends RelationManager
{
    protected static string $relationship = 'items';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('admin.resources.order.items_title');
    }

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('sku')
                    ->label(__('admin.resources.product.sku'))
                    ->copyable(),
                TextColumn::make('product_name')
                    ->label(__('admin.resources.product.singular')),
                TextColumn::make('variant_name')
                    ->label(__('admin.resources.product.variant_name')),
                TextColumn::make('quantity')
                    ->label(__('admin.resources.stock.quantity'))
                    ->numeric(),
                TextColumn::make('unit_price_amount')
                    ->label(__('admin.resources.order.unit_snapshot'))
                    ->formatStateUsing(static fn (int $state, OrderItem $record): string => $record->unitPrice()->formatLocalized()),
                TextColumn::make('total_price_amount')
                    ->label(__('admin.resources.order.line_total'))
                    ->formatStateUsing(static fn (int $state, OrderItem $record): string => $record->totalPrice()->formatLocalized()),
            ]);
    }
}
