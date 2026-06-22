<?php

namespace App\Filament\Resources\Categories\RelationManagers;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ReportItemsRelationManager extends RelationManager
{
    protected static string $relationship = 'reportItems';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('jenis_layanan_id')
                    ->label('Jenis Layanan')
                    ->relationship('jenisLayanan', 'name')
                    ->searchable()
                    ->preload(),
                TextInput::make('applicant_name')
                    ->label('Pemohon')
                    ->maxLength(255),
                TextInput::make('jumlah')
                    ->label('Jumlah')
                    ->numeric()
                    ->default(1),
                Textarea::make('notes')
                    ->label('Catatan')
                    ->rows(3)
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('applicant_name')
            ->columns([
                TextColumn::make('applicant_name')
                    ->label('Pemohon')
                    ->searchable(),
                TextColumn::make('report.title')
                    ->label('Laporan')
                    ->searchable(),
                TextColumn::make('jenisLayanan.name')
                    ->label('Jenis Layanan')
                    ->searchable(),
                TextColumn::make('jumlah')
                    ->label('Jumlah')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('time')
                    ->label('Waktu')
                    ->time()
                    ->sortable(),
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
