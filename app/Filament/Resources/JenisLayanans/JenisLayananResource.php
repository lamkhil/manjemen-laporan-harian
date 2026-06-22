<?php

namespace App\Filament\Resources\JenisLayanans;

use App\Filament\Resources\JenisLayanans\Pages\CreateJenisLayanan;
use App\Filament\Resources\JenisLayanans\Pages\EditJenisLayanan;
use App\Filament\Resources\JenisLayanans\Pages\ListJenisLayanans;
use App\Filament\Resources\JenisLayanans\RelationManagers\ChildrenRelationManager;
use App\Filament\Resources\JenisLayanans\Schemas\JenisLayananForm;
use App\Filament\Resources\JenisLayanans\Tables\JenisLayanansTable;
use App\Models\JenisLayanan;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class JenisLayananResource extends Resource
{
    protected static ?string $model = JenisLayanan::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static string|\UnitEnum|null $navigationGroup = 'Master Data';

    protected static ?int $navigationSort = 5;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $modelLabel = 'Jenis Layanan';

    protected static ?string $pluralModelLabel = 'Jenis Layanan';

    public static function form(Schema $schema): Schema
    {
        return JenisLayananForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return JenisLayanansTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            ChildrenRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListJenisLayanans::route('/'),
            'create' => CreateJenisLayanan::route('/create'),
            'edit' => EditJenisLayanan::route('/{record}/edit'),
        ];
    }
}
