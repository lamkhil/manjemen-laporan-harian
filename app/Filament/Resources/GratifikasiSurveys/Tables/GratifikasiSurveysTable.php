<?php

namespace App\Filament\Resources\GratifikasiSurveys\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class GratifikasiSurveysTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('survey_date', 'desc')
            ->columns([
                TextColumn::make('survey_date')
                    ->label('Tanggal')
                    ->date()
                    ->sortable(),
                TextColumn::make('user.name')
                    ->label('Pegawai')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('bidang.name')
                    ->label('Bidang')
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('subBidang.name')
                    ->label('Sub Bidang')
                    ->placeholder('—')
                    ->toggleable(),
                IconColumn::make('ada_gratifikasi')
                    ->label('Ada Gratifikasi')
                    ->boolean(),
                TextColumn::make('frekuensi')
                    ->label('Frekuensi')
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('bentuk')
                    ->label('Jenis')
                    ->placeholder('—'),
                TextColumn::make('pemberi')
                    ->label('Pemberi')
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('nilai_perkiraan')
                    ->label('Perkiraan Nilai')
                    ->placeholder('—')
                    ->toggleable(),
                IconColumn::make('sudah_dilaporkan')
                    ->label('Dilaporkan')
                    ->boolean()
                    ->placeholder('—'),
            ])
            ->filters([
                TernaryFilter::make('ada_gratifikasi')
                    ->label('Ada Gratifikasi'),
                TernaryFilter::make('sudah_dilaporkan')
                    ->label('Sudah Dilaporkan'),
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
