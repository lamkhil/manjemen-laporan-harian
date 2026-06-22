<?php

namespace App\Filament\Resources\Bidangs\Schemas;

use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class BidangForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Nama Bidang')
                    ->required()
                    ->maxLength(255),
                TextInput::make('slug')
                    ->label('Slug')
                    ->helperText('Otomatis dari nama bila dikosongkan.')
                    ->maxLength(255),
                Textarea::make('description')
                    ->label('Deskripsi')
                    ->rows(3)
                    ->columnSpanFull(),
                Toggle::make('is_active')
                    ->label('Aktif')
                    ->default(true),
                TextInput::make('sort_order')
                    ->label('Urutan')
                    ->numeric()
                    ->default(0),
                KeyValue::make('display_orders')
                    ->label('Urutan Tampilan')
                    ->keyLabel('Konteks')
                    ->valueLabel('Urutan')
                    ->helperText('Pengaturan urutan tampilan per konteks (opsional).')
                    ->columnSpanFull(),
            ]);
    }
}
