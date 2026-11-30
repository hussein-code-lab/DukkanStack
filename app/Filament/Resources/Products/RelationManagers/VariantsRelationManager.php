<?php

declare(strict_types=1);

namespace App\Filament\Resources\Products\RelationManagers;

use DukkanStack\Modules\Catalog\Models\ProductVariant;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class VariantsRelationManager extends RelationManager
{
    protected static string $relationship = 'variants';

    protected static ?string $title = 'Product Variants';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('sku')
                    ->label('SKU')
                    ->required()
                    ->maxLength(100)
                    ->unique(ProductVariant::class, 'sku', ignoreRecord: true),
                TextInput::make('name')
                    ->required()
                    ->maxLength(255),
                TextInput::make('price_amount')
                    ->label('Price (Major Units, e.g. 249.50)')
                    ->numeric()
                    ->minValue(0)
                    ->step('0.01')
                    ->required()
                    ->formatStateUsing(static fn (?int $state): ?string => $state !== null
                        ? number_format($state / 100, 2, '.', '')
                        : null)
                    ->dehydrateStateUsing(static fn (int|float|string|null $state): int => is_numeric($state)
                        ? max(0, (int) round(((float) $state) * 100, 0, PHP_ROUND_HALF_UP))
                        : 0),
                TextInput::make('currency')
                    ->default('EGP')
                    ->required()
                    ->minLength(3)
                    ->maxLength(3),
                KeyValue::make('attributes')
                    ->label('Variant Attributes')
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('sku')
            ->columns([
                TextColumn::make('sku')
                    ->label('SKU')
                    ->searchable()
                    ->sortable()
                    ->copyable(),
                TextColumn::make('name')
                    ->searchable(),
                TextColumn::make('price_amount')
                    ->label('Price')
                    ->formatStateUsing(static fn (int $state, ProductVariant $record): string => $record->price()->format())
                    ->sortable(),
            ])
            ->headerActions([
                CreateAction::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
