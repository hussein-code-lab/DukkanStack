<?php

declare(strict_types=1);

namespace App\Filament\Resources\StockItems\Pages;

use App\Filament\Resources\StockItems\StockItemResource;
use DukkanStack\Modules\Inventory\Contracts\InventoryContract;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListStockItems extends ListRecords
{
    protected static string $resource = StockItemResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('restockSku')
                ->label(__('admin.resources.stock.restock_sku_action'))
                ->icon(Heroicon::OutlinedPlusCircle)
                ->color('primary')
                ->schema([
                    TextInput::make('sku')
                        ->label(__('admin.resources.stock.sku'))
                        ->required()
                        ->maxLength(100),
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
                ->action(static function (array $data): void {
                    $sku = isset($data['sku']) && is_string($data['sku']) ? trim($data['sku']) : '';
                    $quantity = isset($data['quantity']) && is_numeric($data['quantity']) ? (int) $data['quantity'] : 0;
                    $referenceId = isset($data['reference_id']) && is_string($data['reference_id'])
                        ? trim($data['reference_id'])
                        : 'ADMIN-RESTOCK';
                    $notes = isset($data['notes']) && is_string($data['notes']) && trim($data['notes']) !== ''
                        ? trim($data['notes'])
                        : null;

                    $status = app(InventoryContract::class)->restockStock(
                        sku: $sku,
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
        ];
    }
}
