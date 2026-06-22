<?php

namespace App\Filament\Resources\Bidangs\RelationManagers;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class UsersRelationManager extends RelationManager
{
    protected static string $relationship = 'users';

    protected static ?string $title = 'Pengguna';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Nama')
                    ->required()
                    ->maxLength(255),
                TextInput::make('nip')
                    ->label('NIP')
                    ->maxLength(255),
                TextInput::make('email')
                    ->label('Email')
                    ->email(),
                TextInput::make('password')
                    ->label('Kata Sandi')
                    ->password()
                    ->revealable()
                    ->required(fn (string $operation): bool => $operation === 'create')
                    ->dehydrated(fn ($state): bool => filled($state))
                    ->helperText('Kosongkan bila tidak ingin mengubah.'),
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
                Select::make('default_sub_bidang_id')
                    ->label('Sub Bidang Default')
                    ->relationship('defaultSubBidang', 'name')
                    ->searchable()
                    ->preload(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                TextColumn::make('name')
                    ->label('Nama')
                    ->searchable(),
                TextColumn::make('nip')
                    ->label('NIP')
                    ->searchable(),
                TextColumn::make('role')
                    ->label('Peran')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'admin' => 'Admin',
                        'koordinator_bidang' => 'Koordinator Bidang',
                        'koordinator_subbidang' => 'Koordinator Sub Bidang',
                        default => 'Pengguna',
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'admin' => 'danger',
                        'koordinator_bidang' => 'warning',
                        'koordinator_subbidang' => 'info',
                        default => 'gray',
                    }),
                TextColumn::make('defaultSubBidang.name')
                    ->label('Sub Bidang')
                    ->placeholder('—'),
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
