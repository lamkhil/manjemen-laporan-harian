<?php

namespace App\Filament\Resources\Users\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')
                    ->label('Nama')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('nip')
                    ->label('NIP')
                    ->searchable(),
                TextColumn::make('email')
                    ->label('Email')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('role')
                    ->label('Peran')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'admin' => 'Admin',
                        'koordinator_bidang' => 'Koordinator Bidang',
                        'koordinator_subbidang' => 'Koordinator Sub Bidang',
                        'user' => 'Pengguna',
                        default => (string) $state,
                    })
                    ->color(fn (?string $state): string => match ($state) {
                        'admin' => 'danger',
                        'koordinator_bidang' => 'warning',
                        'koordinator_subbidang' => 'info',
                        default => 'gray',
                    }),
                TextColumn::make('bidang.name')
                    ->label('Bidang')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('defaultSubBidang.name')
                    ->label('Sub Bidang')
                    ->toggleable(),
                TextColumn::make('defaultLoket.name')
                    ->label('Loket')
                    ->toggleable(),
                TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('role')
                    ->label('Peran')
                    ->options([
                        'admin' => 'Admin',
                        'koordinator_bidang' => 'Koordinator Bidang',
                        'koordinator_subbidang' => 'Koordinator Sub Bidang',
                        'user' => 'Pengguna',
                    ]),
                SelectFilter::make('bidang_id')
                    ->label('Bidang')
                    ->relationship('bidang', 'name')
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
