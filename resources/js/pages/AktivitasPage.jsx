import { useState } from 'react'
import { Link } from 'react-router-dom'
import { api, apiBase } from '../api/client'
import { getStoredUser, getToken } from '../api/auth'
import { useCachedData } from '../lib/useCachedData'
import { clearCache } from '../lib/cache'
import { notify } from '../lib/toast'
import Skeleton from '../components/Skeleton'
import Select from '../components/Select'
import Modal from '../components/Modal'
import ActionGroup from '../components/ActionGroup'
import PeriodFilter from '../components/PeriodFilter'

export default function AktivitasPage() {
  const user = getStoredUser()
  const today = new Date().toISOString().slice(0, 10)
  const isAdmin = user?.role === 'admin'

  // Filter periode (lewat komponen PeriodFilter).
  const [period, setPeriod] = useState({ qDate: today, qFrom: null, qTo: null, rekapFrom: today, rekapTo: today })
  const { qDate, qFrom, qTo, rekapFrom, rekapTo } = period
  const [search, setSearch] = useState('')
  const [categoryId, setCategoryId] = useState('')
  const [page, setPage] = useState(1)
  const [perPage, setPerPage] = useState(50)

  // Impor/ekspor Excel
  const [showExport, setShowExport] = useState(false)
  const [showImport, setShowImport] = useState(false)
  const [exp, setExp] = useState({ cats: [], bids: [], subs: [], from: '', to: '' })
  const [busy, setBusy] = useState(false)
  const [importFile, setImportFile] = useState(null)
  const [importResult, setImportResult] = useState(null)
  const [tplCat, setTplCat] = useState('') // kategori untuk contoh impor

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
    `aktivitas:list:${qDate || ''}:${qFrom || ''}:${qTo || ''}:${search}:${categoryId}:${perPage}:${page}:${user?.role || ''}`,
    () => {
      const params = { per_page: perPage, page }
      if (qDate) params.date = qDate
      if (qFrom) params.from = qFrom
      if (qTo) params.to = qTo
      if (search) params.search = search
      if (categoryId) params.category_id = categoryId
      if (isAdmin) params.all = 1
      return api.get('/aktivitas', { params }).then((r) => r.data)
    },
  )
  const list = data?.data || []

  async function remove(id) {
    if (!confirm('Hapus aktivitas ini?')) return
    await api.delete(`/aktivitas/${id}`)
    clearCache('aktivitas:list') // semua kombinasi filter jadi stale
    clearCache('dashboard')      // beranda ikut diperbarui saat dikunjungi
    refetch()
  }

  const periodSuffix = () => (rekapFrom === rekapTo ? rekapFrom : `${rekapFrom}-sd-${rekapTo}`)

  function downloadRekap() {
    const url = `${apiBase}/reports-rekap/pdf?from=${rekapFrom}&to=${rekapTo}`
    fetch(url, { headers: { Authorization: `Bearer ${getToken()}` } })
      .then(r => r.blob())
      .then(b => {
        const a = document.createElement('a')
        a.href = URL.createObjectURL(b)
        a.download = `rekap-${periodSuffix()}.pdf`
        a.click()
      })
  }

  function downloadRekapBidang(bidangId, bidangName) {
    const url = `${apiBase}/reports-rekap/bidang/${bidangId}/pdf?from=${rekapFrom}&to=${rekapTo}`
    fetch(url, { headers: { Authorization: `Bearer ${getToken()}` } })
      .then(r => r.blob())
      .then(b => {
        const a = document.createElement('a')
        a.href = URL.createObjectURL(b)
        a.download = `rekap-${bidangName.toLowerCase().replace(/\s+/g, '-')}-${periodSuffix()}.pdf`
        a.click()
      })
  }

  function downloadRekapSubBidang(subId, subName) {
    const url = `${apiBase}/reports-rekap/sub-bidang/${subId}/pdf?from=${rekapFrom}&to=${rekapTo}`
    fetch(url, { headers: { Authorization: `Bearer ${getToken()}` } })
      .then(r => r.blob())
      .then(b => {
        const a = document.createElement('a')
        a.href = URL.createObjectURL(b)
        a.download = `rekap-${subName.toLowerCase().replace(/\s+/g, '-')}-${periodSuffix()}.pdf`
        a.click()
      })
  }

  async function downloadBlob(url, filename) {
    const r = await fetch(url, { headers: { Authorization: `Bearer ${getToken()}` } })
    if (!r.ok) throw new Error('Gagal mengunduh.')
    const b = await r.blob()
    const a = document.createElement('a')
    a.href = URL.createObjectURL(b)
    a.download = filename
    a.click()
    URL.revokeObjectURL(a.href)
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
      await downloadBlob(`${apiBase}/aktivitas/export?${p.toString()}`, `aktivitas-${today}.xlsx`)
      setShowExport(false)
    } catch (e) {
      notify('Gagal mengekspor.', 'error')
    } finally { setBusy(false) }
  }

  async function downloadTemplate() {
    if (!tplCat) { notify('Pilih kategori contoh terlebih dahulu.', 'error'); return }
    const cat = categories.find((c) => c.id === +tplCat)
    const slug = (cat?.name || 'aktivitas').toLowerCase().replace(/\s+/g, '-')
    try { await downloadBlob(`${apiBase}/aktivitas/import/template?category_id=${tplCat}`, `contoh-impor-${slug}.xlsx`) }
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
          <ActionGroup label="Aksi" icon="⚙️" items={[
            { label: 'Export Excel', icon: '⬇️', onClick: () => { setExp(e => ({ ...e, from: rekapFrom, to: rekapTo })); setShowExport(true) } },
            { label: 'Import Excel', icon: '⬆️', onClick: () => { setImportFile(null); setImportResult(null); setShowImport(true) } },
            { label: 'Rekap PDF (periode terpilih)', icon: '📋', onClick: downloadRekap },
            ...(isAdmin ? [
              { type: 'divider' },
              { type: 'select', label: 'Rekap per Unit…', icon: '🏢', placeholder: 'Cari unit…',
                options: bidangs.map(b => ({ value: b.id, label: b.name })),
                onSelect: (v) => { const b = bidangs.find(x => x.id === +v); if (b) downloadRekapBidang(b.id, b.name) } },
              { type: 'select', label: 'Rekap per Sub Bidang…', icon: '🗂️', placeholder: 'Cari sub bidang…',
                options: subBidangs.map(s => ({ value: s.id, label: s.name })),
                onSelect: (v) => { const s = subBidangs.find(x => x.id === +v); if (s) downloadRekapSubBidang(s.id, s.name) } },
            ] : []),
          ]} />
        </div>
      </div>

      <PeriodFilter
        onChange={(p) => { setPeriod(p); setPage(1) }}
        extra={(
          <>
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
    </div>
  )
}

/** Daftar centang multi-pilih ringkas untuk filter ekspor. */
function CheckList({ label, options, selected, onChange }) {
  if (!options || options.length === 0) return null
  const allChecked = selected.length === options.length
  function toggle(id) {
    onChange(selected.includes(id) ? selected.filter(x => x !== id) : [...selected, id])
  }
  return (
    <div>
      <div className="flex items-center justify-between mb-1">
        <label className="label mb-0">{label}</label>
        <button type="button" className="text-xs text-brand-600 hover:underline"
          onClick={() => onChange(allChecked ? [] : options.map(o => o.id))}>
          {allChecked ? 'Kosongkan' : 'Pilih semua'}
        </button>
      </div>
      <div className="max-h-36 overflow-y-auto rounded-lg border border-slate-200 p-2 grid grid-cols-1 sm:grid-cols-2 gap-x-3 gap-y-1">
        {options.map(o => (
          <label key={o.id} className="inline-flex items-center gap-2 text-sm text-slate-700">
            <input type="checkbox" checked={selected.includes(o.id)} onChange={() => toggle(o.id)} />
            <span className="truncate">{o.name}</span>
          </label>
        ))}
      </div>
    </div>
  )
}
