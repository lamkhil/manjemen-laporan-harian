<?php

namespace App\Filament\Resources\Lokets\RelationManagers;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ReportItemsRelationManager extends RelationManager
{
    protected static string $relationship = 'reportItems';

    protected static ?string $title = 'Item Laporan';

    public function form(Schema $schema): Schema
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

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('applicant_name')
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('report.title')
                    ->label('Laporan')
                    ->searchable()
                    ->limit(30),
                TextColumn::make('report.report_date')
                    ->label('Tanggal')
                    ->date()
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('applicant_name')
                    ->label('Pemohon')
                    ->searchable(),
                TextColumn::make('nib')
                    ->label('NIB')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('gender')
                    ->label('JK')
                    ->formatStateUsing(fn (?string $state): ?string => match ($state) {
                        'L' => 'Laki-laki',
                        'P' => 'Perempuan',
                        default => $state,
                    })
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('company')
                    ->label('Perusahaan')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('jenisLayanan.name')
                    ->label('Jenis Layanan')
                    ->searchable(),
                TextColumn::make('category.name')
                    ->label('Kategori')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('subBidang.name')
                    ->label('Sub Bidang')
                    ->toggleable(),
                TextColumn::make('purpose')
                    ->label('Keperluan')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('jumlah')
                    ->label('Jumlah')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('berkas_masuk')
                    ->label('Berkas Masuk')
                    ->numeric()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('perlu_perbaikan')
                    ->label('Perlu Perbaikan')
                    ->numeric()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('proses')
                    ->label('Proses')
                    ->numeric()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('selesai')
                    ->label('Selesai')
                    ->numeric()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('time')
                    ->label('Waktu')
                    ->time('H:i')
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('category_id')
                    ->label('Kategori')
                    ->relationship('category', 'name')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('jenis_layanan_id')
                    ->label('Jenis Layanan')
                    ->relationship('jenisLayanan', 'name')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('sub_bidang_id')
                    ->label('Sub Bidang')
                    ->relationship('subBidang', 'name')
                    ->searchable()
                    ->preload(),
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
