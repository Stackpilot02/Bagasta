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

    protected static ?string $modelLabel = 'Pegawai';

    protected static ?string $pluralModelLabel = 'Pegawai';

    protected static string|\UnitEnum|null $navigationGroup = 'Kepegawaian';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('nip')->label('NIP')->required()->maxLength(30),
            TextInput::make('old_nip')->label('NIP Lama')->maxLength(30),
            TextInput::make('name')->label('Nama Lengkap')->required()->maxLength(200),
            Select::make('team_id')->label('Tim / Unit')->relationship('team', 'name')->searchable()->preload(),
            Select::make('position_id')->label('Jabatan')->relationship('position', 'name')->searchable()->preload(),
            Select::make('rank_id')->label('Pangkat')->relationship('rank', 'name')->searchable()->preload(),
            Select::make('grade_id')->label('Golongan')->relationship('grade', 'name')->searchable()->preload(),
            TextInput::make('email')->label('Email')->email()->maxLength(255),
            TextInput::make('phone')->label('Nomor Telepon / HP')->tel()->maxLength(50),
            Select::make('employment_status')->label('Status Kepegawaian')->options(['PNS' => 'PNS', 'CPNS' => 'CPNS', 'PPNPN' => 'PPNPN'])->required(),
            DatePicker::make('birth_date')->label('Tanggal Lahir'),
            DatePicker::make('cpns_start_date')->label('TMT CPNS'),
            DatePicker::make('pns_start_date')->label('TMT PNS'),
            DatePicker::make('rank_start_date')->label('TMT Golongan/Pangkat'),
            DatePicker::make('retirement_date')->label('Perkiraan Pensiun'),
            Toggle::make('is_active')->label('Aktif')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nip')->label('NIP')->searchable(),
                TextColumn::make('name')->label('Nama Pegawai')->searchable(),
                TextColumn::make('team.name')->label('Tim / Unit'),
                TextColumn::make('position.name')->label('Jabatan'),
                TextColumn::make('employment_status')->label('Status'),
                IconColumn::make('is_active')->label('Aktif')->boolean(),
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
