<?php

namespace App\Filament\Resources\BudgetYearResource\Pages;

use App\Filament\Resources\BudgetYearResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditBudgetYear extends EditRecord
{
    protected static string $resource = BudgetYearResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
