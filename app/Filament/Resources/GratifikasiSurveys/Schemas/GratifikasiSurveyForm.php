<?php

namespace App\Filament\Resources\GratifikasiSurveys\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class GratifikasiSurveyForm
{
    /** @return array<string,string> */
    private static function opts(array $values): array
    {
        return array_combine($values, $values);
    }

    public static function configure(Schema $schema): Schema
    {
        $ada = fn (Get $get) => (bool) $get('ada_gratifikasi');
        $lapor = fn (Get $get) => (bool) $get('ada_gratifikasi') && (bool) $get('sudah_dilaporkan');
        $belumLapor = fn (Get $get) => (bool) $get('ada_gratifikasi') && ! $get('sudah_dilaporkan');

        return $schema
            ->components([
                Select::make('user_id')->label('Pegawai')->relationship('user', 'name')->searchable()->preload()->required(),
                Select::make('bidang_id')->label('Bidang')->relationship('bidang', 'name')->searchable()->preload(),
                Select::make('sub_bidang_id')->label('Sub Bidang')->relationship('subBidang', 'name')->searchable()->preload(),
                DatePicker::make('survey_date')->label('Tanggal Pengisian')->required(),

                Toggle::make('ada_gratifikasi')->label('Q1 — Menerima gratifikasi')->live()->columnSpanFull(),

                Select::make('frekuensi')->label('Q2 — Frekuensi')->options(self::opts([
                    '1 kali', '2–3 kali', 'Lebih dari 3 kali',
                ]))->visible($ada),

                Select::make('bentuk')->label('Q3 — Jenis pemberian')->live()->options(self::opts([
                    'Uang tunai', 'Transfer uang', 'Barang', 'Parcel/Hampers', 'Makanan atau minuman',
                    'Voucher/Kupon', 'Tiket perjalanan', 'Akomodasi/Penginapan', 'Hiburan',
                    'Diskon/Fasilitas khusus', 'Cendera mata/Souvenir', 'Lainnya',
                ]))->visible($ada),
                TextInput::make('bentuk_lain')->label('Jenis lainnya')->visible(fn (Get $get) => $get('bentuk') === 'Lainnya'),

                Select::make('pemberi')->label('Q4 — Pemberi')->live()->options(self::opts([
                    'Masyarakat', 'Pelaku usaha/Perusahaan', 'Vendor/Rekanan', 'Konsultan',
                    'Instansi Pemerintah', 'Rekan kerja', 'Atasan', 'Bawahan', 'Lainnya',
                ]))->visible($ada),
                TextInput::make('pemberi_lain')->label('Pemberi lainnya')->visible(fn (Get $get) => $get('pemberi') === 'Lainnya'),
                TextInput::make('pemberi_nama')->label('Nama/instansi pemberi (opsional)')->visible($ada),

                Select::make('tujuan')->label('Q5 — Tujuan pemberian')->live()->options(self::opts([
                    'Ucapan terima kasih', 'Hadiah hari raya', 'Hadiah ulang tahun', 'Bentuk penghargaan',
                    'Mempermudah pelayanan', 'Mempercepat proses pelayanan', 'Menjalin hubungan baik',
                    'Tidak mengetahui', 'Lainnya',
                ]))->visible($ada),
                TextInput::make('tujuan_lain')->label('Tujuan lainnya')->visible(fn (Get $get) => $get('tujuan') === 'Lainnya'),

                Select::make('nilai_perkiraan')->label('Q6 — Perkiraan nilai')->options(self::opts([
                    'Kurang dari Rp500.000', 'Rp500.000 – Rp1.000.000', 'Rp1.000.001 – Rp5.000.000',
                    'Lebih dari Rp5.000.000', 'Tidak mengetahui',
                ]))->visible($ada),

                Toggle::make('sudah_dilaporkan')->label('Q7 — Sudah dilaporkan')->live()->visible($ada)->columnSpanFull(),

                Select::make('dilaporkan_kepada')->label('Q8 — Dilaporkan kepada')->live()->options(self::opts([
                    'Unit Pengendalian Gratifikasi (UPG)', 'Atasan langsung', 'KPK', 'Lainnya',
                ]))->visible($lapor),
                TextInput::make('dilaporkan_kepada_lain')->label('Pihak lainnya')->visible(fn (Get $get) => $get('dilaporkan_kepada') === 'Lainnya'),
                Select::make('waktu_pelaporan')->label('Q9 — Waktu pelaporan')->options(self::opts([
                    'Kurang dari 7 hari', '7–30 hari', 'Lebih dari 30 hari',
                ]))->visible($lapor),

                Select::make('alasan_belum_lapor')->label('Q8 — Alasan belum melapor')->live()->options(self::opts([
                    'Tidak mengetahui bahwa pemberian tersebut wajib dilaporkan.',
                    'Tidak mengetahui tata cara pelaporan.',
                    'Menganggap pemberian tersebut bukan gratifikasi.',
                    'Nilai pemberian dianggap kecil.',
                    'Lupa.', 'Belum sempat.',
                    'Takut menimbulkan dampak terhadap hubungan kerja.',
                    'Tidak mengetahui adanya Unit Pengendalian Gratifikasi (UPG).',
                    'Lainnya',
                ]))->visible($belumLapor)->columnSpanFull(),
                TextInput::make('alasan_belum_lapor_lain')->label('Alasan lainnya')->visible(fn (Get $get) => $get('alasan_belum_lapor') === 'Lainnya')->columnSpanFull(),
                Select::make('status_pemberian')->label('Q9 — Status pemberian')->options(self::opts([
                    'Masih menyimpan', 'Tidak menyimpan', 'Sudah dikembalikan kepada pemberi', 'Sudah diserahkan kepada instansi',
                ]))->visible($belumLapor),

                Textarea::make('saran')->label('Q10 — Saran (opsional)')->rows(2)->visible($ada)->columnSpanFull(),

                // Detail opsional pelengkap.
                DatePicker::make('tanggal_penerimaan')->label('Tanggal penerimaan (opsional)')->visible($ada),
                TextInput::make('nilai')->label('Estimasi nilai nominal (Rp)')->numeric()->visible($ada),
                TextInput::make('lokasi')->label('Lokasi kejadian (opsional)')->visible($ada),
                TextInput::make('hubungan')->label('Hubungan dengan pemberi (opsional)')->visible($ada),
                Textarea::make('uraian')->label('Uraian peristiwa (opsional)')->rows(2)->visible($ada)->columnSpanFull(),
            ]);
    }
}
