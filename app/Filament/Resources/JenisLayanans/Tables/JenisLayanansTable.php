<?php

namespace App\Filament\Resources\JenisLayanans\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class JenisLayanansTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->columns([
                TextColumn::make('name')
                    ->label('Nama Jenis Layanan')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('parent.name')
                    ->label('Induk')
                    ->searchable()
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('category.name')
                    ->label('Kategori')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('bidang.name')
                    ->label('Bidang')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('scope_level')
                    ->label('Cakupan')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'inherit' => 'Mengikuti Kategori',
                        'bidang' => 'Bidang',
                        'sub_bidang' => 'Sub Bidang',
                        default => (string) $state,
                    }),
                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean(),
                TextColumn::make('sort_order')
                    ->label('Urutan')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->label('Diperbarui')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TernaryFilter::make('is_active')
                    ->label('Status Aktif'),
                SelectFilter::make('scope_level')
                    ->label('Cakupan')
                    ->options([
                        'inherit' => 'Mengikuti Kategori',
                        'bidang' => 'Bidang',
                        'sub_bidang' => 'Sub Bidang',
                    ]),
                SelectFilter::make('bidang_id')
                    ->label('Bidang')
                    ->relationship('bidang', 'name')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('category_id')
                    ->label('Kategori')
                    ->relationship('category', 'name')
                    ->searchable()
                    ->preload(),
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
