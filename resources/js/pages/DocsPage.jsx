import { Link } from 'react-router-dom'
import { getStoredUser, canManageMaster } from '../api/auth'

/* ---------------- elemen UI panduan ---------------- */

function Step({ n, title, children }) {
  return (
    <div className="flex gap-3">
      <div className="shrink-0 grid place-items-center w-7 h-7 rounded-full bg-brand-600 text-white text-sm font-bold">{n}</div>
      <div className="flex-1 pb-1">
        <div className="font-semibold text-slate-800">{title}</div>
        {children && <div className="text-sm text-slate-600 mt-1 space-y-1">{children}</div>}
      </div>
    </div>
  )
}

function Pill({ children, tone = 'slate' }) {
  const tones = {
    slate: 'bg-slate-100 text-slate-700',
    sky: 'bg-sky-100 text-sky-700',
    red: 'bg-red-100 text-red-700',
    emerald: 'bg-emerald-100 text-emerald-700',
    amber: 'bg-amber-100 text-amber-700',
    violet: 'bg-violet-100 text-violet-700',
  }
  return <span className={`pill ${tones[tone]}`}>{children}</span>
}

function Section({ id, title, subtitle, children }) {
  return (
    <section id={id} className="scroll-mt-20 card p-5 sm:p-6 space-y-4">
      <div>
        <h2 className="text-lg font-bold text-slate-900">{title}</h2>
        {subtitle && <p className="text-sm text-slate-500 mt-0.5">{subtitle}</p>}
      </div>
      {children}
    </section>
  )
}

/* ---------------- mockup bergaya screenshot ---------------- */

// Bingkai jendela aplikasi (chrome dots + label).
function Shot({ label, children, tone = 'slate' }) {
  const bars = { slate: 'bg-slate-100', brand: 'bg-brand-600' }
  const text = tone === 'brand' ? 'text-white/80' : 'text-slate-400'
  return (
    <div className="rounded-xl border border-slate-200 shadow-md overflow-hidden bg-white select-none">
      <div className={`flex items-center gap-1.5 px-3 py-2 border-b border-black/5 ${bars[tone] || bars.slate}`}>
        <span className="w-2.5 h-2.5 rounded-full bg-red-400" />
        <span className="w-2.5 h-2.5 rounded-full bg-amber-400" />
        <span className="w-2.5 h-2.5 rounded-full bg-emerald-400" />
        {label && <span className={`ml-2 text-[11px] ${text} truncate`}>{label}</span>}
      </div>
      <div className="p-4 bg-slate-50/40">{children}</div>
    </div>
  )
}

const Chevron = () => (
  <svg className="w-4 h-4 text-slate-400 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2"><path d="M6 9l6 6 6-6" strokeLinecap="round" strokeLinejoin="round" /></svg>
)

// "Field" palsu yang menyerupai input/select aplikasi.
function FakeField({ label, value, placeholder, select, accent, req }) {
  return (
    <div>
      <div className="label">{label}{req && <span className="text-red-500"> *</span>}</div>
      <div className={`input flex items-center justify-between ${accent ? 'ring-2 ring-brand-200 border-brand-400' : ''}`}>
        <span className={value ? 'text-slate-700' : 'text-slate-400'}>{value || placeholder}</span>
        {select && <Chevron />}
      </div>
    </div>
  )
}

function FakeBtn({ children, tone = 'primary' }) {
  const cls = tone === 'primary' ? 'btn-primary' : tone === 'ghost' ? 'btn-ghost' : 'btn-ghost'
  return <span className={`${cls} btn-sm pointer-events-none`}>{children}</span>
}

function Callout({ children }) {
  return (
    <div className="mt-3 flex items-start gap-2 text-xs text-brand-800 bg-brand-50 border border-brand-100 rounded-lg px-3 py-2">
      <span>👉</span><span>{children}</span>
    </div>
  )
}

/* ---------- mockup spesifik ---------- */

function ShotAktivitas() {
  return (
    <Shot label="Aktivitas Baru — LaporCak">
      <div className="form-compact space-y-3">
        <div className="grid grid-cols-2 sm:grid-cols-4 gap-2">
          <FakeField label="Unit / Bidang" value="PTSP" select req />
          <FakeField label="Sub Bidang" value="PTSP Timur" select />
          <FakeField label="Kategori" value="Pelayanan" select req />
          <FakeField label="Tanggal" value="2026-06-10" req />
          <FakeField label="Loket" value="Loket CS" select />
          <FakeField label="Jenis Layanan" value="DISPENDUKCAPIL › KTP" select />
          <FakeField label="Jumlah Pemohon" value="117" accent />
          <FakeField label="Nama Pemohon" placeholder="(boleh kosong)" />
        </div>
        <div className="flex gap-2 pt-1"><FakeBtn>Simpan</FakeBtn><FakeBtn tone="ghost">Batal</FakeBtn></div>
      </div>
      <Callout>Rekap cepat: cukup pilih <b>Jenis Layanan</b> lalu isi <b>Jumlah Pemohon</b> (kolom yang disorot) — data pemohon boleh dikosongkan.</Callout>
    </Shot>
  )
}

function ShotPerizinan() {
  return (
    <Shot label="Aktivitas — Kategori Perizinan">
      <div className="form-compact space-y-3">
        <div className="grid grid-cols-2 sm:grid-cols-3 gap-2">
          <FakeField label="Kategori" value="Perizinan SSW ALFA & OSS" select req />
          <FakeField label="Jenis Layanan" value="LAYANAN KESEHATAN" select req />
          <div />
          <FakeField label="Berkas Masuk" value="184" accent />
          <FakeField label="Perlu Perbaikan" value="0" accent />
          <FakeField label="Proses" value="113" accent />
          <FakeField label="Perizinan Selesai" value="43" accent />
        </div>
        <div className="flex gap-2 pt-1"><FakeBtn>Simpan</FakeBtn></div>
      </div>
      <Callout>Kategori <b>perizinan</b> mengganti form menjadi 4 angka tahap proses.</Callout>
    </Shot>
  )
}

function ShotLampiran() {
  const Tile = ({ icon, label, dashed }) => (
    <div className={`w-20 h-20 grid place-items-center gap-1 rounded-md text-[10px] text-slate-500 text-center px-1 ${dashed ? 'border-2 border-dashed border-slate-300' : 'border border-slate-200 bg-slate-50'}`}>
      <span className="text-xl">{icon}</span>{label}
    </div>
  )
  return (
    <Shot label="Lampiran">
      <div className="flex flex-wrap gap-2 items-center">
        <Tile icon="🖼️" label="foto.jpg" />
        <Tile icon="📄" label="berkas.pdf" />
        <Tile icon="🔗" label="Drive" />
        <Tile icon="📷" label="Kamera" dashed />
        <Tile icon="⬆️" label="Foto / File" dashed />
      </div>
      <div className="mt-3 flex flex-col sm:flex-row gap-2">
        <div className="input flex-1 text-slate-400">https://drive.google.com/…</div>
        <FakeBtn tone="ghost">+ Link</FakeBtn>
      </div>
    </Shot>
  )
}

function ShotKategori() {
  return (
    <Shot label="Tambah Kategori">
      <div className="space-y-3">
        <div className="grid grid-cols-2 gap-2">
          <FakeField label="Nama" value="Kehadiran Pemohon MPP" />
          <div>
            <div className="label">Warna</div>
            <div className="input flex items-center gap-2"><span className="w-5 h-5 rounded bg-emerald-500 ring-1 ring-slate-200" /><span className="text-slate-500 text-xs">#10b981</span></div>
          </div>
          <FakeField label="Unit / Bidang (kosong = global)" value="PTSP" select />
          <FakeField label="Sub Bidang (opsional)" placeholder="— Tidak ada —" select />
        </div>
        <div className="flex flex-wrap gap-3 text-sm text-slate-600">
          <span className="inline-flex items-center gap-2"><span className="w-4 h-4 rounded bg-brand-600 grid place-items-center text-white text-[10px]">✓</span> Kategori pelayanan</span>
          <span className="inline-flex items-center gap-2"><span className="w-4 h-4 rounded border border-slate-300" /> Kategori perizinan</span>
          <span className="inline-flex items-center gap-2"><span className="w-4 h-4 rounded bg-brand-600 grid place-items-center text-white text-[10px]">✓</span> Aktif</span>
        </div>
        <div className="flex justify-end gap-2"><FakeBtn tone="ghost">Batal</FakeBtn><FakeBtn>Simpan</FakeBtn></div>
      </div>
      <Callout>Kosongkan <b>Unit</b> & <b>Sub Bidang</b> agar kategori menjadi <Pill>Global</Pill> (muncul di semua unit).</Callout>
    </Shot>
  )
}

function ShotJenisLayanan() {
  const Row = ({ name, indent, cat, catTone }) => (
    <tr className="border-t border-slate-100">
      <td className="p-2"><span className={indent ? 'text-slate-400' : 'font-medium text-slate-800'}>{indent && '↳ '}{name}</span></td>
      <td className="p-2"><Pill tone={catTone}>{cat}</Pill></td>
      <td className="p-2 text-right text-xs"><span className="text-brand-600">Edit</span></td>
    </tr>
  )
  return (
    <Shot label="Unit PTSP — Jenis Layanan">
      <div className="flex items-center justify-between mb-2">
        <div className="font-semibold text-sm text-slate-800">Jenis Layanan</div>
        <FakeBtn>+ Jenis Layanan</FakeBtn>
      </div>
      <div className="rounded-lg border border-slate-200 overflow-hidden bg-white">
        <table className="w-full text-sm">
          <thead className="bg-slate-50 text-slate-500 text-xs"><tr><th className="p-2 text-left">Nama</th><th className="p-2 text-left">Kategori</th><th /></tr></thead>
          <tbody>
            <Row name="DISPENDUKCAPIL" cat="Kehadiran" catTone="emerald" />
            <Row name="DISPENDUKCAPIL › KTP" indent cat="Kehadiran" catTone="emerald" />
            <Row name="DISPENDUKCAPIL › KEPENDUDUKAN" indent cat="Kehadiran" catTone="emerald" />
            <Row name="LAYANAN KESEHATAN" cat="Perizinan" catTone="red" />
          </tbody>
        </table>
      </div>
      <Callout>Isi kolom <b>Induk</b> saat membuat layanan agar menjadi sub-rincian (mis. KTP berinduk ke DISPENDUKCAPIL).</Callout>
    </Shot>
  )
}

function ShotLoket() {
  const Row = ({ name }) => (
    <tr className="border-t border-slate-100"><td className="p-2 font-medium text-slate-800">{name}</td><td className="p-2 text-center"><Pill tone="emerald">aktif</Pill></td><td className="p-2 text-right text-xs"><span className="text-brand-600">Edit</span></td></tr>
  )
  return (
    <Shot label="Sub Bidang PTSP Timur — Loket">
      <div className="flex items-center justify-between mb-2">
        <div className="font-semibold text-sm text-slate-800">Loket</div>
        <FakeBtn>+ Loket</FakeBtn>
      </div>
      <div className="rounded-lg border border-slate-200 overflow-hidden bg-white">
        <table className="w-full text-sm">
          <thead className="bg-slate-50 text-slate-500 text-xs"><tr><th className="p-2 text-left">Nama</th><th className="p-2 text-center">Aktif</th><th /></tr></thead>
          <tbody><Row name="Loket CS" /><Row name="Loket Informasi" /><Row name="Loket Pengaduan" /></tbody>
        </table>
      </div>
    </Shot>
  )
}

function ShotFilter() {
  const Tab = ({ children, active }) => (
    <span className={`btn-sm rounded-lg pointer-events-none ${active ? 'btn-primary' : 'btn-ghost'}`}>{children}</span>
  )
  return (
    <Shot label="Aktivitas — Filter & Export">
      <div className="flex items-center justify-between mb-3">
        <div className="flex flex-wrap gap-1">
          <Tab active>Harian</Tab><Tab>Mingguan</Tab><Tab>Bulanan</Tab><Tab>Rentang</Tab>
        </div>
        <FakeBtn tone="ghost">⬇️ Export</FakeBtn>
      </div>
      <div className="grid grid-cols-2 gap-2 form-compact">
        <FakeField label="Tanggal" value="2026-06-10" />
        <FakeField label="Kategori" value="Semua" select />
      </div>
      <div className="mt-3 flex items-center justify-between text-[11px] text-slate-500 border-t border-slate-100 pt-2">
        <span>Per halaman 50 · total 1.240</span>
        <span className="flex items-center gap-2"><span className="text-slate-400">← Sebelumnya</span> Halaman 1 dari 25 <span className="text-brand-600">Berikutnya →</span></span>
      </div>
    </Shot>
  )
}

function ShotOrder() {
  const Row = ({ name, lvl, tone, locked }) => (
    <tr className="border-t border-slate-100">
      <td className="p-2"><span className="text-slate-400 mr-1">↑↓</span><span className="font-medium text-slate-800">{name}</span></td>
      <td className="p-2"><Pill tone={tone}>{lvl}</Pill></td>
      <td className="p-2 text-right text-xs">{locked ? <span className="text-slate-300">🔒 Edit</span> : <span className="text-brand-600">Edit</span>}</td>
    </tr>
  )
  return (
    <Shot label="Sub Bidang — Kategori (urutan & level)">
      <div className="rounded-lg border border-slate-200 overflow-hidden bg-white">
        <table className="w-full text-sm">
          <thead className="bg-slate-50 text-slate-500 text-xs"><tr><th className="p-2 text-left">Nama</th><th className="p-2 text-left">Level</th><th /></tr></thead>
          <tbody>
            <Row name="Pelayanan Loket" lvl="Sub-Bidang" tone="violet" />
            <Row name="Perizinan" lvl="PTSP" tone="sky" locked />
            <Row name="Pelayanan" lvl="Global" tone="slate" locked />
          </tbody>
        </table>
      </div>
      <Callout>Geser ↑↓ menata urutan KHUSUS unit ini; baris 🔒 (warisan) hanya bisa diurutkan, tidak diedit.</Callout>
    </Shot>
  )
}

/* ---------------- halaman ---------------- */

export default function DocsPage() {
  const me = getStoredUser()
  const canManage = canManageMaster(me)

  const toc = [
    { id: 'aktivitas', label: 'Mengisi Aktivitas' },
    { id: 'tipe-kategori', label: 'Tipe Kategori & Formnya' },
    { id: 'lampiran', label: 'Lampiran (foto/file/link)' },
    { id: 'filter-rekap', label: 'Filter, Rekap & Export' },
    { id: 'gratifikasi', label: 'Pengendalian Gratifikasi' },
    { id: 'koordinator', label: 'Panduan Koordinator' },
    { id: 'kategori', label: '• Kategori' },
    { id: 'jenis-layanan', label: '• Jenis Layanan' },
    { id: 'loket', label: '• Loket' },
    { id: 'ordering', label: '• Urutan & Akses' },
  ]

  return (
    <div className="min-h-screen bg-slate-100">
      {/* Top bar standalone (halaman publik, di luar Layout aplikasi) */}
      <header className="sticky top-0 z-30 bg-white/90 backdrop-blur border-b border-slate-200">
        <div className="max-w-6xl mx-auto h-14 px-4 md:px-6 flex items-center gap-2">
          <Link to={me ? '/dashboard' : '/login'} className="flex items-center gap-2">
            <img src="/logo.png" alt="LaporCak" className="w-8 h-8 object-contain" />
            <span className="font-bold text-slate-800">LaporCak</span>
            <span className="hidden sm:inline text-xs text-slate-400">· Panduan</span>
          </Link>
          <div className="ml-auto">
            {me
              ? <Link to="/aktivitas" className="btn-ghost btn-sm">← Kembali ke Aplikasi</Link>
              : <Link to="/login" className="btn-primary btn-sm">Masuk</Link>}
          </div>
        </div>
      </header>

      <div className="max-w-6xl mx-auto p-4 md:p-6 space-y-4">
      {/* Hero */}
      <div className="card overflow-hidden">
        <div className="bg-gradient-to-br from-brand-600 to-brand-800 text-white p-6 sm:p-8">
          <h1 className="text-2xl font-bold">Panduan Penggunaan LaporCak</h1>
          <p className="text-brand-50/90 mt-1 max-w-2xl text-sm">Pelajari cara mencatat aktivitas/pelayanan dengan cepat, lalu cara menyiapkan data master (kategori, jenis layanan, loket) untuk koordinator.</p>
          <div className="mt-4 flex flex-wrap gap-2">
            <a href="#aktivitas" className="bg-white text-brand-700 font-semibold text-sm rounded-lg px-4 py-2">Mulai dari Mengisi Aktivitas</a>
            {canManage && <a href="#koordinator" className="bg-white/15 text-white font-semibold text-sm rounded-lg px-4 py-2 hover:bg-white/25">Panduan Koordinator</a>}
          </div>
        </div>
      </div>

      <div className="grid grid-cols-1 lg:grid-cols-[220px_1fr] gap-4 items-start">
        {/* Daftar isi */}
        <nav className="card p-3 lg:sticky lg:top-20">
          <div className="text-[11px] font-semibold uppercase tracking-wider text-slate-400 px-2 pb-1">Daftar Isi</div>
          <div className="flex flex-col">
            {toc.map((t) => (
              <a key={t.id} href={`#${t.id}`} className="px-2 py-1.5 rounded-md text-sm text-slate-600 hover:bg-slate-50 hover:text-brand-700">{t.label}</a>
            ))}
          </div>
        </nav>

        <div className="space-y-4 min-w-0">
          {/* ============ UTAMA: MENGISI AKTIVITAS ============ */}
          <Section id="aktivitas" title="① Mengisi Aktivitas" subtitle="Langkah utama mencatat aktivitas / pelayanan harian.">
            <div className="grid lg:grid-cols-2 gap-5 items-start">
              <div className="space-y-4">
                <Step n={1} title="Buka form Aktivitas Baru">
                  Klik tombol <Pill tone="sky">+ Aktivitas Baru</Pill> (mengambang di kanan bawah), atau menu <b>Aktivitas</b> → <b>+ Aktivitas Baru</b>.
                </Step>
                <Step n={2} title="Pilih Unit / Bidang (wajib)">
                  Jika akun Anda terikat unit, kolom ini terkunci otomatis.
                </Step>
                <Step n={3} title="Pilih Sub Bidang (opsional)">
                  Mempersempit pilihan Loket & Jenis Layanan.
                </Step>
                <Step n={4} title="Pilih Kategori (wajib)">
                  Kategori menentukan bentuk form (lihat <a href="#tipe-kategori" className="text-brand-600">Tipe Kategori</a>).
                </Step>
                <Step n={5} title="Isi data, lalu Simpan">
                  Untuk pelayanan: cukup pilih Jenis Layanan + isi Jumlah Pemohon (rekap cepat).
                </Step>
                <Step n={6} title="Tambah Lampiran (setelah tersimpan)">
                  Foto, file, atau link — lihat <a href="#lampiran" className="text-brand-600">Lampiran</a>.
                </Step>
              </div>
              <ShotAktivitas />
            </div>

            <div className="rounded-lg bg-sky-50 border border-sky-100 p-3 text-sm text-sky-900">
              💡 <b>Tips filter Jenis Layanan:</b> memilih <b>Sub Bidang</b> → hanya layanan sub itu; memilih <b>Bidang</b> saja → hanya layanan bidang itu; layanan <b>Global</b> selalu muncul.
            </div>
          </Section>

          {/* ============ TIPE KATEGORI ============ */}
          <Section id="tipe-kategori" title="② Tipe Kategori & Formnya" subtitle="Form menyesuaikan sifat kategori yang dipilih.">
            <div className="grid lg:grid-cols-2 gap-5 items-start">
              <div className="space-y-3 text-sm">
                <div className="rounded-lg border border-slate-200 p-3">
                  <Pill tone="sky">Pelayanan</Pill>
                  <p className="text-slate-600 mt-2">Loket, Jenis Layanan, <b>Jumlah Pemohon</b> + data pemohon. Bisa <b>rekap cepat</b> (layanan + jumlah) atau <b>detail per pemohon</b>.</p>
                </div>
                <div className="rounded-lg border border-slate-200 p-3">
                  <Pill tone="red">Perizinan</Pill>
                  <p className="text-slate-600 mt-2">Isi <b>4 angka tahap</b>: Berkas Masuk, Perlu Perbaikan, Proses, Selesai.</p>
                </div>
                <div className="rounded-lg border border-slate-200 p-3">
                  <Pill>Kegiatan lain</Pill>
                  <p className="text-slate-600 mt-2">Menampilkan kolom Lokasi & Catatan.</p>
                </div>
              </div>
              <ShotPerizinan />
            </div>
          </Section>

          {/* ============ LAMPIRAN ============ */}
          <Section id="lampiran" title="③ Lampiran (foto / file / link)" subtitle="Tersedia setelah aktivitas tersimpan.">
            <div className="grid lg:grid-cols-2 gap-5 items-start">
              <ul className="space-y-2 text-sm text-slate-600">
                <li><b>📷 Kamera</b> — ambil foto langsung (di HP).</li>
                <li><b>🖼️ Foto / File</b> — unggah gambar atau dokumen (PDF, Word, Excel, dll).</li>
                <li><b>🔗 Tambah Link</b> — tempel tautan (mis. Google Drive) + nama, klik <b>+ Link</b>.</li>
                <li className="text-xs text-slate-400 pt-1">Gambar tampil sebagai thumbnail; file & link sebagai kartu yang bisa diklik.</li>
              </ul>
              <ShotLampiran />
            </div>
          </Section>

          {/* ============ FILTER, REKAP & EXPORT ============ */}
          <Section id="filter-rekap" title="④ Filter Periode, Rekap & Export" subtitle="Di halaman Aktivitas & Beranda — berlaku untuk semua user.">
            <div className="grid lg:grid-cols-2 gap-5 items-start">
              <div className="space-y-4">
                <Step n={1} title="Pilih mode periode">
                  <b>Harian</b> (1 tanggal) · <b>Mingguan</b> (1 minggu Senin–Minggu) · <b>Bulanan</b> (1 bulan) · <b>Rentang Tanggal</b> (Dari–Sampai, maksimal 1 tahun ke belakang).
                </Step>
                <Step n={2} title="Daftar & ringkasan ikut periode">
                  Daftar Aktivitas, statistik & grafik Beranda otomatis menyesuaikan periode terpilih.
                </Step>
                <Step n={3} title="Pagination saat data banyak">
                  Atur jumlah per halaman (<b>25 / 50 / 100</b>) lalu navigasi <b>← Sebelumnya / Berikutnya →</b> di daftar Aktivitas.
                </Step>
                <Step n={4} title="Export (semua user)">
                  <b>Beranda → Export</b>: <Pill tone="sky">Ringkas</Pill> (PDF rekap) atau <Pill tone="emerald">Detail</Pill> (Excel).
                  <b> Aktivitas → Aksi</b>: Export Excel & Rekap PDF (periode terpilih).
                  <div className="text-xs text-slate-400 mt-1">Non-admin: hasil berisi <b>data miliknya sendiri</b>. Admin: seluruh data.</div>
                </Step>
              </div>
              <ShotFilter />
            </div>
          </Section>

          {/* ============ PENGENDALIAN GRATIFIKASI ============ */}
          <Section id="gratifikasi" title="⑤ Pengendalian Gratifikasi" subtitle="Survei kepatuhan gratifikasi — wajib diisi seluruh pegawai.">
            <div className="grid lg:grid-cols-2 gap-5 items-start">
              <div className="space-y-3">
                <Step n={1} title="Buka menu Pengendalian Gratifikasi">
                  Tersedia untuk semua pegawai. Berisi dua tab: <Pill tone="sky">Riwayat</Pill> survei Anda dan <Pill tone="violet">Rekap</Pill> ringkasan.
                </Step>
                <Step n={2} title="Klik “+ Isi Survei”">
                  Pertanyaan pertama: apakah Anda menerima gratifikasi pada periode ini?
                  <div className="mt-1">
                    <Pill tone="emerald">Tidak</Pill> → survei selesai (pernyataan tidak menerima).{' '}
                    <Pill tone="amber">Ya</Pill> → lanjut mengisi rincian (jenis, pemberi, tujuan, nilai, dan status pelaporan).
                  </div>
                </Step>
                <Step n={3} title="Cabang status pelaporan">
                  Bila memilih <b>Ya</b>: jika <b>sudah dilaporkan</b> → isi kepada siapa & kapan; jika <b>belum</b> → isi alasan & status pemberian.
                  Pilihan <b>“Lainnya”</b> memunculkan kolom isian bebas.
                </Step>
                <Step n={4} title="Wajib mingguan & pop-up otomatis">
                  Mulai <b>Jumat</b>, bila pekan berjalan belum diisi, muncul pop-up yang
                  <b> tidak bisa ditutup</b> sebelum survei dikirim. Cukup jawab “Tidak” bila memang tidak ada.
                  Anda juga boleh mengisi <b>kapan saja</b> bila menerima gratifikasi.
                </Step>
                <Step n={5} title="Siapa melihat apa">
                  <Pill>Pegawai</Pill> riwayat sendiri · <Pill tone="sky">Koord. Sub Bidang</Pill> sub bidangnya ·
                  <Pill tone="violet"> Koord. Bidang</Pill> seluruh bidangnya · <Pill tone="red">Admin</Pill> semua data (memantau, tidak mengisi).
                </Step>
                <Step n={6} title="Tab Rekap">
                  Ringkasan per periode: total survei, persentase ada gratifikasi, <b>kepatuhan pengisian pekan ini</b>,
                  serta rincian per jenis, pemberi, tujuan, nilai, status pelaporan, dan unit.
                </Step>
              </div>
              <Shot label="Pop-up wajib mingguan" tone="brand">
                <div className="rounded-lg border border-amber-200 bg-amber-50 p-3 space-y-2">
                  <div className="text-sm font-bold text-slate-800">Survei Pengendalian Gratifikasi</div>
                  <div className="text-xs text-slate-500">Wajib diisi untuk pekan ini.</div>
                  <div className="grid grid-cols-2 gap-2 pt-1">
                    <div className="bg-emerald-600 text-white text-center text-xs rounded-md py-2 font-medium">Tidak</div>
                    <div className="bg-white border border-slate-200 text-slate-600 text-center text-xs rounded-md py-2 font-medium">Ya</div>
                  </div>
                  <div className="text-[11px] text-slate-400">Tidak dapat ditutup sebelum dikirim.</div>
                </div>
              </Shot>
            </div>
          </Section>

          {/* ============ KOORDINATOR ============ */}
          <Section id="koordinator" title="⑥ Panduan Koordinator / Admin" subtitle="Menyiapkan data master sebelum aktivitas diisi.">
            <p className="text-sm text-slate-600">
              Siapkan <b>Kategori</b>, <b>Jenis Layanan</b>, dan <b>Loket</b> agar pilihan di form aktivitas sesuai.
              {!canManage && <> <span className="text-amber-700">(Bagian ini untuk admin/koordinator.)</span></>}
            </p>
          </Section>

          <Section id="kategori" title="• Membuat Kategori" subtitle="Menu Kategori (admin) atau panel Kategori di detail Unit/Sub Bidang (koordinator).">
            <div className="grid lg:grid-cols-2 gap-5 items-start">
              <div className="space-y-4">
                <Step n={1} title="Buka menu Kategori (admin), atau panel Kategori di detail unit/sub (koordinator) → + Kategori" />
                <Step n={2} title="Isi Nama & Warna" />
                <Step n={3} title="Tentukan Cakupan">
                  Kosongkan Unit & Sub = <Pill>Global</Pill>. Pilih Unit/Sub untuk membatasi.
                </Step>
                <Step n={4} title="Centang sifat kategori">
                  <b>pelayanan</b> (form pemohon), <b>perizinan</b> (4 tahap), atau <b>pelanggaran</b>.
                </Step>
                <Step n={5} title="Simpan" />
              </div>
              <ShotKategori />
            </div>
          </Section>

          <Section id="jenis-layanan" title="• Membuat Jenis Layanan" subtitle="Menu Unit (admin) atau Bidang/Sub Bidang Saya (koordinator).">
            <div className="grid lg:grid-cols-2 gap-5 items-start">
              <div className="space-y-4">
                <Step n={1} title="Buka unit/sub yang dituju">
                  Admin: menu <b>Unit</b> → pilih unit. Koordinator: <b>Bidang Saya</b> / <b>Sub Bidang Saya</b>.
                </Step>
                <Step n={2} title="Panel Jenis Layanan → + Jenis Layanan" />
                <Step n={3} title="Isi Nama & Kategori" />
                <Step n={4} title="Induk (opsional) untuk sub-rincian">
                  Mis. <b>KTP</b> berinduk ke <b>DISPENDUKCAPIL</b>; total induk dihitung otomatis.
                </Step>
                <Step n={5} title="Cakupan mengikuti tempat membuatnya">
                  Global (menu Unit), per-unit (detail unit), per-sub (detail sub).
                </Step>
              </div>
              <ShotJenisLayanan />
            </div>
          </Section>

          <Section id="loket" title="• Membuat Loket" subtitle="Lewat detail Sub Bidang.">
            <div className="grid lg:grid-cols-2 gap-5 items-start">
              <div className="space-y-4">
                <Step n={1} title="Buka detail Sub Bidang">
                  Dari detail Unit klik <b>Kelola →</b> pada sub bidang; atau koordinator buka <b>Sub Bidang Saya</b>.
                </Step>
                <Step n={2} title="Panel Loket → + Loket" />
                <Step n={3} title="Isi Nama loket, lalu Simpan" />
                <Step n={4} title="Selesai">
                  Loket muncul saat sub bidang tersebut dipilih di form aktivitas.
                </Step>
              </div>
              <ShotLoket />
            </div>
          </Section>

          <Section id="ordering" title="• Urutan & Akses Data Master" subtitle="Level data, kunci warisan, dan atur urutan per unit.">
            <div className="grid lg:grid-cols-2 gap-5 items-start">
              <div className="space-y-4">
                <Step n={1} title="Level: Sub-Bidang → Bidang → Global">
                  Tiap kategori/jenis layanan menampilkan kolom <b>Level</b>, diurutkan dari cakupan terkecil (Sub-Bidang) ke atas. Kategori milik bidang (mis. Kehadiran/Perizinan) tetap muncul di sub-bidangnya.
                </Step>
                <Step n={2} title="Data warisan terkunci 🔒">
                  Item dari level atas (Bidang/Global) tetap tampil tapi <b>tidak bisa diedit/hapus</b>. Klik Edit → pesan: warisan bidang → <i>hubungi koordinator bidang</i>; global → <i>hubungi koordinator aplikasi (admin)</i>.
                </Step>
                <Step n={3} title="Atur urutan ↑ / ↓ per unit">
                  Tombol panah menata urutan tampilan <b>khusus unit ini</b> (termasuk baris warisan). <b>Tidak memengaruhi unit lain</b> maupun urutan asli item.
                </Step>
                <Step n={4} title="Urutan dipakai di form aktivitas">
                  Dropdown <b>Kategori</b> & <b>Jenis Layanan</b> di form mengikuti urutan yang Anda set untuk unit itu.
                </Step>
              </div>
              <ShotOrder />
            </div>
          </Section>

          <div className="text-center pt-1">
            {me
              ? <Link to="/aktivitas/new" className="btn-primary">Mulai Isi Aktivitas →</Link>
              : <Link to="/login" className="btn-primary">Masuk untuk Mulai →</Link>}
          </div>
        </div>
      </div>
      </div>
    </div>
  )
}
