<?php

namespace App\Filament\Resources\ReportItems\Pages;

use App\Filament\Resources\ReportItems\ReportItemResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditReportItem extends EditRecord
{
    protected static string $resource = ReportItemResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
