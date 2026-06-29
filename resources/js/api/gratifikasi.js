import { api } from './client'

export const fetchSurveys = (params) =>
  api.get('/gratifikasi-surveys', { params }).then((r) => r.data)

export const fetchSurveyStatus = () =>
  api.get('/gratifikasi-surveys/status').then((r) => r.data)

export const fetchSurveyRekap = (params) =>
  api.get('/gratifikasi-surveys/rekap', { params }).then((r) => r.data)

export const createSurvey = (payload) =>
  api.post('/gratifikasi-surveys', payload).then((r) => r.data)

export const updateSurvey = (id, payload) =>
  api.patch(`/gratifikasi-surveys/${id}`, payload).then((r) => r.data)

export const deleteSurvey = (id) =>
  api.delete(`/gratifikasi-surveys/${id}`)

// Nilai opsi "Lainnya" yang memicu input teks bebas (selaras dengan backend cleanPayload).
export const LAINNYA = 'Lainnya'

// Q2 — frekuensi penerimaan
export const FREKUENSI_OPTIONS = ['1 kali', '2–3 kali', 'Lebih dari 3 kali']

// Q3 — jenis pemberian (kolom `bentuk`)
export const BENTUK_OPTIONS = [
  'Uang tunai',
  'Transfer uang',
  'Barang',
  'Parcel/Hampers',
  'Makanan atau minuman',
  'Voucher/Kupon',
  'Tiket perjalanan',
  'Akomodasi/Penginapan',
  'Hiburan',
  'Diskon/Fasilitas khusus',
  'Cendera mata/Souvenir',
  LAINNYA,
]

// Q4 — pemberi (kolom `pemberi`)
export const PEMBERI_OPTIONS = [
  'Masyarakat',
  'Pelaku usaha/Perusahaan',
  'Vendor/Rekanan',
  'Konsultan',
  'Instansi Pemerintah',
  'Rekan kerja',
  'Atasan',
  'Bawahan',
  LAINNYA,
]

// Q5 — tujuan/alasan pemberian
export const TUJUAN_OPTIONS = [
  'Ucapan terima kasih',
  'Hadiah hari raya',
  'Hadiah ulang tahun',
  'Bentuk penghargaan',
  'Mempermudah pelayanan',
  'Mempercepat proses pelayanan',
  'Menjalin hubungan baik',
  'Tidak mengetahui',
  LAINNYA,
]

// Q6 — perkiraan nilai
export const NILAI_OPTIONS = [
  'Kurang dari Rp500.000',
  'Rp500.000 – Rp1.000.000',
  'Rp1.000.001 – Rp5.000.000',
  'Lebih dari Rp5.000.000',
  'Tidak mengetahui',
]

// Q8a — kepada siapa dilaporkan
export const DILAPORKAN_KEPADA_OPTIONS = [
  'Unit Pengendalian Gratifikasi (UPG)',
  'Atasan langsung',
  'KPK',
  LAINNYA,
]

// Q9a — waktu pelaporan
export const WAKTU_PELAPORAN_OPTIONS = ['Kurang dari 7 hari', '7–30 hari', 'Lebih dari 30 hari']

// Q8b — alasan belum melapor
export const ALASAN_BELUM_LAPOR_OPTIONS = [
  'Tidak mengetahui bahwa pemberian tersebut wajib dilaporkan.',
  'Tidak mengetahui tata cara pelaporan.',
  'Menganggap pemberian tersebut bukan gratifikasi.',
  'Nilai pemberian dianggap kecil.',
  'Lupa.',
  'Belum sempat.',
  'Takut menimbulkan dampak terhadap hubungan kerja.',
  'Tidak mengetahui adanya Unit Pengendalian Gratifikasi (UPG).',
  LAINNYA,
]

// Q9b — status pemberian yang diterima
export const STATUS_PEMBERIAN_OPTIONS = [
  'Masih menyimpan',
  'Tidak menyimpan',
  'Sudah dikembalikan kepada pemberi',
  'Sudah diserahkan kepada instansi',
]
