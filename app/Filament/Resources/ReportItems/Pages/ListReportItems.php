<?php

namespace App\Filament\Resources\ReportItems\Pages;

use App\Filament\Resources\ReportItems\ReportItemResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListReportItems extends ListRecords
{
    protected static string $resource = ReportItemResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
