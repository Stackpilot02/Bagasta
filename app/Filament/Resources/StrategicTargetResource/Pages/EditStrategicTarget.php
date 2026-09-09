<?php

namespace App\Filament\Resources\StrategicTargetResource\Pages;

use App\Filament\Resources\StrategicTargetResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditStrategicTarget extends EditRecord
{
    protected static string $resource = StrategicTargetResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
