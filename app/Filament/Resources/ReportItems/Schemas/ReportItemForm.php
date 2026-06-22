<?php

namespace App\Filament\Resources\ReportItems\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ReportItemForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Relasi')
                    ->columns(2)
                    ->schema([
                        Select::make('report_id')
                            ->label('Laporan')
                            ->relationship('report', 'title')
                            ->searchable()
                            ->preload()
                            ->required(),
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
                    ]),
                Section::make('Data Pemohon')
                    ->columns(2)
                    ->schema([
                        TextInput::make('nib')
                            ->label('NIB')
                            ->maxLength(255),
                        TextInput::make('applicant_name')
                            ->label('Nama Pemohon')
                            ->maxLength(255),
                        Select::make('gender')
                            ->label('Jenis Kelamin')
                            ->options(['L' => 'Laki-laki', 'P' => 'Perempuan']),
                        TextInput::make('company')
                            ->label('Perusahaan')
                            ->maxLength(255),
                        Textarea::make('company_address')
                            ->label('Alamat Perusahaan')
                            ->rows(2)
                            ->columnSpanFull(),
                        TextInput::make('phone')
                            ->label('Telepon')
                            ->tel()
                            ->maxLength(255),
                        TextInput::make('email')
                            ->label('Email')
                            ->email()
                            ->maxLength(255),
                    ]),
                Section::make('Layanan & Jumlah')
                    ->columns(3)
                    ->schema([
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
                        TextInput::make('purpose')
                            ->label('Keperluan')
                            ->maxLength(255),
                        TimePicker::make('time')
                            ->label('Waktu'),
                        TextInput::make('location')
                            ->label('Lokasi')
                            ->maxLength(255),
                        TextInput::make('sort_order')
                            ->label('Urutan')
                            ->numeric()
                            ->default(0),
                    ]),
                Section::make('Catatan')
                    ->schema([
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
                    ]),
            ]);
    }
}
