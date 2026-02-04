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
            // After delete action is executed in Filament table
            DeleteAction::make()
                ->after(function ($record) {

                // Find Product By Transaction-> then product

                    $product = Product::lockForUpdate()->find($record->product_id);


                    // If Founded
                    if ($product) {

                    // Add Stock by current quantity from Transaction
                        $product->increment('stock', $record->quantity);
                    }
                }),
        ];
    }

}
