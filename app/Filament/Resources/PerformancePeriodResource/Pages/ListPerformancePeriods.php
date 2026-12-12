<?php

namespace App\Filament\Resources\PerformancePeriodResource\Pages;

use App\Filament\Resources\PerformancePeriodResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPerformancePeriods extends ListRecords
{
    protected static string $resource = PerformancePeriodResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
