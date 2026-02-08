<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ProductResource\Pages;
use App\Filament\Resources\ProductResource\RelationManagers;
use App\Models\Product;
use Filament\Forms;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\BooleanColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class ProductResource extends Resource
{
    protected static ?string $model = Product::class;

    protected static ?string $navigationIcon = 'heroicon-o-shopping-bag';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                //
                Section::make('Product Information')
                    ->schema([
                        TextInput::make('name')
                            ->required(),
                        Select::make('brand_id')
                            ->required()
                            ->relationship('brands', 'name'),
                        Select::make('category_id')
                            ->required()
                            ->relationship('categories', 'name'),
                    ])
                    ->columns(2),
                Section::make('Product Description')
                    ->schema([
                        FileUpload::make('thumbnail')
                            ->directory('thumbnails')
                            ->maxFiles(1024)
                            ->required(),
                        Repeater::make('photos')
                            ->relationship('photos')
                            ->schema([
                                FileUpload::make('photo')
                                    ->directory('photos')
                                    ->maxFiles(1024)
                                    ->required()
                            ])
                            ->addActionLabel('Add New Photos'),
                        Textarea::make('about')
                            ->required()

                    ]),
                Section::make('Product Size')
                    ->schema([
                        Repeater::make('product_sizes')
                            ->relationship('sizes')
                            ->schema([
                                TextInput::make('size')
                                    ->required()
                            ])
                    ]),
                Section::make('Product Stock')
                    ->schema([
                        TextInput::make('price')
                            ->numeric()
                            ->required(),
                        TextInput::make('stock')
                            ->prefix('pcs')
                            ->numeric()
                            ->required(),
                        Toggle::make('is_popular')
                    ])
                    ->columns(3)
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                //
                TextColumn::make('name'),
                TextColumn::make('price'),
                TextColumn::make('stock'),
                BooleanColumn::make('is_popular'),
                TextColumn::make('photo_count')
                    ->label('Photo Count')
                    ->getStateUsing(fn($record) => $record->photos()->count()),

                ImageColumn::make('thumbnail'),
            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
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
            'index' => Pages\ListProducts::route('/'),
            'create' => Pages\CreateProduct::route('/create'),
            'edit' => Pages\EditProduct::route('/{record}/edit'),
        ];
    }
}
