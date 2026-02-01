<?php

namespace App\Filament\Resources\ProductTransactionResource\Pages;

use App\Filament\Resources\ProductTransactionResource;
use App\Models\Product;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;

class CreateProductTransaction extends CreateRecord
{
    protected static string $resource = ProductTransactionResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $product = Product::findOrFail($data['product_id']);
        $product->stock -= $data['quantity'];
        $product->save();
        return $data;
    }
}
