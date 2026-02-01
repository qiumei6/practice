<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ProductTransactionResource\Pages;
use App\Filament\Resources\ProductTransactionResource\RelationManagers;
use App\Models\Product;
use App\Models\ProductSize;
use App\Models\ProductTransaction;
use App\Models\PromoCode;
use Filament\Forms;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

use Filament\Forms\Set;

// Reactive
use Filament\Tables\Actions\Action;

use Filament\Tables\Actions\EditAction;
use Filament\Tables\Actions\DeleteAction;
// UI Forms
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;

// UI Tables
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\BooleanColumn;

class ProductTransactionResource extends Resource
{
    protected static ?string $model = ProductTransaction::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static function booted()
    {
        static::created(function ($transaction) {
            $product = Product::lockForUpdate()->find($transaction->product_id);

            if ($product) {
                $product->decrement('stock', $transaction->quantity);
            }
        });

        static::deleted(function ($transaction) {
            $product = Product::lockForUpdate()->find($transaction->product_id);

            if ($product) {
                $product->increment('stock', $transaction->quantity);
            }
        });
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make('Products Select')
                    ->columns(2)
                    ->schema([
                        Select::make('product_id')
                            ->relationship('products', 'name')
                            ->searchable() // Can Search Products By Select
                            ->preload() // Fetch Data First Before User Active On Select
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
                                $products = Product::find($get('product_id')); //set cat based on product_id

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
                                    $products = Product::find($get('product_id'));


                                    $currentQty = $record?->quantity ?? 0;
                                    $available = $products->stock + $currentQty;

                                    if ($value > $available) {
                                        $fail("Current Stock is {$available}");
                                    }
                                };
                            })
                            ->afterStateUpdated(function (Get $get, Set $set, ?ProductTransaction $record) {
                                $product = Product::find($get('product_id'));

                                if (!$product) {
                                    return;
                                }

                                $currentQty = $record?->quantity ?? 0;
                                $available = $product->stock + $currentQty;

                                $qty = min((int) $get('quantity'), $available);
                                $set('quantity', $qty);

                                $price = (int) preg_replace('/[^0-9]/', '', $product->price);
                                $subtotal = $price * $qty;

                                $set('sub_total_amount', $subtotal);
                                $set('grand_total_amount', $subtotal);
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
                            ->readOnly()
                            ->dehydrated()
                            ->prefix('Rp'),

                        TextInput::make('grand_total_amount')
                            ->readOnly()
                            ->dehydrated()
                            ->prefix('Rp'),
                    ]),


                // User Forms
                Section::make('User Identity')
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
                            ->required()
                    ]),
                Section::make('Payment & Transaction')
                    ->columns(2)
                    ->schema([

                        TextInput::make('booking_trx_id')
                            ->label('Booking Transaction ID')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->default(fn() => 'TRX-' . strtoupper(\Str::random(8))),

                        Select::make('promo_code_id')
                            ->relationship('promoCode', 'code')
                            ->searchable()
                            ->preload()
                            ->nullable()
                            ->reactive()
                            ->afterStateUpdated(function ($state, Get $get, Set $set) {

                                $subTotal = (int) $get('sub_total_amount');

                                if (!$state) {
                                    // if Promo Deleted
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
                            ->label('Payment Proof')
                            ->image()
                            ->directory('payment-proofs')
                            ->imagePreviewHeight('200')
                            ->maxSize(2048)
                            ->required()
                            ->columnSpanFull(),

                        Toggle::make('is_paid')
                            ->label('Payment Status')
                            ->default(false)
                            ->dehydrated(true)
                            ->disabled()
                            ->onColor('success')
                            ->offColor('danger')
                            ->inline(false),
                    ]),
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
                TextColumn::make('phone'),

                TextColumn::make('grand_total_amount')
                    ->money('idr')
                    ->getStateUsing(
                        fn($record) =>
                        $record->promoCode && $record->grand_total_amount == 0
                        ? 'FREE'
                        : 'Rp ' . number_format($record->grand_total_amount, 0, ',', '.')
                    )
                ,
                TextColumn::make('promoCode.discount_amount')
                    ->prefix('Rp ')

                    ->label('Promo')
                    ->getStateUsing(fn($record) => $record->promoCode?->discount_amount ?? 'No Promo')
                ,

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
                        DatePicker::make('c_from')
                        ->label('From')
                        ,
                        DatePicker::make('c_until')
                        ->label('Until')
                        ,


                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['c_from'], fn($q, $date) => $q->whereDate('created_at', '>=', $date))
                            ->when($data['c_until'], fn($q, $date) => $q->whereDate('created_at', '<=', $date));
                    })
            ])
            ->actions([
                EditAction::make()->visible(fn(ProductTransaction $record) => !$record->is_paid),
                DeleteAction::make()
                    ->visible(fn(ProductTransaction $record) => !$record->is_paid)
                    ->action(function (ProductTransaction $record) {
                        $product = Product::find($record->product_id);

                        if ($product) {
                            $product->increment('stock', $record->quantity);
                        }

                        $record->delete();
                    }),
                Action::make('approve')
                    ->label("Approve")
                    ->color('Success')
                    ->visible(fn(ProductTransaction $record) => !$record->is_paid)
                    ->requiresConfirmation()
                    ->action(function (ProductTransaction $record) {
                        $record->update([
                            'is_paid' => true,
                        ]);
                    }),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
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
