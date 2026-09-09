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

    protected static string|\UnitEnum|null $navigationGroup = 'Keuangan';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('year')->numeric()->required(),
            TextInput::make('initial_ceiling')->numeric()->prefix('Rp')->required(),
            Textarea::make('notes'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('year')->sortable(),
                TextColumn::make('initial_ceiling')->money('IDR'),
                TextColumn::make('notes')->limit(60),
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
