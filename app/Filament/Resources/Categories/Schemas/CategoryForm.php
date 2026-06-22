<?php

namespace App\Filament\Resources\Categories\Schemas;

use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class CategoryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi')
                    ->columns(2)
                    ->components([
                        TextInput::make('name')
                            ->label('Nama Kategori')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('slug')
                            ->label('Slug')
                            ->helperText('Otomatis dari nama bila dikosongkan.')
                            ->maxLength(255),
                        ColorPicker::make('color')
                            ->label('Warna')
                            ->default('#3b82f6'),
                        TextInput::make('icon')
                            ->label('Ikon')
                            ->helperText('Nama ikon Heroicon, mis. heroicon-o-document.')
                            ->maxLength(255),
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
                                'global' => 'Global',
                                'bidang' => 'Bidang',
                                'sub_bidang' => 'Sub Bidang',
                            ])
                            ->default('global')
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
                    ]),
                Section::make('Sifat Kategori')
                    ->columns(3)
                    ->components([
                        Toggle::make('is_active')
                            ->label('Aktif')
                            ->default(true),
                        Toggle::make('is_violation')
                            ->label('Pelanggaran'),
                        Toggle::make('is_service')
                            ->label('Layanan'),
                        Toggle::make('is_perizinan')
                            ->label('Perizinan'),
                        Toggle::make('is_count_only')
                            ->label('Hanya Hitung'),
                    ]),
            ]);
    }
}
