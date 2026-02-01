<?php

namespace App\Filament\Resources\ProductTransactionResource\Pages;

use App\Filament\Resources\ProductTransactionResource;
use App\Models\Product;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditProductTransaction extends EditRecord
{
    protected static string $resource = ProductTransactionResource::class;

protected function getHeaderActions(): array
{
    return [
        Actions\DeleteAction::make()
            ->action(function () {
                $transaction = $this->record;


                $product = Product::find($transaction->product_id);

                if ($product) {
                    $product->increment('stock', $transaction->quantity);
                }

                // IMPORTANT: manually delete
                $transaction->delete();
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

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $record = $this->record;

        $product = Product::lockForUpdate()->find($record->product_id);

        $oldQty = $record->quantity;
        $newQty = $data['quantity'];
        $diff = $newQty - $oldQty;

        if ($diff > 0 && $diff > $product->stock) {
            throw new \Exception('Stok tidak mencukupi');
        }

        $product->decrement('stock', $diff);

        return $data;
    }

}
