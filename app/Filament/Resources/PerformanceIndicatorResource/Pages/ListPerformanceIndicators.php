<?php

namespace App\Filament\Resources\PerformanceIndicatorResource\Pages;

use App\Filament\Resources\PerformanceIndicatorResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPerformanceIndicators extends ListRecords
{
    protected static string $resource = PerformanceIndicatorResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
