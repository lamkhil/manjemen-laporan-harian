<?php

namespace App\Filament\Resources\GratifikasiSurveys\Pages;

use App\Filament\Resources\GratifikasiSurveys\GratifikasiSurveyResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListGratifikasiSurveys extends ListRecords
{
    protected static string $resource = GratifikasiSurveyResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
