<?php

namespace App\Filament\Resources;

use App\Domain\Finance\Models\BudgetYear;
use App\Filament\Resources\BudgetYearResource\Pages;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class BudgetYearResource extends Resource
{
    protected static ?string $model = BudgetYear::class;

    protected static ?string $modelLabel = 'Tahun Anggaran';

    protected static ?string $pluralModelLabel = 'Tahun Anggaran';

    protected static string|\UnitEnum|null $navigationGroup = 'Keuangan';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('year')->label('Tahun')->numeric()->required(),
            TextInput::make('initial_ceiling')->label('Pagu Awal')->numeric()->prefix('Rp')->required(),
            Textarea::make('notes')->label('Catatan'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('year')->label('Tahun')->sortable(),
                TextColumn::make('initial_ceiling')->label('Pagu Awal')->money('IDR'),
                TextColumn::make('notes')->label('Catatan')->limit(60),
            ])
            ->recordActions([EditAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListBudgetYears::route('/'),
            'create' => Pages\CreateBudgetYear::route('/create'),
            'edit' => Pages\EditBudgetYear::route('/{record}/edit'),
        ];
    }
}
