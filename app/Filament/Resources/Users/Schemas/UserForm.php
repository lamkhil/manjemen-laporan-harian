<?php

namespace App\Filament\Resources\Users\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Identitas')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label('Nama')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('nip')
                            ->label('NIP')
                            ->maxLength(255),
                        TextInput::make('email')
                            ->label('Email')
                            ->email()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true),
                        Select::make('role')
                            ->label('Peran')
                            ->options([
                                'admin' => 'Admin',
                                'koordinator_bidang' => 'Koordinator Bidang',
                                'koordinator_subbidang' => 'Koordinator Sub Bidang',
                                'user' => 'Pengguna',
                            ])
                            ->default('user')
                            ->required(),
                        TextInput::make('password')
                            ->label('Kata Sandi')
                            ->password()
                            ->revealable()
                            ->required(fn (string $operation): bool => $operation === 'create')
                            ->dehydrated(fn (?string $state): bool => filled($state))
                            ->helperText('Kosongkan bila tidak ingin mengubah kata sandi.')
                            ->maxLength(255),
                    ]),
                Section::make('Penempatan')
                    ->columns(2)
                    ->schema([
                        Select::make('bidang_id')
                            ->label('Bidang')
                            ->relationship('bidang', 'name')
                            ->searchable()
                            ->preload(),
                        Select::make('default_sub_bidang_id')
                            ->label('Sub Bidang Default')
                            ->relationship('defaultSubBidang', 'name')
                            ->searchable()
                            ->preload(),
                        Select::make('default_loket_id')
                            ->label('Loket Default')
                            ->relationship('defaultLoket', 'name')
                            ->searchable()
                            ->preload(),
                    ]),
            ]);
    }
}
