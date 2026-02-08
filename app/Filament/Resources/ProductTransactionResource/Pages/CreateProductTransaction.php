<?php

namespace App\Filament\Resources\ProductTransactionResource\Pages;

use App\Filament\Resources\ProductTransactionResource;
use App\Models\Product;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;

class CreateProductTransaction extends CreateRecord
{
    protected static string $resource = ProductTransactionResource::class;

    // Before Create
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // Findd Product based on product_id
        // $product = Product::findOrFail($data['product_id']);
        // // Set Stock Now and decrement by data quantity from transaction
        // $product->stock -= $data['quantity'];
        // // Save to DB After Create
        // $product->save();
        // return $data;

        $data['is_paid'] = false;

        return $data;
    }
}
