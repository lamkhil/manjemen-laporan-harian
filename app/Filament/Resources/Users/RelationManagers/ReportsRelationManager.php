<?php

namespace App\Filament\Resources\Users\RelationManagers;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ReportsRelationManager extends RelationManager
{
    protected static string $relationship = 'reports';

    protected static ?string $title = 'Laporan';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('bidang_id')
                    ->label('Bidang')
                    ->relationship('bidang', 'name')
                    ->searchable()
                    ->preload(),
                TextInput::make('title')
                    ->label('Judul')
                    ->default('LAPORAN HARIAN DPMPTSP')
                    ->required()
                    ->maxLength(255),
                DatePicker::make('report_date')
                    ->label('Tanggal Laporan')
                    ->required(),
                Select::make('status')
                    ->label('Status')
                    ->options(['draft' => 'Draft', 'final' => 'Final'])
                    ->default('draft')
                    ->required(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('title')
            ->defaultSort('report_date', 'desc')
            ->columns([
                TextColumn::make('report_date')
                    ->label('Tanggal')
                    ->date()
                    ->sortable(),
                TextColumn::make('title')
                    ->label('Judul')
                    ->searchable()
                    ->limit(40),
                TextColumn::make('bidang.name')
                    ->label('Bidang')
                    ->searchable(),
                TextColumn::make('items_count')
                    ->label('Item')
                    ->counts('items')
                    ->badge(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (?string $state): string => $state === 'final' ? 'success' : 'gray'),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(['draft' => 'Draft', 'final' => 'Final']),
            ])
            ->headerActions([
                CreateAction::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
