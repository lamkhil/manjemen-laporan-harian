<?php

namespace App\Filament\Resources\Lokets\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class LoketForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Nama Loket')
                    ->required()
                    ->maxLength(255),
                Textarea::make('description')
                    ->label('Deskripsi')
                    ->rows(3)
                    ->columnSpanFull(),
                Toggle::make('is_online')
                    ->label('Loket Online'),
                Toggle::make('is_active')
                    ->label('Aktif')
                    ->default(true),
                TextInput::make('sort_order')
                    ->label('Urutan')
                    ->numeric()
                    ->default(0),
                Select::make('subBidangs')
                    ->label('Sub Bidang Terkait')
                    ->relationship('subBidangs', 'name', fn ($query) => $query->select(['sub_bidangs.id', 'sub_bidangs.name']))
                    ->multiple()
                    ->searchable()
                    ->preload()
                    ->helperText('Loket dapat ditautkan ke beberapa sub bidang.'),
            ]);
    }
}
