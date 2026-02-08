<?php

namespace App\Filament\Resources\ProductTransactionResource\Pages;

use App\Filament\Resources\ProductTransactionResource;
use App\Models\Product;
use App\Models\ProductTransaction;
use Filament\Actions;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditProductTransaction extends EditRecord
{
    protected static string $resource = ProductTransactionResource::class;

protected function getHeaderActions(): array
{
    return [
        DeleteAction::make()
                    // Visible if paid is pending
                    ->visible(fn(ProductTransaction $record) => !$record->is_paid)
                    // On Delete find productTransaction by product_id and then increase the quantity
                    // from this transaction a
                    ->action(function (ProductTransaction $record) {
                        $product = Product::find($record->product_id);

                        if ($product) {
                            // Increase the stock product based on currentQuantity
                            $product->increment('stock', $record->quantity);
                        }

                        // Then Delete

                        $record->delete();
                    }),

    ];
}


    public function mount($record): void
    {
        parent::mount($record);

        if ($this->record->is_paid) {
            Notification::make()
                ->title('Transaction already paid')
                ->body('This transaction cannot be edited.')
                ->danger()
                ->send();

            abort(403);
        }
    }

    // protected function mutateFormDataBeforeSave(array $data): array
    // {
    //     $record = $this->record;

    //     $product = Product::lockForUpdate()->find($record->product_id);

    //     $oldQty = $record->quantity;
    //     $newQty = $data['quantity'];
    //     $diff = $newQty - $oldQty;

    //     if ($diff > 0 && $diff > $product->stock) {
    //         throw new \Exception('Stok tidak mencukupi');
    //     }

    //     $product->decrement('stock', $diff);

    //     return $data;
    // }

}
