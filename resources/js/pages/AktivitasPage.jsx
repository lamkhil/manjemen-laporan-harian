import { useState } from 'react'
import { Link } from 'react-router-dom'
import { api } from '../api/client'
import { getStoredUser } from '../api/auth'
import { downloadFile } from '../api/download'
import { useCachedData } from '../lib/useCachedData'
import { useSessionState } from '../lib/useSessionState'
import { clearCache } from '../lib/cache'
import { notify } from '../lib/toast'
import { confirmDialog } from '../lib/confirm'
import Skeleton from '../components/Skeleton'
import Select from '../components/Select'
import MultiSelect from '../components/MultiSelect'
import Modal from '../components/Modal'
import ActionGroup from '../components/ActionGroup'
import PeriodFilter from '../components/PeriodFilter'
import CheckList from '../components/CheckList'

function FilterChip({ children, onRemove }) {
  return (
    <span className="inline-flex items-center gap-1 rounded-full bg-brand-50 text-brand-700 border border-brand-200 px-2.5 py-1 text-xs">
      {children}
      <button type="button" onClick={onRemove} className="text-brand-400 hover:text-brand-700 leading-none" aria-label="Hapus filter ini">✕</button>
    </span>
  )
}

export default function AktivitasPage() {
  const user = getStoredUser()
  const today = new Date().toISOString().slice(0, 10)
  const isAdmin = user?.role === 'admin'
  // Unduhan staf hanya untuk akun yang terhubung ke sub bidang.
  const hasSub = !!user?.default_sub_bidang_id

  // Filter periode (lewat komponen PeriodFilter).
  const [period, setPeriod] = useState({ qDate: today, qFrom: null, qTo: null, rekapFrom: today, rekapTo: today })
  const { qDate, qFrom, qTo, rekapFrom, rekapTo } = period
  // Filter dipertahankan antar-navigasi (mis. buka detail lalu Kembali) via sessionStorage.
  const [search, setSearch] = useSessionState('aktivitas.f.search', '')
  const [categoryId, setCategoryId] = useSessionState('aktivitas.f.category', '')
  const [bidangIds, setBidangIds] = useSessionState('aktivitas.f.bidang', [])
  const [subIds, setSubIds] = useSessionState('aktivitas.f.sub', [])
  const [page, setPage] = useState(1)
  const [perPage, setPerPage] = useSessionState('aktivitas.f.perPage', 50)
  // Dipakai untuk me-reset PeriodFilter ke default (remount via key).
  const [periodKey, setPeriodKey] = useState(0)

  // Impor/ekspor Excel
  const [showExport, setShowExport] = useState(false)
  const [showImport, setShowImport] = useState(false)
  const [exp, setExp] = useState({ cats: [], bids: [], subs: [], from: '', to: '' })
  const [busy, setBusy] = useState(false)
  const [importFile, setImportFile] = useState(null)
  const [importResult, setImportResult] = useState(null)
  const [tplCat, setTplCat] = useState('') // kategori untuk contoh impor

  // Unduhan staf (non-admin): popup pengaturan custom.
  const [showCustom, setShowCustom] = useState(false)
  const [cust, setCust] = useState({ from: today, to: today, jenis: 'rekap', collage: true })

  // Notice fitur baru (kolase) — tampil untuk staf s.d. NOTICE_UNTIL. Ditutup =
  // diingat, TAPI reset tiap hari jam 14:00 WIB (muncul lagi walau tadi sudah
  // ditutup). Periode reset: 14:00 WIB = 07:00 UTC, jadi (now - 7 jam) lalu ambil
  // tanggalnya = kunci periode yang berganti tepat jam 2 siang WIB.
  const NOTICE_KEY = 'notice.kolase-wa.v2'
  const NOTICE_UNTIL = '2026-07-31'
  const noticePeriod = () => new Date(Date.now() - 7 * 3600 * 1000).toISOString().slice(0, 10)
  const [showNotice, setShowNotice] = useState(() => {
    try { return !isAdmin && hasSub && today <= NOTICE_UNTIL && localStorage.getItem(NOTICE_KEY) !== noticePeriod() } catch { return false }
  })
  function dismissNotice() {
    try { localStorage.setItem(NOTICE_KEY, noticePeriod()) } catch { /* abaikan */ }
    setShowNotice(false)
  }

  // Data referensi (kategori / unit / sub bidang) — di-cache antar kunjungan.
  const { data: refs } = useCachedData(`aktivitas:refs:${user?.role || ''}`, async () => {
    const [a, b, c] = await Promise.all([
      api.get('/categories', { params: { active_only: 1 } }).then((r) => r.data),
      isAdmin ? api.get('/bidangs', { params: { active_only: 1 } }).then((r) => r.data) : Promise.resolve([]),
      isAdmin ? api.get('/sub-bidangs', { params: { active_only: 1 } }).then((r) => r.data) : Promise.resolve([]),
    ])
    return { categories: a, bidangs: b, subBidangs: c }
  })
  const categories = refs?.categories || []
  const bidangs = refs?.bidangs || []
  const subBidangs = refs?.subBidangs || []

  // Daftar aktivitas — stale-while-revalidate per kombinasi filter & halaman.
  const { data, loading, refreshing, refetch } = useCachedData(
    `aktivitas:list:${qDate || ''}:${qFrom || ''}:${qTo || ''}:${search}:${categoryId}:${bidangIds.join(',')}:${subIds.join(',')}:${perPage}:${page}:${user?.role || ''}`,
    () => {
      const params = { per_page: perPage, page }
      if (qDate) params.date = qDate
      if (qFrom) params.from = qFrom
      if (qTo) params.to = qTo
      if (search) params.search = search
      if (categoryId) params.category_id = categoryId
      if (bidangIds.length) params.bidang_id = bidangIds
      if (subIds.length) params.sub_bidang_id = subIds
      if (isAdmin) params.all = 1
      return api.get('/aktivitas', { params }).then((r) => r.data)
    },
  )
  const list = data?.data || []

  async function remove(id) {
    if (!(await confirmDialog({ title: 'Hapus aktivitas', message: 'Hapus aktivitas ini?' }))) return
    await api.delete(`/aktivitas/${id}`)
    clearCache('aktivitas:list') // semua kombinasi filter jadi stale
    clearCache('dashboard')      // beranda ikut diperbarui saat dikunjungi
    refetch()
  }

  const periodSuffix = () => (rekapFrom === rekapTo ? rekapFrom : `${rekapFrom}-sd-${rekapTo}`)

  function downloadRekap() {
    downloadFile(`/reports-rekap/pdf?from=${rekapFrom}&to=${rekapTo}`, `rekap-${periodSuffix()}.pdf`)
      .catch((e) => notify(e.message || 'Gagal mengunduh rekap.', 'error'))
  }

  function downloadRekapBidang(bidangId, bidangName, withSub = false) {
    const slug = bidangName.toLowerCase().replace(/\s+/g, '-')
    const sub = withSub ? '&with_sub=1' : ''
    const tag = withSub ? '-unit-sub' : ''
    downloadFile(`/reports-rekap/bidang/${bidangId}/pdf?from=${rekapFrom}&to=${rekapTo}${sub}`, `rekap-${slug}${tag}-${periodSuffix()}.pdf`)
      .catch((e) => notify(e.message || 'Gagal mengunduh rekap.', 'error'))
  }

  function downloadRekapSubBidang(subId, subName) {
    const slug = subName.toLowerCase().replace(/\s+/g, '-')
    downloadFile(`/reports-rekap/sub-bidang/${subId}/pdf?from=${rekapFrom}&to=${rekapTo}`, `rekap-${slug}-${periodSuffix()}.pdf`)
      .catch((e) => notify(e.message || 'Gagal mengunduh rekap.', 'error'))
  }

  // ---- Unduhan untuk staf (non-admin) -------------------------------------
  const dlStaf = (url, fname) => downloadFile(url, fname).catch((e) => notify(e.message || 'Gagal mengunduh.', 'error'))

  // Rentang Senin–Minggu yang memuat tanggal acuan.
  function weekRange(dateStr) {
    const d = new Date(dateStr + 'T00:00:00')
    const dow = (d.getDay() + 6) % 7 // 0 = Senin
    const mon = new Date(d); mon.setDate(d.getDate() - dow)
    const sun = new Date(mon); sun.setDate(mon.getDate() + 6)
    const f = (x) => `${x.getFullYear()}-${String(x.getMonth() + 1).padStart(2, '0')}-${String(x.getDate()).padStart(2, '0')}`
    return [f(mon), f(sun)]
  }

  // Dokumentasi: kolase PNG 4×4 foto pelayanan acak (hari ini).
  function unduhDokumentasi() {
    dlStaf(`/aktivitas/dokumentasi?from=${today}&to=${today}`, `dokumentasi-${today}.png`)
  }
  // Rekap Harian (ringkas): kolase 4×4 + daftar per loket + total, hari ini.
  function unduhRekapHarian() {
    dlStaf(`/aktivitas/rekap?from=${today}&to=${today}&simple=1`, `rekap-harian-${today}.pdf`)
  }
  // Rekap Mingguan: rekap sub bidang minggu berjalan, tanpa foto.
  function unduhRekapMingguan() {
    const [a, b] = weekRange(today)
    dlStaf(`/aktivitas/rekap?from=${a}&to=${b}&collage=0&with_photos=0`, `rekap-mingguan-${a}-sd-${b}.pdf`)
  }
  // Custom: dari popup pengaturan (selalu lingkup sub bidang).
  function runCustom() {
    const { from, to, jenis, collage } = cust
    if (!from || !to) { notify('Lengkapi rentang tanggal.', 'error'); return }
    if (from > to) { notify('Tanggal "dari" melebihi "sampai".', 'error'); return }
    const tag = from === to ? from : `${from}-sd-${to}`
    if (jenis === 'dokumentasi' || jenis === 'keduanya') {
      dlStaf(`/aktivitas/dokumentasi?from=${from}&to=${to}`, `dokumentasi-${tag}.png`)
    }
    if (jenis === 'rekap' || jenis === 'keduanya') {
      dlStaf(`/aktivitas/rekap?from=${from}&to=${to}&collage=${collage ? 1 : 0}&with_photos=0`, `rekap-${tag}.pdf`)
    }
    setShowCustom(false)
  }

  async function runExport() {
    setBusy(true)
    try {
      const p = new URLSearchParams()
      if (exp.from) p.set('from', exp.from)
      if (exp.to) p.set('to', exp.to)
      exp.cats.forEach((id) => p.append('category_id[]', id))
      exp.bids.forEach((id) => p.append('bidang_id[]', id))
      exp.subs.forEach((id) => p.append('sub_bidang_id[]', id))
      await downloadFile(`/aktivitas/export?${p.toString()}`, `aktivitas-${today}.xlsx`)
      setShowExport(false)
    } catch (e) {
      notify('Gagal mengekspor.', 'error')
    } finally { setBusy(false) }
  }

  async function downloadTemplate() {
    if (!tplCat) { notify('Pilih kategori contoh terlebih dahulu.', 'error'); return }
    const cat = categories.find((c) => c.id === +tplCat)
    const slug = (cat?.name || 'aktivitas').toLowerCase().replace(/\s+/g, '-')
    try { await downloadFile(`/aktivitas/import/template?category_id=${tplCat}`, `contoh-impor-${slug}.xlsx`) }
    catch (e) { notify('Gagal mengunduh contoh.', 'error') }
  }

  async function runImport() {
    if (!importFile) return
    setBusy(true)
    setImportResult(null)
    try {
      const fd = new FormData()
      fd.append('file', importFile)
      const { data } = await api.post('/aktivitas/import', fd, { headers: { 'Content-Type': 'multipart/form-data' } })
      setImportResult(data)
      clearCache('aktivitas:list')
      clearCache('dashboard')
      refetch()
      if (data.created > 0) notify(`${data.created} aktivitas berhasil diimpor.`)
    } catch (e) {
      notify(e?.response?.data?.message || 'Gagal mengimpor.', 'error')
    } finally { setBusy(false) }
  }

  // ---- Ringkasan filter aktif (chip) & reset --------------------------------
  const periodActive = !(period.qDate === today && !period.qFrom && !period.qTo)
  const periodLabel = period.qDate ? `Tanggal: ${period.qDate}` : `Periode: ${period.qFrom} – ${period.qTo}`
  const bidangName = (id) => bidangs.find((b) => b.id === +id)?.name || `#${id}`
  const subName = (id) => (id === 'none' ? 'Tanpa Sub Bidang' : (subBidangs.find((s) => s.id === +id)?.name || `#${id}`))
  const catName = categories.find((c) => c.id === +categoryId)?.name || categoryId
  const hasFilter = periodActive || !!search || !!categoryId || bidangIds.length > 0 || subIds.length > 0

  function resetPeriod() {
    try { sessionStorage.removeItem('aktivitas.f.period') } catch { /* abaikan */ }
    setPeriodKey((k) => k + 1) // remount PeriodFilter → kembali ke default (harian, hari ini)
  }
  function clearFilters() {
    setSearch(''); setCategoryId(''); setBidangIds([]); setSubIds([]); setPage(1)
    resetPeriod()
  }

  // Group by date for cleaner display
  const groups = list.reduce((acc, it) => {
    const d = (it.report?.report_date || '').slice(0, 10)
    if (!acc[d]) acc[d] = []
    acc[d].push(it)
    return acc
  }, {})
  const sortedDates = Object.keys(groups).sort().reverse()

  return (
    <div className="space-y-4">
      <div className="flex flex-col md:flex-row md:items-center gap-3 md:justify-between">
        <div>
          <div className="flex items-center gap-2">
            <h1 className="page-title">Aktivitas</h1>
            {refreshing && <span className="text-xs text-slate-400 animate-pulse">memperbarui…</span>}
          </div>
          <p className="page-sub mt-0.5">Catat aktivitas/pelayanan. Setiap entri otomatis masuk ke laporan tanggalnya.</p>
        </div>
        <div className="flex flex-wrap items-center gap-2">
          <div className="relative">
          <div className={showNotice ? 'relative rounded-lg ring-2 ring-emerald-400 ring-offset-2 ring-offset-white' : ''}
            onClickCapture={() => { if (showNotice) dismissNotice() }}>
            {showNotice && <span className="pointer-events-none absolute inset-0 rounded-lg ring-2 ring-emerald-400 animate-ping opacity-40" />}
          <ActionGroup label="Aksi" icon="⚙️" items={[
            { label: 'Export Excel', icon: '⬇️', onClick: () => { setExp(e => ({ ...e, from: rekapFrom, to: rekapTo })); setShowExport(true) } },
            { label: 'Import Excel', icon: '⬆️', onClick: () => { setImportFile(null); setImportResult(null); setShowImport(true) } },
            ...(isAdmin ? [
              { label: 'Rekap PDF (periode terpilih)', icon: '📋', onClick: downloadRekap },
              { type: 'divider' },
              { type: 'select', label: 'Rekap per Unit (unit saja)…', icon: '🏢', placeholder: 'Cari unit…',
                options: bidangs.map(b => ({ value: b.id, label: b.name })),
                onSelect: (v) => { const b = bidangs.find(x => x.id === +v); if (b) downloadRekapBidang(b.id, b.name) } },
              { type: 'select', label: 'Rekap per Unit + Sub Bidang…', icon: '🏢', placeholder: 'Cari unit…',
                options: bidangs.map(b => ({ value: b.id, label: b.name })),
                onSelect: (v) => { const b = bidangs.find(x => x.id === +v); if (b) downloadRekapBidang(b.id, b.name, true) } },
              { type: 'select', label: 'Rekap per Sub Bidang…', icon: '🗂️', placeholder: 'Cari sub bidang…',
                options: subBidangs.map(s => ({ value: s.id, label: s.name })),
                onSelect: (v) => { const s = subBidangs.find(x => x.id === +v); if (s) downloadRekapSubBidang(s.id, s.name) } },
            ] : (hasSub ? [
              { type: 'divider' },
              { label: 'Unduh Dokumentasi (foto)', icon: '🖼️', onClick: unduhDokumentasi },
              { label: 'Unduh Rekap Harian', icon: '📅', onClick: unduhRekapHarian },
              { label: 'Unduh Rekap Mingguan', icon: '🗓️', onClick: unduhRekapMingguan },
              { label: 'Unduh Custom…', icon: '⚙️', onClick: () => { setCust(c => ({ ...c, from: today, to: today })); setShowCustom(true) } },
            ] : [])),
          ]} />
          </div>
          {showNotice && (
            <div className="absolute left-0 md:left-auto md:right-0 top-full mt-3 z-50 w-80 max-w-[calc(100vw-2rem)]">
              <div className="absolute -top-1.5 left-6 md:left-auto md:right-6 h-3 w-3 rotate-45 border-l border-t border-emerald-200 bg-emerald-50" />
              <div className="overflow-hidden rounded-xl border border-emerald-200 bg-white shadow-xl">
                <div className="flex items-center justify-between bg-emerald-50 px-4 py-2">
                  <div className="text-sm font-semibold text-emerald-800">🖼️ Fitur baru: Kolase Laporan</div>
                  <button onClick={dismissNotice} className="text-lg leading-none text-emerald-400 hover:text-emerald-700" aria-label="Tutup">×</button>
                </div>
                <div className="space-y-3 px-4 py-3">
                  <p className="text-sm text-slate-600">Sekarang bikin <b>kolase laporan untuk grup WhatsApp</b> tinggal dari sini — tidak perlu ribet. Pilih <b>Unduh Dokumentasi</b> di menu ini.</p>
                  <div className="flex items-center justify-end gap-2">
                    <button onClick={dismissNotice} className="btn-ghost btn-sm">Nanti saja</button>
                    <button onClick={() => { unduhDokumentasi(); dismissNotice() }} className="btn-primary btn-sm">Coba sekarang</button>
                  </div>
                </div>
              </div>
            </div>
          )}
          </div>
        </div>
      </div>

      <PeriodFilter
        key={periodKey}
        storageKey="aktivitas.f.period"
        onChange={(p) => { setPeriod(p); setPage(1) }}
        extra={(
          <>
            {isAdmin && (
              <>
                <div>
                  <label className="label">Unit / Bidang</label>
                  <MultiSelect values={bidangIds} placeholder="Semua unit"
                    options={bidangs.map(b => ({ value: b.id, label: b.name }))}
                    onChange={(v) => {
                      setBidangIds(v)
                      // Buang sub-bidang yang tak lagi sesuai unit terpilih ('none' selalu dipertahankan).
                      if (v.length) setSubIds((prev) => prev.filter((id) => {
                        if (id === 'none') return true
                        const s = subBidangs.find((x) => x.id === id)
                        return s && v.some((b) => +b === s.bidang_id)
                      }))
                      setPage(1)
                    }} />
                </div>
                <div>
                  <label className="label">Sub Bidang</label>
                  <MultiSelect values={subIds} placeholder="Semua sub bidang"
                    options={[
                      { value: 'none', label: '(Tanpa Sub Bidang)' },
                      ...(bidangIds.length ? subBidangs.filter(s => bidangIds.some(b => +b === s.bidang_id)) : subBidangs)
                        .map(s => ({ value: s.id, label: s.name })),
                    ]}
                    onChange={(v) => { setSubIds(v); setPage(1) }} />
                </div>
              </>
            )}
            <div>
              <label className="label">Kategori</label>
              <Select value={categoryId} placeholder="Semua" clearable
                options={categories.map(c => ({ value: c.id, label: c.name }))}
                onChange={(v) => { setCategoryId(v); setPage(1) }} />
            </div>
            <div>
              <label className="label">Cari (nama / NIB / perusahaan / aduan)</label>
              <input className="input" value={search} onChange={(e) => { setSearch(e.target.value); setPage(1) }} placeholder="…" />
            </div>
          </>
        )}
      />

      {hasFilter && (
        <div className="flex flex-wrap items-center gap-2">
          <span className="text-xs text-slate-500">Filter aktif:</span>
          {periodActive && <FilterChip onRemove={resetPeriod}>{periodLabel}</FilterChip>}
          {bidangIds.map((id) => (
            <FilterChip key={`b-${id}`} onRemove={() => { setBidangIds(bidangIds.filter((x) => x !== id)); setPage(1) }}>Unit: {bidangName(id)}</FilterChip>
          ))}
          {subIds.map((id) => (
            <FilterChip key={`s-${id}`} onRemove={() => { setSubIds(subIds.filter((x) => x !== id)); setPage(1) }}>Sub: {subName(id)}</FilterChip>
          ))}
          {!!categoryId && <FilterChip onRemove={() => { setCategoryId(''); setPage(1) }}>Kategori: {catName}</FilterChip>}
          {!!search && <FilterChip onRemove={() => { setSearch(''); setPage(1) }}>Cari: “{search}”</FilterChip>}
          <button type="button" className="btn-ghost btn-sm text-red-600 ml-auto" onClick={clearFilters}>✕ Hapus semua filter</button>
        </div>
      )}

      {loading && (
        <div className="space-y-3">
          {Array.from({ length: 2 }).map((_, i) => (
            <div key={i} className="card overflow-hidden">
              <div className="bg-slate-50 px-3 py-2"><Skeleton className="h-4 w-40" /></div>
              <div className="p-3 space-y-3">
                {Array.from({ length: 3 }).map((_, j) => (
                  <div key={j} className="flex items-center gap-3">
                    <Skeleton className="h-4 w-12" />
                    <Skeleton className="h-4 w-24" />
                    <Skeleton className="h-4 flex-1 max-w-[220px]" />
                    <Skeleton className="h-10 w-10 rounded-md" />
                  </div>
                ))}
              </div>
            </div>
          ))}
        </div>
      )}
      {!loading && list.length === 0 && <div className="card p-6 text-center text-slate-500">Belum ada aktivitas pada filter ini.</div>}

      {sortedDates.map(d => (
        <div key={d} className="card overflow-hidden">
          <div className="bg-slate-50 px-3 py-2 flex items-center justify-between">
            <div className="font-semibold text-sm">{d} <span className="text-slate-400 font-normal">— {groups[d].length} entri</span></div>
          </div>
          <div className="overflow-x-auto">
          <table className="w-full text-sm min-w-[900px]">
            <thead className="bg-slate-50 text-slate-600 text-xs">
              <tr>
                <th className="p-2 text-left w-16">Waktu</th>
                <th className="p-2 text-left">Kategori / Jenis Layanan</th>
                <th className="p-2 text-left">Pemohon / Lokasi</th>
                <th className="p-2 text-left">Detail</th>
                <th className="p-2 text-left w-40">Foto</th>
                <th className="p-2 text-left">Petugas</th>
                <th className="p-2 text-left">Pembuat</th>
                <th className="p-2"></th>
              </tr>
            </thead>
            <tbody>
              {groups[d].map((it) => {
                const isPeriz = !!it.category?.is_perizinan
                const isServ = !!it.category?.is_service && !isPeriz
                return (
                  <tr key={it.id} className="border-t border-slate-100 align-top">
                    <td className="p-2 text-slate-600 whitespace-nowrap">{(it.time || '').slice(0,5) || '-'}</td>
                    <td className="p-2">
                      <div className="font-medium text-xs">
                        <span className="pill" style={{ background: (it.category?.color || '#e2e8f0') + '22', color: it.category?.color || '#475569' }}>
                          {it.category?.name}
                        </span>
                      </div>
                      {(isServ || isPeriz) && it.jenis_layanan?.name && <div className="text-xs text-slate-500 mt-1">{it.jenis_layanan.name}</div>}
                      {!isServ && !isPeriz && it.location && <div className="text-xs text-slate-500 mt-1">📍 {it.location}</div>}
                    </td>
                    <td className="p-2">
                      {isPeriz ? (
                        <div className="flex flex-wrap gap-1 text-[11px]">
                          <span className="pill bg-slate-100 text-slate-600">Masuk: <b>{it.berkas_masuk ?? 0}</b></span>
                          <span className="pill bg-amber-100 text-amber-700">Perbaikan: <b>{it.perlu_perbaikan ?? 0}</b></span>
                          <span className="pill bg-blue-100 text-blue-700">Proses: <b>{it.proses ?? 0}</b></span>
                          <span className="pill bg-emerald-100 text-emerald-700">Selesai: <b>{it.selesai ?? 0}</b></span>
                        </div>
                      ) : isServ ? (
                        <>
                          <div className="font-medium flex items-center gap-1 flex-wrap">
                            {it.applicant_name || (it.jumlah > 1 ? null : '-')}{it.gender ? ` (${it.gender})` : ''}
                            {it.jumlah > 1 && <span className="pill bg-sky-100 text-sky-700">×{it.jumlah} pemohon</span>}
                          </div>
                          {it.company && <div className="text-xs text-slate-500">{it.company}</div>}
                          {it.nib && <div className="text-xs text-slate-400 font-mono">{it.nib}</div>}
                        </>
                      ) : (
                        <div className="text-xs text-slate-600 whitespace-pre-line">{it.notes || '-'}</div>
                      )}
                      <div className="text-xs text-slate-400 mt-1">{it.sub_bidang?.name}{it.loket?.name ? ' · ' + it.loket.name : ''}</div>
                    </td>
                    <td className="p-2 text-xs">
                      {it.complaint && <div><b>Aduan:</b> {it.complaint}</div>}
                      {it.solution && <div><b>Solusi:</b> {it.solution}</div>}
                    </td>
                    <td className="p-2">
                      {(it.photos?.length > 0) ? (
                        <div className="flex flex-wrap gap-1">
                          {it.photos.slice(0, 4).map(p => (
                            <a key={p.id} href={p.url} target="_blank" rel="noreferrer">
                              <img src={p.url} alt="" className="w-12 h-12 object-cover rounded border border-slate-200" />
                            </a>
                          ))}
                          {it.photos.length > 4 && <div className="text-xs text-slate-500 self-center">+{it.photos.length - 4}</div>}
                        </div>
                      ) : <span className="text-xs text-slate-400">—</span>}
                    </td>
                    <td className="p-2 text-xs text-slate-600">{it.petugas?.name || <span className="text-slate-300">—</span>}</td>
                    <td className="p-2 text-xs text-slate-500">{it.report?.user?.name}</td>
                    <td className="p-2 text-right whitespace-nowrap text-xs">
                      <Link to={`/aktivitas/${it.id}`} className="text-brand-600 mr-3">Edit</Link>
                      <button onClick={() => remove(it.id)} className="text-red-600">Hapus</button>
                    </td>
                  </tr>
                )
              })}
            </tbody>
          </table>
          </div>
        </div>
      ))}

      {!loading && data?.total > 0 && (
        <div className="card p-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-sm">
          <div className="flex items-center gap-2">
            <span className="text-slate-500">Per halaman</span>
            <Select className="w-24" value={perPage} searchable={false}
              options={[25, 50, 100].map(n => ({ value: n, label: String(n) }))}
              onChange={(v) => { setPerPage(+v); setPage(1) }} />
            <span className="text-slate-400">· total {data.total}</span>
          </div>
          <div className="flex items-center gap-2">
            <button className="btn-ghost btn-sm" disabled={data.current_page <= 1} onClick={() => setPage(p => Math.max(1, p - 1))}>← Sebelumnya</button>
            <span className="text-slate-600 whitespace-nowrap">Halaman {data.current_page} dari {data.last_page}</span>
            <button className="btn-ghost btn-sm" disabled={data.current_page >= data.last_page} onClick={() => setPage(p => p + 1)}>Berikutnya →</button>
          </div>
        </div>
      )}

      {/* Export Excel */}
      <Modal open={showExport} onClose={() => setShowExport(false)} size="lg"
        title="Export Aktivitas ke Excel"
        description="Kosongkan filter untuk mengekspor semua. Pilih beberapa kategori/unit/sub-bidang bila perlu."
        footer={<>
          <button className="btn-ghost" onClick={() => setShowExport(false)}>Batal</button>
          <button className="btn-primary" onClick={runExport} disabled={busy}>{busy ? 'Menyiapkan…' : 'Unduh Excel'}</button>
        </>}>
        <div className="space-y-4">
          <div className="grid grid-cols-2 gap-3">
            <div>
              <label className="label">Dari Tanggal</label>
              <input type="date" className="input" value={exp.from} onChange={(e) => setExp({ ...exp, from: e.target.value })} />
            </div>
            <div>
              <label className="label">Sampai Tanggal</label>
              <input type="date" className="input" value={exp.to} onChange={(e) => setExp({ ...exp, to: e.target.value })} />
            </div>
          </div>
          <CheckList label="Kategori" options={categories} selected={exp.cats} onChange={(cats) => setExp({ ...exp, cats })} />
          <CheckList label="Unit / Bidang" options={bidangs} selected={exp.bids} onChange={(bids) => setExp({ ...exp, bids })} />
          <CheckList label="Sub Bidang" options={subBidangs} selected={exp.subs} onChange={(subs) => setExp({ ...exp, subs })} />
        </div>
      </Modal>

      {/* Import Excel */}
      <Modal open={showImport} onClose={() => setShowImport(false)} size="lg"
        title="Import Aktivitas dari Excel"
        description="Unggah file .xlsx / .csv sesuai template. Setiap baris dibuat sebagai aktivitas baru."
        footer={<>
          <button className="btn-ghost" onClick={() => setShowImport(false)}>Tutup</button>
          <button className="btn-primary" onClick={runImport} disabled={busy || !importFile}>{busy ? 'Mengimpor…' : 'Impor'}</button>
        </>}>
        <div className="space-y-4">
          <div className="rounded-lg bg-brand-50 border border-brand-100 p-3 text-sm text-slate-600">
            <div className="font-medium text-slate-700">Belum punya format? Unduh contoh sesuai kategori.</div>
            <div className="flex flex-col sm:flex-row sm:items-end gap-2 mt-2">
              <div className="flex-1">
                <label className="label">Kategori contoh</label>
                <Select value={tplCat} placeholder="Pilih kategori…"
                  options={categories.map((c) => ({ value: c.id, label: c.name }))}
                  onChange={setTplCat} />
              </div>
              <button onClick={downloadTemplate} disabled={!tplCat}
                className="btn-primary btn-sm whitespace-nowrap disabled:opacity-50">⬇️ Unduh Contoh</button>
            </div>
            <div className="text-xs text-slate-500 mt-2">Contoh berisi isian khusus kategori terpilih + sheet referensi jenis layanannya. Unit/sub-bidang otomatis mengikuti akun Anda.</div>
          </div>
          <div>
            <label className="label">File Excel / CSV</label>
            <input type="file" accept=".xlsx,.csv,.txt" className="input"
              onChange={(e) => { setImportFile(e.target.files?.[0] || null); setImportResult(null) }} />
          </div>
          {importResult && (
            <div className="rounded-lg border border-slate-200 p-3 text-sm space-y-2">
              <div className="text-emerald-700 font-medium">✓ {importResult.created} aktivitas diimpor.</div>
              {importResult.error_count > 0 && (
                <div>
                  <div className="text-red-600 font-medium">{importResult.error_count} baris gagal:</div>
                  <ul className="mt-1 max-h-40 overflow-y-auto text-xs text-red-600 list-disc pl-5 space-y-0.5">
                    {importResult.errors.map((er, i) => <li key={i}>{er}</li>)}
                  </ul>
                </div>
              )}
            </div>
          )}
        </div>
      </Modal>

      {/* Unduh Custom (staf) */}
      <Modal open={showCustom} onClose={() => setShowCustom(false)} size="md"
        title="Unduh Custom"
        description="Atur rentang tanggal & jenis unduhan sesuai kebutuhan."
        footer={<>
          <button className="btn-ghost" onClick={() => setShowCustom(false)}>Batal</button>
          <button className="btn-primary" onClick={runCustom}>Unduh</button>
        </>}>
        <div className="space-y-4">
          <div className="grid grid-cols-2 gap-3">
            <div>
              <label className="label">Dari Tanggal</label>
              <input type="date" className="input" value={cust.from} onChange={(e) => setCust({ ...cust, from: e.target.value })} />
            </div>
            <div>
              <label className="label">Sampai Tanggal</label>
              <input type="date" className="input" value={cust.to} onChange={(e) => setCust({ ...cust, to: e.target.value })} />
            </div>
          </div>
          <div>
            <label className="label">Jenis Konten</label>
            <Select value={cust.jenis} searchable={false}
              options={[
                { value: 'rekap', label: 'Rekap (PDF)' },
                { value: 'dokumentasi', label: 'Dokumentasi (foto kolase PNG)' },
                { value: 'keduanya', label: 'Keduanya' },
              ]}
              onChange={(v) => setCust({ ...cust, jenis: v })} />
          </div>
          {cust.jenis !== 'dokumentasi' && (
            <label className="flex items-center gap-2 text-sm">
              <input type="checkbox" checked={cust.collage} onChange={(e) => setCust({ ...cust, collage: e.target.checked })} />
              Sertakan kolase foto 4×4 pada rekap
            </label>
          )}
          <p className="text-xs text-slate-400">Rekap selalu dalam lingkup sub bidang Anda.</p>
        </div>
      </Modal>
    </div>
  )
}

/** Daftar centang multi-pilih ringkas untuk filter ekspor. */
