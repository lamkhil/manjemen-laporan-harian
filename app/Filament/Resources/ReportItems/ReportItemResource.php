<?php

namespace App\Filament\Resources\ReportItems;

use App\Filament\Resources\ReportItems\Pages\CreateReportItem;
use App\Filament\Resources\ReportItems\Pages\EditReportItem;
use App\Filament\Resources\ReportItems\Pages\ListReportItems;
use App\Filament\Resources\ReportItems\RelationManagers\PhotosRelationManager;
use App\Filament\Resources\ReportItems\Schemas\ReportItemForm;
use App\Filament\Resources\ReportItems\Tables\ReportItemsTable;
use App\Models\ReportItem;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class ReportItemResource extends Resource
{
    protected static ?string $model = ReportItem::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedListBullet;

    protected static string|UnitEnum|null $navigationGroup = 'Laporan';

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'applicant_name';

    protected static ?string $modelLabel = 'Item Laporan';

    protected static ?string $pluralModelLabel = 'Item Laporan';

    public static function form(Schema $schema): Schema
    {
        return ReportItemForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ReportItemsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            PhotosRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListReportItems::route('/'),
            'create' => CreateReportItem::route('/create'),
            'edit' => EditReportItem::route('/{record}/edit'),
        ];
    }
}
