<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PromoCodeResource\Pages;
use App\Filament\Resources\PromoCodeResource\RelationManagers;
use App\Models\PromoCode;
use App\Support\FilamentAuth;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;


// Schema [code, discount_amount]
// Forms UI
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Section;
// Table UI
use Filament\Tables\Columns\TextColumn;
// Actions
use Filament\Tables\Actions\DeleteAction;
use Filament\Tables\Actions\EditAction;
use Filament\Tables\Actions\RestoreAction;

// Bulk Actions
use Filament\Tables\Actions\BulkActionGroup;
use Filament\Tables\Actions\RestoreBulkAction;
use Filament\Tables\Actions\DeleteBulkAction;
// Filter


class PromoCodeResource extends Resource
{
    protected static ?string $model = PromoCode::class;

    protected static ?string $navigationIcon = 'heroicon-o-gift';

    public static function canViewAny(): bool
    {
        return FilamentAuth::isAdmin();
    }

    public static function shouldRegisterNavigation(): bool
    {
        return FilamentAuth::isAdmin();
    }
    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                //
                Section::make('Promo Code Form')
                    ->schema([
                        TextInput::make('code')
                            ->placeholder("Enter Unique Promo Code")
                            ->maxLength(20)
                            ->required(),
                        TextInput::make('discount_amount')
                            ->placeholder("Enter Unique Promo Code")
                            ->numeric()
                            ->required()
                    ])
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                //
                TextColumn::make('code'),
                TextColumn::make('discount_amount')
                    ->money('idr')
            ])
            ->filters([
                //
                TrashedFilter::make()
            ])
            ->actions([
                EditAction::make(),
                DeleteAction::make(),
                RestoreAction::make()
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    RestoreBulkAction::make(),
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
            'index' => Pages\ListPromoCodes::route('/'),
            'create' => Pages\CreatePromoCode::route('/create'),
            'edit' => Pages\EditPromoCode::route('/{record}/edit'),
        ];
    }
}
