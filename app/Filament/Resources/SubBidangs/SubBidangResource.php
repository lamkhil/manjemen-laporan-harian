<?php

namespace App\Filament\Resources\SubBidangs;

use App\Filament\Resources\SubBidangs\Pages\CreateSubBidang;
use App\Filament\Resources\SubBidangs\Pages\EditSubBidang;
use App\Filament\Resources\SubBidangs\Pages\ListSubBidangs;
use App\Filament\Resources\SubBidangs\RelationManagers\LoketsRelationManager;
use App\Filament\Resources\SubBidangs\Schemas\SubBidangForm;
use App\Filament\Resources\SubBidangs\Tables\SubBidangsTable;
use App\Models\SubBidang;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class SubBidangResource extends Resource
{
    protected static ?string $model = SubBidang::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    protected static string|UnitEnum|null $navigationGroup = 'Master Data';

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $modelLabel = 'Sub Bidang';

    protected static ?string $pluralModelLabel = 'Sub Bidang';

    public static function form(Schema $schema): Schema
    {
        return SubBidangForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SubBidangsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            LoketsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSubBidangs::route('/'),
            'create' => CreateSubBidang::route('/create'),
            'edit' => EditSubBidang::route('/{record}/edit'),
        ];
    }
}
