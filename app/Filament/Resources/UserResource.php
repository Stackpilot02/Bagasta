<?php

namespace App\Filament\Resources;

use App\Domain\Employee\Models\Employee;
use App\Filament\Resources\UserResource\Pages;
use App\Models\User;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $modelLabel = 'Pengguna';

    protected static ?string $pluralModelLabel = 'Pengguna';

    protected static string|\UnitEnum|null $navigationGroup = 'Sistem';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nama Lengkap')->required()->maxLength(255),
            TextInput::make('username')->label('Nama Pengguna (Username)')->required()->unique(ignoreRecord: true),
            TextInput::make('email')->label('Email')->email()->unique(ignoreRecord: true),
            TextInput::make('password')->label('Kata Sandi')->password()->required(fn (string $operation): bool => $operation === 'create')->hidden(fn (string $operation): bool => $operation === 'edit'),
            Select::make('employee_id')
                ->label('Tautkan ke Pegawai')
                ->relationship('employee', 'name')
                ->searchable()
                ->preload()
                ->live()
                ->afterStateUpdated(function (?string $state, Get $get, Set $set): void {
                    if (blank($state) || filled($get('name'))) {
                        return;
                    }

                    $employeeName = Employee::query()->whereKey($state)->value('name');

                    if ($employeeName) {
                        $set('name', $employeeName);
                    }
                }),
            Toggle::make('is_active')->label('Status Aktif')->default(true),
            Select::make('roles')->label('Hak Akses / Peran')->relationship('roles', 'name')->multiple()->preload(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Nama Lengkap')->searchable(),
                TextColumn::make('username')->label('Username')->searchable(),
                TextColumn::make('email')->label('Email')->searchable(),
                TextColumn::make('employee.name')->label('Nama Pegawai')->searchable(),
                IconColumn::make('is_active')->label('Aktif')->boolean(),
                TextColumn::make('roles.name')->label('Peran / Role')->badge(),
            ])
            ->recordActions([EditAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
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
