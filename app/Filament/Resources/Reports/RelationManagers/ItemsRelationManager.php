<?php

namespace App\Filament\Resources\Reports\RelationManagers;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ItemsRelationManager extends RelationManager
{
    protected static string $relationship = 'items';

    protected static ?string $title = 'Item Laporan';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                Select::make('category_id')
                    ->label('Kategori')
                    ->relationship('category', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                Select::make('jenis_layanan_id')
                    ->label('Jenis Layanan')
                    ->relationship('jenisLayanan', 'name')
                    ->searchable()
                    ->preload(),
                Select::make('sub_bidang_id')
                    ->label('Sub Bidang')
                    ->relationship('subBidang', 'name')
                    ->searchable()
                    ->preload(),
                Select::make('loket_id')
                    ->label('Loket')
                    ->relationship('loket', 'name')
                    ->searchable()
                    ->preload(),
                TextInput::make('applicant_name')
                    ->label('Nama Pemohon')
                    ->maxLength(255),
                TextInput::make('nib')
                    ->label('NIB')
                    ->maxLength(255),
                Select::make('gender')
                    ->label('Jenis Kelamin')
                    ->options(['L' => 'Laki-laki', 'P' => 'Perempuan']),
                TextInput::make('purpose')
                    ->label('Keperluan')
                    ->maxLength(255),
                TextInput::make('jumlah')
                    ->label('Jumlah')
                    ->numeric()
                    ->default(1),
                TextInput::make('berkas_masuk')
                    ->label('Berkas Masuk')
                    ->numeric(),
                TextInput::make('perlu_perbaikan')
                    ->label('Perlu Perbaikan')
                    ->numeric(),
                TextInput::make('proses')
                    ->label('Proses')
                    ->numeric(),
                TextInput::make('selesai')
                    ->label('Selesai')
                    ->numeric(),
                Textarea::make('complaint')
                    ->label('Pengaduan')
                    ->rows(2)
                    ->columnSpanFull(),
                Textarea::make('solution')
                    ->label('Solusi')
                    ->rows(2)
                    ->columnSpanFull(),
                Textarea::make('notes')
                    ->label('Catatan')
                    ->rows(2)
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
                TextColumn::make('jenisLayanan.name')
                    ->label('Jenis Layanan')
                    ->searchable(),
                TextColumn::make('jumlah')
                    ->label('Jumlah')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('berkas_masuk')
                    ->label('Berkas Masuk')
                    ->numeric(),
                TextColumn::make('selesai')
                    ->label('Selesai')
                    ->numeric(),
                TextColumn::make('time')
                    ->label('Waktu')
                    ->time('H:i'),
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
