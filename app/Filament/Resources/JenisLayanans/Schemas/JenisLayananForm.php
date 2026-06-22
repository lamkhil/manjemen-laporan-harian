<?php

namespace App\Filament\Resources\JenisLayanans\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class JenisLayananForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi')
                    ->columns(2)
                    ->components([
                        TextInput::make('name')
                            ->label('Nama Jenis Layanan')
                            ->required()
                            ->maxLength(255),
                        Select::make('parent_id')
                            ->label('Induk')
                            ->relationship('parent', 'name')
                            ->searchable()
                            ->preload(),
                        Select::make('category_id')
                            ->label('Kategori')
                            ->relationship('category', 'name')
                            ->searchable()
                            ->preload(),
                        Textarea::make('description')
                            ->label('Deskripsi')
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),
                Section::make('Cakupan & Pengaturan')
                    ->columns(2)
                    ->components([
                        Select::make('scope_level')
                            ->label('Tingkat Cakupan')
                            ->options([
                                'inherit' => 'Mengikuti Kategori',
                                'bidang' => 'Bidang',
                                'sub_bidang' => 'Sub Bidang',
                            ])
                            ->default('inherit')
                            ->required()
                            ->live(),
                        TextInput::make('sort_order')
                            ->label('Urutan')
                            ->numeric()
                            ->default(0),
                        Select::make('bidang_id')
                            ->label('Bidang')
                            ->relationship('bidang', 'name')
                            ->searchable()
                            ->preload(),
                        Select::make('sub_bidang_id')
                            ->label('Sub Bidang')
                            ->relationship('subBidang', 'name')
                            ->searchable()
                            ->preload(),
                        Select::make('bidangs')
                            ->label('Cakupan Bidang')
                            ->relationship('bidangs', 'name', fn ($query) => $query->select(['bidangs.id', 'bidangs.name']))
                            ->multiple()
                            ->searchable()
                            ->preload(),
                        Select::make('subBidangs')
                            ->label('Cakupan Sub Bidang')
                            ->relationship('subBidangs', 'name', fn ($query) => $query->select(['sub_bidangs.id', 'sub_bidangs.name']))
                            ->multiple()
                            ->searchable()
                            ->preload(),
                        Toggle::make('is_active')
                            ->label('Aktif')
                            ->default(true),
                    ]),
            ]);
    }
}
