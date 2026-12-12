<?php

namespace App\Filament\Resources\PerformanceOutputResource\Pages;

use App\Filament\Resources\PerformanceOutputResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPerformanceOutputs extends ListRecords
{
    protected static string $resource = PerformanceOutputResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
