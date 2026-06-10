import { Link } from 'react-router-dom'
import { getStoredUser } from '../api/auth'

/* ---------------- elemen UI ---------------- */

function Tag({ tone = 'slate', children }) {
  const tones = {
    baru: 'bg-emerald-100 text-emerald-700',
    tingkat: 'bg-sky-100 text-sky-700',
    perbaikan: 'bg-amber-100 text-amber-700',
    slate: 'bg-slate-100 text-slate-700',
  }
  return <span className={`pill ${tones[tone] || tones.slate}`}>{children}</span>
}

const TONE_LABEL = { baru: 'Baru', tingkat: 'Peningkatan', perbaikan: 'Perbaikan' }

function Change({ tone, children }) {
  return (
    <li className="flex gap-2.5">
      <span className="shrink-0 mt-0.5"><Tag tone={tone}>{TONE_LABEL[tone] || 'Perubahan'}</Tag></span>
      <span className="text-sm text-slate-700">{children}</span>
    </li>
  )
}

function Release({ version, date, title, latest, children }) {
  return (
    <section className="card p-5 sm:p-6">
      <div className="flex flex-wrap items-center gap-2 mb-3">
        <span className="text-base font-bold text-slate-900">{version}</span>
        {latest && <span className="pill bg-brand-600 text-white">Terbaru</span>}
        <span className="ml-auto text-xs text-slate-400">{date}</span>
      </div>
      {title && <p className="text-sm text-slate-500 -mt-1 mb-3">{title}</p>}
      <ul className="space-y-2.5">{children}</ul>
    </section>
  )
}

/* ---------------- data rilis ---------------- */
// Disusun manual dari riwayat pengembangan agar ramah dibaca pengguna.

export default function ReleaseNotesPage() {
  const me = getStoredUser()

  return (
    <div className="min-h-screen bg-slate-100">
      {/* Top bar standalone (halaman di luar Layout aplikasi) */}
      <header className="sticky top-0 z-30 bg-white/90 backdrop-blur border-b border-slate-200">
        <div className="max-w-3xl mx-auto h-14 px-4 md:px-6 flex items-center gap-2">
          <Link to={me ? '/dashboard' : '/login'} className="flex items-center gap-2">
            <img src="/logo.png" alt="LaporCak" className="w-8 h-8 object-contain" />
            <span className="font-bold text-slate-800">LaporCak</span>
            <span className="hidden sm:inline text-xs text-slate-400">· Catatan Rilis</span>
          </Link>
          <div className="ml-auto">
            {me
              ? <Link to="/aktivitas" className="btn-ghost btn-sm">← Kembali ke Aplikasi</Link>
              : <Link to="/login" className="btn-primary btn-sm">Masuk</Link>}
          </div>
        </div>
      </header>

      <div className="max-w-3xl mx-auto p-4 md:p-6 space-y-4">
        {/* Hero */}
        <div className="card overflow-hidden">
          <div className="bg-gradient-to-br from-brand-600 to-brand-800 text-white p-6 sm:p-8">
            <h1 className="text-2xl font-bold">Catatan Rilis</h1>
            <p className="text-brand-50/90 mt-1 max-w-2xl text-sm">Ringkasan fitur baru, peningkatan, dan perbaikan pada aplikasi LaporCak.</p>
          </div>
        </div>

        <Release version="v1.2.0" date="10 Juni 2026" title="Penyempurnaan input aktivitas & tampilan." latest>
          <Change tone="tingkat">Kategori <b>rekap jumlah</b> kini boleh diisi berkali-kali dalam sehari (batasan satu kali per hari dihapus).</Change>
          <Change tone="perbaikan">Menu <b>Aksi</b> di halaman Aktivitas tidak lagi terpotong/keluar layar pada tampilan ponsel.</Change>
          <Change tone="perbaikan">Teks panjang pada dropdown kini membungkus ke beberapa baris, tidak terpotong.</Change>
          <Change tone="baru">Tombol <b>“Simpan &amp; buat lainnya”</b> untuk langsung mengisi aktivitas berikutnya tanpa kembali ke daftar.</Change>
          <Change tone="baru"><b>Lampiran</b> (foto/file/link) sudah bisa ditambahkan sejak input pertama; berkas diunggah saat tombol Simpan ditekan, dengan dialog proses.</Change>
          <Change tone="baru">Import &amp; export aktivitas tersedia untuk seluruh pegawai; unduh contoh import kini per kategori.</Change>
        </Release>

        <Release version="v1.1.0" date="10 Juni 2026" title="Rekap, pelingkupan per-unit & profil.">
          <Change tone="baru">Rekap <b>kehadiran</b> &amp; <b>perizinan</b> dengan agregasi jumlah pemohon.</Change>
          <Change tone="baru"><b>Filter periode</b> dan <b>export</b> data aktivitas.</Change>
          <Change tone="tingkat">Pelingkupan dan urutan tampilan kategori/jenis layanan mengikuti penempatan unit (bidang/sub bidang).</Change>
          <Change tone="baru">Halaman <b>Profil</b> dan <b>Panduan</b> penggunaan.</Change>
        </Release>

        <Release version="v1.0.0" date="9 Juni 2026" title="Rilis awal LaporCak.">
          <Change tone="baru">Pencatatan <b>aktivitas harian</b> dengan beragam tipe kategori (perizinan, layanan, pelanggaran, rekap jumlah).</Change>
          <Change tone="baru">Manajemen data master: kategori, unit/bidang, sub bidang, loket, jenis layanan, dan pegawai.</Change>
          <Change tone="baru">Dasbor ringkasan serta peran akses admin &amp; koordinator.</Change>
          <Change tone="tingkat">Penyiapan deployment via <b>Docker</b>.</Change>
        </Release>

        <p className="text-center text-xs text-slate-400 pt-2">LaporCak · DPMPTSP Surabaya</p>
      </div>
    </div>
  )
}
