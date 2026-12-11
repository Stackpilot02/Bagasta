<?php

namespace App\Filament\Resources;

use App\Domain\Performance\Models\PerformanceOutput;
use App\Filament\Resources\PerformanceOutputResource\Pages;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PerformanceOutputResource extends Resource
{
    protected static ?string $model = PerformanceOutput::class;

    protected static ?string $modelLabel = 'Rincian Output (RO)';

    protected static ?string $pluralModelLabel = 'Rincian Output (RO)';

    protected static string|\UnitEnum|null $navigationGroup = 'Kinerja';

    public static function canViewAny(): bool
    {
        return auth()->user()?->can('kinerja.manage_master') ?? false;
    }

    public static function canCreate(): bool
    {
        return static::canViewAny();
    }

    public static function canEdit($record): bool
    {
        return static::canViewAny();
    }

    public static function canDelete($record): bool
    {
        return static::canViewAny();
    }

    public static function canDeleteAny(): bool
    {
        return static::canViewAny();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('performance_indicator_id')
                ->label('Indikator Kinerja Utama (IKU)')
                ->relationship('indicator', 'code')
                ->getOptionLabelFromRecordUsing(fn ($record) => $record->code.' - '.$record->name)
                ->searchable()
                ->preload()
                ->required(),
            TextInput::make('code')->label('Kode RO')->required(),
            Textarea::make('name')->label('Nama Rincian Output')->required(),
            Textarea::make('description')->label('Keterangan')->nullable(),
            TextInput::make('sort_order')->label('Urutan')->numeric()->default(0),
            Toggle::make('is_active')->label('Aktif')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('indicator.code')->label('IKU')->searchable(),
                TextColumn::make('indicator.strategicTarget.code')->label('Sasaran'),
                TextColumn::make('code')->label('Kode RO')->searchable(),
                TextColumn::make('name')->label('Nama RO')->searchable()->limit(60),
                IconColumn::make('is_active')->label('Aktif')->boolean(),
            ])
            ->recordActions([EditAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPerformanceOutputs::route('/'),
            'create' => Pages\CreatePerformanceOutput::route('/create'),
            'edit' => Pages\EditPerformanceOutput::route('/{record}/edit'),
        ];
    }
}
