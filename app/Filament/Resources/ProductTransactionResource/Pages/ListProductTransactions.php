<?php

namespace App\Filament\Resources\ProductTransactionResource\Pages;

use App\Filament\Resources\ProductTransactionResource;
use App\Models\Product;
use Filament\Resources\Pages\ListRecords;
use Filament\Tables\Actions\DeleteAction;
use Filament\Actions;

class ListProductTransactions extends ListRecords
{
    protected static string $resource = ProductTransactionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }

    protected function getTableActions(): array
    {
        return [
            DeleteAction::make()
                ->after(function ($record) {
                    $product = Product::lockForUpdate()->find($record->product_id);

                    if ($product) {
                        $product->increment('stock', $record->quantity);
                    }
                }),
        ];
    }

}
