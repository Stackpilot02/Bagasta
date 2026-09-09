<?php

namespace App\Filament\Resources;

use App\Domain\Performance\Models\PerformanceIndicator;
use App\Domain\Performance\Models\StrategicTarget;
use App\Filament\Resources\PerformanceIndicatorResource\Pages;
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

class PerformanceIndicatorResource extends Resource
{
    protected static ?string $model = PerformanceIndicator::class;

    protected static ?string $modelLabel = 'Indikator Kinerja Utama (IKU)';

    protected static ?string $pluralModelLabel = 'Indikator Kinerja Utama (IKU)';

    protected static string|\UnitEnum|null $navigationGroup = 'Kinerja';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('strategic_target_id')->label('Sasaran Strategis')->relationship('strategicTarget', 'code')->getOptionLabelFromRecordUsing(fn ($record) => $record->code.' - '.$record->name)->searchable()->preload()->required()->live()->afterStateUpdated(fn ($state, $set) => $set('year', $state ? StrategicTarget::find($state)?->year : null)),
            TextInput::make('year')->label('Tahun')->numeric()->required(),
            TextInput::make('code')->label('Kode IKU')->required(),
            Textarea::make('name')->label('Nama Indikator Kinerja')->required(),
            TextInput::make('sort_order')->label('Urutan')->numeric()->default(0),
            Toggle::make('is_active')->label('Aktif')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('strategicTarget.code')->label('Sasaran'),
                TextColumn::make('code')->label('Kode IKU')->searchable(),
                TextColumn::make('name')->label('Nama IKU')->searchable()->limit(60),
                IconColumn::make('is_active')->label('Aktif')->boolean(),
            ])
            ->recordActions([EditAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPerformanceIndicators::route('/'),
            'create' => Pages\CreatePerformanceIndicator::route('/create'),
            'edit' => Pages\EditPerformanceIndicator::route('/{record}/edit'),
        ];
    }
}
