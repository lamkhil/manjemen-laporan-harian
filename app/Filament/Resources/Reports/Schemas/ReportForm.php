<?php

namespace App\Filament\Resources\Reports\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ReportForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Laporan')
                    ->columns(2)
                    ->schema([
                        Select::make('user_id')
                            ->label('Pelapor')
                            ->relationship('user', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        Select::make('bidang_id')
                            ->label('Bidang')
                            ->relationship('bidang', 'name')
                            ->searchable()
                            ->preload(),
                        Select::make('category_id')
                            ->label('Kategori')
                            ->relationship('category', 'name')
                            ->searchable()
                            ->preload(),
                        TextInput::make('title')
                            ->label('Judul')
                            ->default('LAPORAN HARIAN DPMPTSP')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('subtitle')
                            ->label('Sub Judul')
                            ->maxLength(255),
                        DatePicker::make('report_date')
                            ->label('Tanggal Laporan')
                            ->required(),
                        TimePicker::make('time_start')
                            ->label('Jam Mulai'),
                        TimePicker::make('time_end')
                            ->label('Jam Selesai'),
                        Select::make('status')
                            ->label('Status')
                            ->options(['draft' => 'Draft', 'final' => 'Final'])
                            ->default('draft')
                            ->required(),
                        TextInput::make('violations_count')
                            ->label('Jumlah Pelanggaran')
                            ->numeric()
                            ->default(0),
                    ]),
                Section::make('Catatan')
                    ->schema([
                        Textarea::make('notes')
                            ->label('Catatan')
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
