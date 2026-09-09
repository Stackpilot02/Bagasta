<?php

namespace App\Filament\Resources\StrategicTargetResource\Pages;

use App\Filament\Resources\StrategicTargetResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListStrategicTargets extends ListRecords
{
    protected static string $resource = StrategicTargetResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
