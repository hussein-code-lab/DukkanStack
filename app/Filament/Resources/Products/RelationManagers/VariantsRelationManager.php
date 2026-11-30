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
use Illuminate\Database\Eloquent\Model;

class VariantsRelationManager extends RelationManager
{
    protected static string $relationship = 'variants';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('admin.resources.product.variants_title');
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('sku')
                    ->label(__('admin.resources.product.sku'))
                    ->required()
                    ->maxLength(100)
                    ->unique(ProductVariant::class, 'sku', ignoreRecord: true),
                TextInput::make('name')
                    ->label(__('admin.resources.product.variant_name'))
                    ->required()
                    ->maxLength(255),
                TextInput::make('price_amount')
                    ->label(__('admin.resources.product.price_major'))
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
                    ->label(__('admin.resources.product.currency'))
                    ->default('EGP')
                    ->required()
                    ->minLength(3)
                    ->maxLength(3),
                KeyValue::make('attributes')
                    ->label(__('admin.resources.product.attributes'))
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('sku')
            ->columns([
                TextColumn::make('sku')
                    ->label(__('admin.resources.product.sku'))
                    ->searchable()
                    ->sortable()
                    ->copyable(),
                TextColumn::make('name')
                    ->label(__('admin.resources.product.variant_name'))
                    ->searchable(),
                TextColumn::make('price_amount')
                    ->label(__('admin.resources.product.price'))
                    ->formatStateUsing(static fn (int $state, ProductVariant $record): string => $record->price()->formatLocalized())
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
