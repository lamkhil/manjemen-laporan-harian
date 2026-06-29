<?php

namespace App\Filament\Resources\GratifikasiSurveys\Pages;

use App\Filament\Resources\GratifikasiSurveys\GratifikasiSurveyResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Carbon;

class EditGratifikasiSurvey extends EditRecord
{
    protected static string $resource = GratifikasiSurveyResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (! empty($data['survey_date'])) {
            $date = Carbon::parse($data['survey_date']);
            $data['survey_date'] = $date->toDateString();
            $data['period_week'] = $date->copy()->startOfWeek(Carbon::MONDAY)->toDateString();
        }

        return $data;
    }
}
