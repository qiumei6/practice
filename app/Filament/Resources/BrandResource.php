<?php

namespace App\Filament\Resources;

use App\Filament\Resources\BrandResource\Pages;
use App\Filament\Resources\BrandResource\RelationManagers;
use App\Models\Brand;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Actions\RestoreAction;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

// Schema [name, slug, logo]

// UI Forms
use Filament\Forms\Components\Section;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\FileUpload;

// UI Table
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ImageColumn;

// Actions
use Filament\Tables\Actions\EditAction;
use Filament\Tables\Actions\DeleteAction;

// Actions Bulk
use Filament\Tables\Actions\BulkActionGroup;
use Filament\Tables\Actions\DeleteBulkAction;
use Filament\Tables\Actions\RestoreBulkAction;

// Filter
use Filament\Tables\Filters\TrashedFilter;




class BrandResource extends Resource
{

    public static function shouldRegisterNavigation(): bool
    {
        return auth()->user()->hasRole('super_admin');
    }

    public static function canEdit($record): bool
    {
        return auth()->user()?->hasRole(['', 'admin']);
    }

    public static function canDelete($record): bool
    {
        return auth()->user()?->hasRole(['', '']);
    }


    protected static ?string $model = Brand::class;

    protected static ?string $navigationIcon = 'heroicon-o-star';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                // Brands Forms
                Section::make('Brands Forms')
                    ->schema([
                        TextInput::make('name')
                            ->maxLength(100)
                            ->required(),
                        FileUpload::make('logo')
                            ->directory('brands')
                            ->maxSize(1024)
                            ->required()
                    ])
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                // UI
                TextColumn::make('name')
                    ->searchable() // Searchable by name
                ,
                ImageColumn::make('logo')
            ])
            ->filters([
                //Filter That Been Deleted
                TrashedFilter::make()
            ])
            ->actions([
                EditAction::make()
                    ->hidden(fn() => auth()->user()?->hasRole('super_admin')), // Edit Actions
                RestoreAction::make(), // Restore Data Actions
                DeleteAction::make()
                    ->hidden(fn() => auth()->user()?->hasRole(['super_admin'])) // Delete Actions
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(), // Delete Bulk or Based On Selected Data Action
                    RestoreBulkAction::make() // Restore Bulk or Based On Selected Data Action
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
            'index' => Pages\ListBrands::route('/'),
            'create' => Pages\CreateBrand::route('/create'),
            'edit' => Pages\EditBrand::route('/{record}/edit'),
        ];
    }
}
