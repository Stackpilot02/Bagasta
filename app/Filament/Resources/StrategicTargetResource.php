<?php

namespace App\Filament\Resources;

use App\Domain\Performance\Models\StrategicTarget;
use App\Filament\Resources\StrategicTargetResource\Pages;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class StrategicTargetResource extends Resource
{
    protected static ?string $model = StrategicTarget::class;

    protected static ?string $modelLabel = 'Sasaran Strategis';

    protected static ?string $pluralModelLabel = 'Sasaran Strategis';

    protected static string|\UnitEnum|null $navigationGroup = 'Kinerja';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('year')->label('Tahun')->numeric()->required(),
            TextInput::make('code')->label('Kode Sasaran')->required(),
            Textarea::make('name')->label('Nama Sasaran Strategis')->required(),
            TextInput::make('sort_order')->label('Urutan Tampil')->numeric()->default(0),
            Toggle::make('is_active')->label('Aktif')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('year')->label('Tahun')->sortable(),
                TextColumn::make('code')->label('Kode')->searchable(),
                TextColumn::make('name')->label('Nama Sasaran')->searchable()->limit(60),
                IconColumn::make('is_active')->label('Aktif')->boolean(),
            ])
            ->recordActions([EditAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListStrategicTargets::route('/'),
            'create' => Pages\CreateStrategicTarget::route('/create'),
            'edit' => Pages\EditStrategicTarget::route('/{record}/edit'),
        ];
    }
}
