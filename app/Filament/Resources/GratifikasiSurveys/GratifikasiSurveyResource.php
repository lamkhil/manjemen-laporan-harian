<?php

namespace App\Filament\Resources\GratifikasiSurveys;

use App\Filament\Resources\GratifikasiSurveys\Pages\CreateGratifikasiSurvey;
use App\Filament\Resources\GratifikasiSurveys\Pages\EditGratifikasiSurvey;
use App\Filament\Resources\GratifikasiSurveys\Pages\ListGratifikasiSurveys;
use App\Filament\Resources\GratifikasiSurveys\Schemas\GratifikasiSurveyForm;
use App\Filament\Resources\GratifikasiSurveys\Tables\GratifikasiSurveysTable;
use App\Models\GratifikasiSurvey;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class GratifikasiSurveyResource extends Resource
{
    protected static ?string $model = GratifikasiSurvey::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static string|UnitEnum|null $navigationGroup = 'Laporan';

    protected static ?int $navigationSort = 5;

    protected static ?string $recordTitleAttribute = 'pemberi';

    protected static ?string $modelLabel = 'Survey Gratifikasi';

    protected static ?string $pluralModelLabel = 'Survey Gratifikasi';

    public static function form(Schema $schema): Schema
    {
        return GratifikasiSurveyForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return GratifikasiSurveysTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListGratifikasiSurveys::route('/'),
            'create' => CreateGratifikasiSurvey::route('/create'),
            'edit' => EditGratifikasiSurvey::route('/{record}/edit'),
        ];
    }
}
