<?php

namespace App\Filament\Resources;

use App\Filament\Resources\UserResource\Pages;
use App\Filament\Resources\UserResource\RelationManagers;
use App\Models\User;
use App\Support\FilamentAuth;
use Filament\Forms;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

use Filament\Forms\Components\TextInput;
use Illuminate\Support\Facades\Hash;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $navigationIcon = 'heroicon-o-user';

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
                Section::make("User Forms")
                    ->schema([
                        TextInput::make('name')
                            ->required(fn(string $operation) => $operation === 'create'),

                        TextInput::make('email')
                            ->email()
                            ->required(fn(string $operation) => $operation === 'create'),
                        TextInput::make('password')
                            ->password()
                            ->dehydrated(fn($state) => filled($state))
                            ->beforeStateDehydrated(fn($state) => filled($state) ? Hash::make($state) : "null")
                            ->required(fn(string $operation) => $operation === 'create'),
                        Select::make('roles')
                            ->relationship('roles', 'name')

                    ])
                    ->columns(2)
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                //
                TextColumn::make('email'),
                TextColumn::make('name'),
                TextColumn::make('roles')
                    ->getStateUsing(fn(User $record) => $record->getRoleNames()->join(', '))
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
            'index' => Pages\ListUsers::route('/'),
            'create' => Pages\CreateUser::route('/create'),
            'edit' => Pages\EditUser::route('/{record}/edit'),
        ];
    }
}
