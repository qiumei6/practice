<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ProductResource\Pages;
use App\Filament\Resources\ProductResource\RelationManagers;
use App\Models\Product;
use App\Support\FilamentAuth;
use Filament\Forms;
use Filament\Forms\Components\Select;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;

use Filament\Tables\Actions\RestoreAction;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

// Schema

// UI Forms
use Filament\Forms\Components\Section;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;


// UI Tables
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\BooleanColumn;

// Actions
use Filament\Tables\Actions\DeleteAction;
use Filament\Tables\Actions\EditAction;

// Filter
use Filament\Tables\Filters\Filter;

// Actions Bulk
use Filament\Tables\Actions\BulkActionGroup;
use Filament\Tables\Actions\DeleteBulkAction;
use Filament\Tables\Actions\RestoreBulkAction;

class ProductResource extends Resource
{

    public static function canViewAny(): bool
    {
        return FilamentAuth::isAdmin();
    }

    public static function shouldRegisterNavigation(): bool
    {
        return FilamentAuth::isAdmin();
    }
    protected static ?string $model = Product::class;

    protected static ?string $navigationIcon = 'heroicon-o-shopping-bag';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                //
                // UI Informations

                Section::make('Basic Information')
                    ->columns(2) // Only Shows 2 Columns, like example the first components is input and the second one will be row aligned
                    ->schema(
                        [
                            TextInput::make('name')
                                ->required(),
                            Select::make('category_id') // Row Products Get category_id
                                ->relationship('categories', 'name') // From Tables Categories with row name
                                ->required(),
                            Select::make('brand_id') // Row Products Get brands_id
                                ->relationship('brands', 'name') // From Tables Brands with row name
                                ->required(),
                        ]
                    ),

                Section::make('Product Image')
                    ->schema([
                        FileUpload::make('thumbnail')
                            ->image()
                            ->maxSize(1024) // Max 1mb
                            ->directory('products') // Directory Products
                            ->required(),
                    ]),

                // UI Photos

                Section::make('Product Photos')
                    ->schema([
                        Repeater::make('photos')
                            // Can Input Many Photos and get Model Photos, model photos contain product_id that this Product can store many photos just like that
                            ->relationship('photos')
                            ->schema([
                                FileUpload::make('photo')
                                    ->image()
                                    ->maxSize(1024)
                                    ->directory('/products/photos')
                                    ->required()
                            ])
                            ->grid(3)
                            ->createItemButtonLabel('Add Photo') // Placeholder
                    ]),

                // UI Sizes
                Section::make('Product Sizes')
                    ->schema([
                        // Same as Well but for size
                        Repeater::make('sizes') // Relation Sizes
                            ->relationship('sizes')

                            ->schema([
                                TextInput::make('size')
                                    ->label('Size')
                                    ->required()
                                    ->maxLength(20)
                            ])
                            ->minItems(1)
                            ->columns(1)
                            ->addActionLabel(' Add Size')
                            ->collapsible()
                    ]),


                Section::make('Product Details')
                    ->schema([
                        Textarea::make('about')
                            ->rows(5)
                            ->required(),
                    ]),

                Section::make('Pricing & Stock')
                    ->columns(3)
                    ->schema([
                        TextInput::make('price')
                            ->placeholder('Enter Price') // Show the value or dummy label inside of Input
                            ->numeric() // Only Receive Numeric
                            ->prefix('Rp')
                            ->required(), // Must Filled

                        TextInput::make('stock') // Stock
                            ->placeholder("Enter Stock")
                            ->numeric() // Only Receive Numeric
                            ->required(), // Must Filled

                        Toggle::make('is_popular')

                            ->label('Popular Product'),
                    ]),
            ]);


    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                //
                TextColumn::make('name')
                    ->searchable(),
                TextColumn::make('price')
                    ->money('idr')
                ,
                // Pluck is a function to show only one columns from many data yea like example name it just show name
                TextColumn::make('category')
                    ->label('Category')
                    ->getStateUsing(function (Product $record) {
                        return $record->categories()
                            ->whereNull('categories.deleted_at')
                            ->pluck('name')
                            ->join(', ')
                            ?: '-';
                    }),
                // Get Sizes
                TextColumn::make('sizes')
                    ->label('Sizes')
                    // get Relationship sizes then get the size to show the data
                    ->getStateUsing(function (Product $record) {
                        return $record->sizes() ? $record->sizes->pluck('size')->join(', ') : "-";
                    }),
                // Get STock
                TextColumn::make('stock')
                    ->suffix('pcs'),

                ImageColumn::make('thumbnail'), // Thumbnail
                BooleanColumn::make('is_popular') // Is Popular
            ])
            ->filters([
                TrashedFilter::make(),
                Filter::make('price')
                    ->form(
                        [
                            TextInput::make('price_low'),
                            TextInput::make('price_high')
                        ]
                    )
                    ->query(function (Builder $query, array $data) {
                        return $query
                            ->when(
                                $data['price_low'],
                                fn($q, $price) => $q->where('price', '>=', $price) // More Than Price
                            )
                            ->when(
                                $data['price_high'],
                                fn($q, $price) => $q->where('price', '<=', $price) // Less Than Price
                            );
                    }),

                Filter::make('category')
                    ->label('Category')
                    ->form([
                        // Get categories model then get the row name based on category_id from Product
                        Select::make('category_id')
                            ->label('Category')
                            ->relationship('categories', 'name')
                            ->searchable()
                            ->preload(),
                    ])
                    ->query(function (Builder $query, array $data) {
                        return $query
                            ->when(
                                $data['category_id'] ?? null, // Get category_id that been selected
                                fn(Builder $q, $categoryId) =>

                                // Is it contain categories from selected and check by id too
                                $q->whereHas(
                                    'categories',
                                    fn(Builder $sub) =>
                                    $sub->where('id', $categoryId)
                                )
                            );
                    }),
            ])
            ->actions([
                EditAction::make(),
                RestoreAction::make(),
                DeleteAction::make(),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    RestoreBulkAction::make()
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
            'index' => Pages\ListProducts::route('/'),
            'create' => Pages\CreateProduct::route('/create'),
            'edit' => Pages\EditProduct::route('/{record}/edit'),
        ];
    }
}
