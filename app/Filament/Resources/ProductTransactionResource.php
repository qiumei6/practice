<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ProductTransactionResource\Pages;
use App\Models\Product;
use App\Models\ProductSize;
use App\Models\ProductTransaction;
use App\Models\PromoCode;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Forms;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
// Reactive
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Actions\Action;
// UI Forms
use Filament\Tables\Actions\DeleteAction;
use Filament\Tables\Actions\EditAction;
use pxlrbt\FilamentExcel\Actions\Tables\ExportBulkAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
// UI Tables
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

// Stepper
use Filament\Forms\Components\Wizard;
use Filament\Forms\Components\Wizard\Step;
use pxlrbt\FilamentExcel\Exports\ExcelExport;
use pxlrbt\FilamentExcel\Columns\Column;
class ProductTransactionResource extends Resource
{
    protected static ?string $model = ProductTransaction::class;

    protected static ?string $navigationIcon = 'heroicon-o-shopping-cart';

    // Every Method Triggered
    // protected static function booted()
    // {
    //     static::created(function ($transaction) {
    //         $product = Product::lockForUpdate()->find($transaction->product_id);

    //         if ($product) {
    //             $product->decrement('stock', $transaction->quantity);
    //         }
    //     });

    //     static::deleted(function ($transaction) {
    //         $product = Product::lockForUpdate()->find($transaction->product_id);

    //         if ($product) {
    //             $product->increment('stock', $transaction->quantity);
    //         }
    //     });
    // }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Wizard::make([
                    Step::make('Products')
                        ->schema([
                            Select::make('product_id')
                                ->relationship('products', 'name')
                                ->searchable() // Can Search Products By Select
                                ->preload() // Fetch Data First Before User Active On Select
                                ->required()
                                ->reactive() // If This data change all of the fields related to product_id will change example product_1 has different name and when we change the state change to product_2 to
                                // After Data been selected, it will find the data base on selected products
                                ->afterStateUpdated(function ($state, $set) {
                                    $products = Product::find($state); // Find By Id that related to product_id and simmilarities it it is same or not between product_id and id from products

                                    // If is contain product
                                    if ($products) {
                                        $set('quantity', 1); // set var state quantity to 1 as default
                                        $set('sub_total_amount', $products->price); // set var state sub as default price from product
                                        $set('grand_total_amount', $products->price); // same as well
                                    }
                                }),

                            TextInput::make('quantity')
                                ->numeric() // Only Contain Number
                                ->minValue(1) // Min Value is one and cant be -1
                                ->reactive() // This data reactive as well based on product_id selected
                                ->required()
                                ->helperText(function (Get $get) {
                                    $products = Product::find($get('product_id')); // set cat based on product_id

                                    if (!$products) {
                                        return 'Select Product First';
                                    }

                                    $currentQty = $record?->quantity ?? 0;
                                    $available = $products->stock + $currentQty;

                                    // Return Value to Text input
                                    return "Available Stock: {$available}";
                                })
                                ->rule(function (Get $get, ?ProductTransaction $record) {
                                    return function (string $attribute, $value, $fail) use ($get, $record) {
                                        // GET Product_Id that related to stock
                                        $products = Product::find($get('product_id'));



                                        // CurrentQty is to check is the quantity 0 or not
                                        if (!$products) {
                                            return;
                                        }

                                        if ($value > $products->stock) {
                                            $fail("Stock available only {$products->stock}");
                                        }
                                    };
                                })
                                ->afterStateUpdated(function (Get $get, Set $set, ?ProductTransaction $record) {
                                    // Find stock based on product_id
                                    $product = Product::find($get('product_id'));

                                    if (!$product) {
                                        return;
                                    }

                                    // Check Current Quantity is it zero or not
                                    $currentQty = $record?->quantity ?? 0;
                                    // check the is_available that get stock + currentQty (this function to show for edit and post only)
                                    $available = $product->stock + $currentQty;
                                    // Example as first record i assume we have 15 stock and on created i make quantity 4
                                    // And on this logic if created the stock from product is decrement by 4
                                    // Continue to that, if we assume we want edit, the stock show on select button is 15-4 = 11
                                    // And then if we want back or increase the quantity to 15 we can cuz we already check the stock and currentQty is count as one onf stock
                                    $qty = min((int) $get('quantity'), $available);
                                    $set('quantity', $qty);

                                    $price = (int) preg_replace('/[^0-9]/', '', $product->price);
                                    $subtotal = $price * $qty;

                                    $set('sub_total_amount', $subtotal); // set Subtotal
                                    $set('grand_total_amount', $subtotal); // set GrandTotal
                                }),

                            Select::make('product_size')
                                ->label('Size')
                                ->options(function (Get $get) {
                                    $productId = $get('product_id'); // GET Product ID based on selected product

                                    if (!$productId) {
                                        return [];
                                    }

                                    return ProductSize::where('product_id', $productId)->pluck('size', 'size');
                                })
                                ->required()
                                ->reactive()
                                ->disabled(fn(Get $get) => !$get('product_id')), // Disable Cuz it defined already from product table
                            TextInput::make('sub_total_amount')
                                ->readOnly() // / Only Read Can't Edited
                                ->dehydrated() // Will Insert
                                ->prefix('Rp'),

                            TextInput::make('grand_total_amount')
                                ->readOnly() // Only Read cant edited
                                ->dehydrated() // Will Insert
                                ->prefix('Rp'),
                        ]),
                    Step::make('Delivery')
                        ->schema([
                            Section::make('Products Select')
                                ->columns(2)
                                ->schema([
                                    TextInput::make('name')
                                        ->maxLength(15)
                                        ->required(),
                                    TextInput::make('phone')
                                        ->maxLength(20)
                                        ->numeric()
                                        ->required(),
                                    TextInput::make('email')
                                        ->maxLength(255)
                                        ->email()
                                        ->required(),
                                    TextInput::make('city')
                                        ->maxLength(30)
                                        ->required(),
                                    TextInput::make('post_code')
                                        ->numeric()
                                        ->required(),
                                    TextInput::make('address')
                                        ->required(),
                                ]),
                        ]),

                    Step::make('Payment')
                        ->schema([
                            TextInput::make('booking_trx_id')
                                ->label('Booking Transaction ID')
                                ->disabled()
                                ->dehydrated(true) // The Data Still STored To Database
                                ->required()
                                ->unique(ignoreRecord: true)
                                // if Trx ID Loaded
                                ->afterStateHydrated(function ($state, $set) {
                                    // if still blank
                                    if (blank($state)) {
                                        // Set UUID
                                        $set('booking_trx_id', 'TRX-' . strtoupper(Str::random(8)));
                                    }
                                })
                                // By Default Set Generated UUID
                                ->default(fn() => 'TRX-' . strtoupper(Str::random(8))),

                            Select::make('promo_code_id')
                                ->relationship('promoCode', 'code')
                                ->searchable()
                                ->preload()
                                ->nullable()
                                ->reactive()
                                // If Promo exist
                                ->afterStateUpdated(function ($state, Get $get, Set $set) {

                                    $subTotal = (int) $get('sub_total_amount');

                                    if (!$state) {
                                        // if Promo Deleted
                                        $set('grand_total_amount', $subTotal);

                                        return;
                                    }

                                    //  Find promo by selected promo_code_id
                                    $promo = PromoCode::find($state);

                                    // if promo is available
                                    if ($promo) {
                                        // set the discount by code
                                        $discount = (int) $promo->discount_amount;
                                        // and change the state of grandTotal that borrow from subTotal and decrement it by discount
                                        $grandTotal = max(0, $subTotal - $discount);
                                        // Set Final Grand Total Amount
                                        $set('grand_total_amount', $grandTotal);
                                    }
                                }),

                            FileUpload::make('proof')
                                ->label('Payment Proof')
                                ->image()
                                ->directory('payment-proofs')
                                ->imagePreviewHeight('200') // Preview Height just for style
                                ->maxSize(2048) // Max File Size
                                ->required() // Required for submit
                                ->columnSpanFull(),

                            Toggle::make('is_paid')
                                ->label('Payment Status')
                                ->default(false)
                                ->dehydrated(true)
                                ->disabled()
                                ->onColor('success')
                                ->offColor('danger')
                                ->inline(false),
                        ])

                ])
                    ->columnSpanFull()
                ,


                // User Forms


                //
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                //
                TextColumn::make('booking_trx_id'),
                TextColumn::make('email'),

                TextColumn::make('grand_total_amount')
                    ->money('idr')
                    // if it contain promoCode && the value is 0 it will set free
                    // like example the promo code contain discount 150000,
                    // And the product total is 10000 so it equal to free, cuz it exceeded
                    ->getStateUsing(
                        fn($record) => $record->promoCode && $record->grand_total_amount == 0
                        ? 'FREE'
                        : 'Rp ' . number_format($record->grand_total_amount, 0, ',', '.')
                    ),
                TextColumn::make('promoCode.discount_amount')
                    ->prefix('Rp ')

                    ->label('Promo')
                    ->getStateUsing(fn($record) => $record->promoCode?->discount_amount ?? 'No Promo'),

                TextColumn::make('is_paid')
                    ->label('Payment')
                    ->badge()
                    ->color(fn(bool $state) => $state ? 'success' : 'warning')
                    ->formatStateUsing(fn(bool $state) => $state ? 'PAID' : 'PENDING'),
            ])
            ->filters([
                //
                Filter::make('Date')
                    ->form([
                        // From Which Date
                        DatePicker::make('c_from')
                            ->label('From'),
                        // Until Which Date
                        DatePicker::make('c_until')
                            ->label('Until'),

                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['c_from'], fn($q, $date) => $q->whereDate('created_at', '>=', $date))
                            ->when($data['c_until'], fn($q, $date) => $q->whereDate('created_at', '<=', $date));
                    }),
            ])

            ->actions([
                Action::make('download-pdf')
                    ->label('Generate Report')
                    ->action(function (ProductTransaction $record) {
                        $pdf = Pdf::loadView('pdf.product-transaction', [
                            'trx' => $record
                        ]);

                        return response()->streamDownload(
                            fn() => print ($pdf->output()),
                            $record->booking_trx_id . '.pdf'
                        );
                    }),
                EditAction::make()->visible(fn(ProductTransaction $record) => !$record->is_paid),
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

                Action::make('open_proof')
                    ->label('Download Proof')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->color('info')
                    ->url(fn(ProductTransaction $record) => asset('storage/' . $record->proof))
                    ->openUrlInNewTab()
                    ->visible(
                        fn(ProductTransaction $record) =>
                        is_string($record->proof) && $record->proof !== ''
                    ),
                // Confirm is it paid or not
                Action::make('approve')
                    ->label('Approve')
                    ->color('Success')
                    // Visible if is_paid is pending
                    ->visible(fn(ProductTransaction $record) => !$record->is_paid)
                    ->requiresConfirmation()

                    // Change the state of is_paid from false == pending and to true == paid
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
                            ]),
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
