<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ProductTransactionResource\Pages;
use App\Filament\Resources\ProductTransactionResource\RelationManagers;
use App\Models\Product;
use App\Models\ProductSize;
use App\Models\ProductTransaction;
use App\Models\PromoCode;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Models\Export;
use Filament\Notifications\Notification;
use Filament\Tables\Actions\Action;
use Filament\Forms;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\Wizard;
use Filament\Forms\Components\Wizard\Step;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Actions\EditAction;
use Filament\Tables\Columns\BooleanColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

use pxlrbt\FilamentExcel\Actions\Tables\ExportBulkAction;
use pxlrbt\FilamentExcel\Exports\ExcelExport;
use pxlrbt\FilamentExcel\Columns\Column;


class ProductTransactionResource extends Resource
{
    protected static ?string $model = ProductTransaction::class;

    protected static ?string $navigationIcon = 'heroicon-o-shopping-cart';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                //

                Wizard::make([
                    Step::make('Order')
                        ->schema([
                            Select::make('product_id')
                                ->relationship('products', 'name')
                                ->reactive()
                                ->preload()
                                ->afterStateUpdated(function (Get $get, Set $set, ?ProductTransaction $record, $state) {
                                    $products = Product::find($state);

                                    if ($products) {
                                        $set('quantity', 1);
                                        $set('sub_total_amount', $products->price);
                                        $set('grand_total_amount', $products->price);
                                    }
                                }),
                            TextInput::make('quantity')

                                ->live()
                                ->helperText(function (Get $get) {
                                    $products = Product::find($get('product_id'));

                                    if (!$products) {
                                        return 'Select Product First';
                                    }

                                    $currentQty = $record?->quantity ?? 0;
                                    $available = $products->stock + $currentQty;

                                    return "Available Stock {$available}";
                                })
                                ->rule(function (Get $get, ?ProductTransaction $record) {
                                    return function (string $attribute, $val, $fail) use ($get, $record) {
                                        $products = Product::find($get('product_id'));
                                        $currentQty = $record?->quantity ?? 0;
                                        $available = $products->stock + $currentQty;

                                        if ($val > $available) {
                                            $fail('Current Stock is {$available}');
                                        }
                                    };
                                })
                                ->afterStateUpdated(function (Get $get, Set $set, ?ProductTransaction $record, $state) {
                                    $products = Product::find($get('product_id'));

                                    if ($products) {
                                        $currentQty = $record?->quantity ?? 0;
                                        $available = $products->stock + $currentQty;
                                        $qty = min((int) $get('quantity'), $available);
                                        $set('quantity', $qty);

                                        $price = (int) preg_replace('/[^0-9]/', '', $products->price);
                                        $subTotal = $price * $qty;

                                        $set('sub_total_amount', $subTotal);
                                        $set('grand_total_amount', $subTotal);

                                    }
                                }),
                            TextInput::make('sub_total_amount')
                                ->live()
                                ->readOnly()
                                ->required(),
                            TextInput::make('grand_total_amount')
                                ->live()
                                ->readOnly()
                                ->required(),
                            Select::make('product_size')
                                ->options(function (Get $get) {
                                    $productId = $get('product_id');

                                    if ($productId) {
                                        return ProductSize::where('product_id', $productId)->pluck('size', 'size');
                                    }
                                })

                        ])
                        ->columns(2),
                    Step::make('Delivery')
                        ->schema([
                            TextInput::make('name')
                                ->required(),
                            TextInput::make('email')
                                ->required(),
                            TextInput::make('phone')
                                ->numeric()
                                ->required(),
                            TextInput::make('city')
                                ->required(),
                            TextInput::make('post_code')
                                ->required(),
                            TextInput::make('address')
                                ->required(),
                        ]),
                    Step::make('Payments')
                        ->schema([
                            TextInput::make('booking_trx_id')
                                ->live()
                                ->label('Booking Transaction ID')
                                ->disabled()
                                ->dehydrated(true)
                                ->unique(ignoreRecord: true)
                                ->afterStateHydrated(function ($state, $set) {
                                    if (blank($state)) {
                                        $set('booking_trx_id', 'TRX-' . strtoupper(Str::random(8)));

                                    }
                                })
                                ->default(fn() => 'TRX-' . strtoupper(Str::random(8))),
                            Select::make('promo_code_id')
                                ->relationship('promoCode', 'code')
                                ->searchable()
                                ->preload()
                                ->nullable()
                                ->reactive()
                                ->afterStateUpdated(function ($state, Get $get, Set $set) {
                                    $subTotal = (int) $get('sub_total_amount');

                                    if (!$state) {
                                        $set('grand_total_amount', $subTotal);
                                        return;
                                    }

                                    $promo = PromoCode::find($state);

                                    if ($promo) {
                                        $discount = (int) $promo->discount_amount;
                                        $grandTotal = max(0, $subTotal - $discount);
                                        $set('grand_total_amount', $grandTotal);
                                    }



                                }),
                            FileUpload::make('proof')
                                ->required()
                                ->directory('proof')
                                ->maxSize(1024),
                            Toggle::make('is_paid')
                                ->label('Payment Status')
                                ->default(false)
                                ->dehydrated(true)
                                ->disabled()
                                ->onColor('success')
                                ->offColor('danger')
                                ->inline(false),
                        ]),
                ])
                    ->columnSpanFull()
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                //

                TextColumn::make('email'),
                TextColumn::make('grand_total_amount')
                    ->getStateUsing(fn($record) => $record->promoCode && $record->grand_total_amount == 0 ? 'FREE' : 'Rp ' . number_format($record->grand_total_amount, 0, ',', '.')),
                TextColumn::make('promoCode.discount_amount')
                    ->prefix(fn($record) => $record->promoCode?->discount_amount ? 'Rp.' : '')
                    ->label('Promo')
                    ->getStateUsing(fn($record) => $record->promoCode?->discount_amount ?? 'No Promo'),
                TextColumn::make('is_paid')
                    ->label('Payments')
                    ->badge()
                    ->color(fn(bool $state) => $state ? 'success' : 'warning')
                    ->formatStateUsing(fn(bool $state) => $state ? 'PAID' : 'Pending')

            ])
            ->filters([
                //
            ])
            ->headerActions(
                [
                    Action::make('generateReport')
                        ->label('Generate Report Table')
                        ->icon('heroicon-o-document-arrow-down')
                        ->color('success')
                        ->action(function (Tables\Contracts\HasTable $livewire) {
                            $records = $livewire->getFilteredTableQuery()->get();

                            if ($records->isEmpty()) {
                                Notification::make()
                                    ->title('No Data Found')
                                    ->warning()
                                    ->send();

                                return;
                            }

                            $fileName = 'product-transaction-report-' . now()->format('Y-m-d_H-i') . '.pdf';

                            $pdf = Pdf::loadView('pdf.product-transactions', [
                                'transaction' => $records,
                                'from' => now(),
                            ]);

                            return response()->streamDownload(
                                fn() => print ($pdf->output()),
                                $fileName
                            );
                        })
                ]



            )
            ->actions([
                EditAction::make(),
                Action::make('approve')
                    ->label('Approve')
                    ->color('success')
                    ->visible(fn(ProductTransaction $record) => !$record->is_paid)
                    ->requiresConfirmation()
                    ->action(function (ProductTransaction $record) {
                        DB::transaction(function () use ($record) {
                            $product = Product::lockForUpdate()->findOrFail($record->product_id);

                            if ($product->stock < $record->quantity) {
                                throw new \Exception('Stok tidak mencukupi');
                            }

                            $product->decrement('stock', $record->quantity);

                            $record->update([
                                'is_paid' => true,
                            ]);
                        });
                    }),
                Action::make('Generate PDF')
                    ->label('Generate Reports')
                    ->color('gray')
                    ->action(function (ProductTransaction $record) {
                        $pdf = Pdf::loadView('pdf.product-transaction', [
                            'trx' => $record,
                        ]);

                        return response()->streamDownload(
                            fn() => print ($pdf->output()),
                            $record->booking_trx_id . '.pdf',
                        );
                    })
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    ExportBulkAction::make()->exports([
                        ExcelExport::make()
                            ->fromTable()
                            ->withColumns([
                                Column::make('booking_trx_id')->heading('TRX ID'),
                                Column::make('name')->heading('Customer'),
                                Column::make('email'),
                                Column::make('quantity'),
                                Column::make('grand_total_amount')->heading('Total'),
                                Column::make('is_paid')->heading('Paid'),
                                Column::make('created_at')->heading('Created At'),
                            ])
                    ]),
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListProductTransactions::route('/'),
            'create' => Pages\CreateProductTransaction::route('/create'),
            'edit' => Pages\EditProductTransaction::route('/{record}/edit'),
        ];
    }
}
