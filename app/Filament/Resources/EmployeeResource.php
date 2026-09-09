<?php

namespace App\Filament\Resources;

use App\Domain\Employee\Models\Employee;
use App\Filament\Resources\EmployeeResource\Pages;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class EmployeeResource extends Resource
{
    protected static ?string $model = Employee::class;

    protected static string|\UnitEnum|null $navigationGroup = 'Kepegawaian';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('nip')->required()->maxLength(30),
            TextInput::make('old_nip')->maxLength(30),
            TextInput::make('name')->required()->maxLength(200),
            Select::make('team_id')->relationship('team', 'name')->searchable()->preload(),
            Select::make('position_id')->relationship('position', 'name')->searchable()->preload(),
            Select::make('rank_id')->relationship('rank', 'name')->searchable()->preload(),
            Select::make('grade_id')->relationship('grade', 'name')->searchable()->preload(),
            TextInput::make('email')->email()->maxLength(255),
            TextInput::make('phone')->tel()->maxLength(50),
            Select::make('employment_status')->options(['PNS' => 'PNS', 'CPNS' => 'CPNS', 'PPNPN' => 'PPNPN'])->required(),
            DatePicker::make('birth_date'),
            DatePicker::make('cpns_start_date'),
            DatePicker::make('pns_start_date'),
            DatePicker::make('rank_start_date'),
            DatePicker::make('retirement_date'),
            Toggle::make('is_active')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nip')->searchable(),
                TextColumn::make('name')->searchable(),
                TextColumn::make('team.name'),
                TextColumn::make('position.name'),
                TextColumn::make('employment_status'),
                IconColumn::make('is_active')->boolean(),
            ])
            ->recordActions([EditAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListEmployees::route('/'),
            'create' => Pages\CreateEmployee::route('/create'),
            'edit' => Pages\EditEmployee::route('/{record}/edit'),
        ];
    }
}
