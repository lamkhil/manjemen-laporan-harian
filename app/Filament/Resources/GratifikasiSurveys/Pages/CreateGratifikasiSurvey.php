<?php

namespace App\Filament\Resources\GratifikasiSurveys\Pages;

use App\Filament\Resources\GratifikasiSurveys\GratifikasiSurveyResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Carbon;

class CreateGratifikasiSurvey extends CreateRecord
{
    protected static string $resource = GratifikasiSurveyResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $date = Carbon::parse($data['survey_date'] ?? Carbon::now());
        $data['survey_date'] = $date->toDateString();
        $data['period_week'] = $date->copy()->startOfWeek(Carbon::MONDAY)->toDateString();

        return $data;
    }
}
