<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CategoryResource\Pages;
use App\Filament\Resources\CategoryResource\RelationManagers;
use App\Models\Category;
use App\Support\FilamentAuth;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Filament\Tables\Actions\RestoreAction;




// Schema [name, slug, icon]
// FORM
use Filament\Forms\Components\Section; // Card Wrapper
use Filament\Forms\Components\TextInput; // Input Fields
use Filament\Forms\Components\FileUpload; // File Upload

// UI
use Filament\Tables\Columns\TextColumn; //  Sow Text Table
use Filament\Tables\Columns\ImageColumn; // Show Image Table

// Actions
use Filament\Tables\Actions\DeleteAction;
use Filament\Tables\Actions\EditAction;

// Bulk Actions
use Filament\Tables\Actions\BulkActionGroup;
use Filament\Tables\Actions\DeleteBulkAction;
use Filament\Tables\Actions\RestoreBulkAction;
class CategoryResource extends Resource
{

    public static function canViewAny(): bool
    {
        return FilamentAuth::isAdmin();
    }

    public static function shouldRegisterNavigation(): bool
    {
        return FilamentAuth::isAdmin();
    }

    protected static ?string $model = Category::class;

    protected static ?string $navigationIcon = 'heroicon-o-tag';



    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                //
                Section::make('CategoryForm')
                    ->schema([
                        TextInput::make('name')
                            ->placeholder('Enter Category Name') // Enter The Name
                            ->maxLength(50) // Length of Characters
                            ->required(), // Must
                        FileUpload::make('icon')
                            ->placeholder("Upload Icon Categories")
                            ->maxSize(1024) // Maximum Size 1mb / 1024kb
                            ->directory('categories')
                            ->required()
                    ])
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                //
                TextColumn::make('name')
                    ->searchable(), // Can Be Search By Name
                ImageColumn::make('icon')
            ])
            ->filters([
                //
                TrashedFilter::make()
            ])
            ->actions([
                EditAction::make(), // Edit Action
                RestoreAction::make(),
                DeleteAction::make(), // Delete Action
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
            'index' => Pages\ListCategories::route('/'),
            'create' => Pages\CreateCategory::route('/create'),
            'edit' => Pages\EditCategory::route('/{record}/edit'),
        ];
    }
}
