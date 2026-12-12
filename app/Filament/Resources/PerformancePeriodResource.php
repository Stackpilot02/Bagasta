<?php

namespace App\Filament\Resources;

use App\Domain\Performance\Models\PerformancePeriod;
use App\Filament\Resources\PerformancePeriodResource\Pages;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Validation\Rules\Unique;

class PerformancePeriodResource extends Resource
{
    protected static ?string $model = PerformancePeriod::class;

    protected static ?string $modelLabel = 'Periode Kinerja';

    protected static ?string $pluralModelLabel = 'Periode Kinerja';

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
        return static::canViewAny() && ! $record->periodOutputs()->exists();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('year')
                ->label('Tahun')
                ->numeric()
                ->minValue(2000)
                ->maxValue(2100)
                ->default((int) date('Y'))
                ->required(),
            Select::make('quarter')
                ->label('Triwulan')
                ->options([
                    1 => 'Triwulan I',
                    2 => 'Triwulan II',
                    3 => 'Triwulan III',
                    4 => 'Triwulan IV',
                ])
                ->default((int) ceil((int) date('n') / 3))
                ->required(),
            Select::make('team_leader_id')
                ->label('Ketua Tim')
                ->relationship('teamLeader', 'name', fn ($query) => $query->where('is_active', true))
                ->searchable()
                ->preload()
                ->required()
                ->unique(
                    ignoreRecord: true,
                    modifyRuleUsing: fn (Unique $rule, Get $get) => $rule
                        ->where('year', $get('year'))
                        ->where('quarter', $get('quarter')),
                )
                ->helperText('Periode tidak boleh ganda untuk tahun, triwulan, dan Ketua Tim yang sama.'),
            Select::make('team_id')
                ->label('Tim / Unit Kerja')
                ->relationship('team', 'name')
                ->searchable()
                ->preload()
                ->nullable(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('year')->label('Tahun')->sortable(),
                TextColumn::make('quarter')
                    ->label('Triwulan')
                    ->formatStateUsing(fn (int $state) => 'Triwulan '.(['I', 'II', 'III', 'IV'][$state - 1] ?? $state))
                    ->sortable(),
                TextColumn::make('teamLeader.name')->label('Ketua Tim')->searchable(),
                TextColumn::make('team.name')->label('Tim'),
                TextColumn::make('period_outputs_count')
                    ->label('RO')
                    ->state(fn (PerformancePeriod $record) => $record->periodOutputs()->count()),
                TextColumn::make('updated_at')->label('Diperbarui')->dateTime('d-m-Y H:i')->sortable(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->visible(fn (PerformancePeriod $record) => $record->periodOutputs()->doesntExist()),
            ])
            ->defaultSort(fn ($query) => $query->orderByDesc('year')->orderByDesc('quarter'));
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPerformancePeriods::route('/'),
            'create' => Pages\CreatePerformancePeriod::route('/create'),
            'edit' => Pages\EditPerformancePeriod::route('/{record}/edit'),
        ];
    }
}
