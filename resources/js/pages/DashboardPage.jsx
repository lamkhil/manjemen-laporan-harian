import { useState, useRef, lazy, Suspense } from 'react'
import { Link } from 'react-router-dom'
import { api } from '../api/client'
import { getStoredUser } from '../api/auth'
import { downloadFile } from '../api/download'
import { exportDashboardPdf } from '../lib/exportPdf'
import { useCachedData } from '../lib/useCachedData'
import { notify } from '../lib/toast'
import Skeleton, { StatCardSkeleton, ChartCardSkeleton } from '../components/Skeleton'
import ActionGroup from '../components/ActionGroup'
import PeriodFilter from '../components/PeriodFilter'
import { Table, TableHeader, TableBody, TableFooter, TableRow, TableHead, TableCell } from '@/ui/table'

// recharts berat → dimuat terpisah, hanya saat Beranda dibuka.
const DashboardCharts = lazy(() => import('../components/DashboardCharts'))

function StatCard({ label, value, icon, tone = 'blue' }) {
  const tones = {
    blue: 'bg-blue-100 text-blue-700',
    red: 'bg-red-100 text-red-700',
    green: 'bg-emerald-100 text-emerald-700',
    amber: 'bg-amber-100 text-amber-700',
    violet: 'bg-violet-100 text-violet-700',
    pink: 'bg-pink-100 text-pink-700',
  }
  return (
    <div className="card p-4 flex items-center justify-between">
      <div>
        <div className="text-xs text-slate-500">{label}</div>
        <div className="text-2xl font-bold mt-1">{value}</div>
      </div>
      <div className={`w-10 h-10 rounded-full grid place-items-center ${tones[tone]}`}>{icon}</div>
    </div>
  )
}

function PerizinanTable({ rows }) {
  const n = (v) => Number(v) || 0
  const tot = rows.reduce((a, r) => ({
    berkas_masuk: a.berkas_masuk + n(r.berkas_masuk),
    perlu_perbaikan: a.perlu_perbaikan + n(r.perlu_perbaikan),
    proses: a.proses + n(r.proses),
    selesai: a.selesai + n(r.selesai),
  }), { berkas_masuk: 0, perlu_perbaikan: 0, proses: 0, selesai: 0 })
  return (
    <div className="card overflow-hidden">
      <div className="px-3 py-2 bg-slate-50 border-b border-slate-200 font-semibold text-sm">
        Rekap Proses Verifikasi Teknis (Perizinan)
      </div>
      <div className="overflow-x-auto">
        <Table className="min-w-[560px]">
          <TableHeader>
            <TableRow>
              <TableHead>Jenis Layanan</TableHead>
              <TableHead className="w-28 text-center">Berkas Masuk</TableHead>
              <TableHead className="w-24 text-center">Proses</TableHead>
              <TableHead className="w-24 text-center">Selesai</TableHead>
            </TableRow>
          </TableHeader>
          <TableBody>
            {rows.map((r, i) => (
              <TableRow key={i}>
                <TableCell className="p-2 font-medium text-slate-700">{r.name}</TableCell>
                <TableCell className="p-2 text-center">{n(r.berkas_masuk)}</TableCell>
                <TableCell className="p-2 text-center text-blue-700">{n(r.proses)}</TableCell>
                <TableCell className="p-2 text-center text-emerald-700">{n(r.selesai)}</TableCell>
              </TableRow>
            ))}
          </TableBody>
          <TableFooter>
            <TableRow>
              <TableCell className="p-2">Total Keseluruhan</TableCell>
              <TableCell className="p-2 text-center">{tot.berkas_masuk}</TableCell>
              <TableCell className="p-2 text-center text-blue-700">{tot.proses}</TableCell>
              <TableCell className="p-2 text-center text-emerald-700">{tot.selesai}</TableCell>
            </TableRow>
          </TableFooter>
        </Table>
      </div>
    </div>
  )
}

export default function DashboardPage() {
  const user = getStoredUser()
  const today = new Date().toISOString().slice(0, 10)

  // Filter periode (lewat komponen PeriodFilter).
  const [period, setPeriod] = useState({ rekapFrom: today, rekapTo: today })
  const from = period.rekapFrom
  const to = period.rekapTo

  const suffix = from === to ? from : `${from}-sd-${to}`
  const periodLabel = from === to ? from : `${from} s.d. ${to}`
  const chartsRef = useRef(null)
  const [pdfBusy, setPdfBusy] = useState(false)

  // Ambil seluruh aktivitas bertahap (chunk per 100) agar daftar besar tidak
  // membebani satu permintaan, lalu digabung di client.
  const fetchAllActivities = async () => {
    const out = []
    let page = 1
    for (;;) {
      const params = { per_page: 100, page, from, to, all: 1 }
      const { data: d } = await api.get('/aktivitas', { params })
      out.push(...(d.data || []))
      const last = d.last_page || 1
      if (page >= last || (d.data || []).length === 0) break
      page++
      if (page > 500) break // pengaman
    }
    return out
  }

  const statsPairs = () => [
    ['Total Laporan', data?.total_reports || 0],
    ['Total Pemohon', totalItems],
    ['Total Pelanggaran', violations],
    ['Persentase Pelanggaran', `${pct}%`],
    ['Aktivitas Terbanyak', top],
    ['Periode', periodLabel],
  ]

  const makePdf = async (withList) => {
    if (pdfBusy) return
    if (!data) { notify('Data belum siap, coba lagi sebentar.', 'error'); return }
    setPdfBusy(true)
    notify(withList ? 'Menyiapkan PDF detail… (mengambil daftar)' : 'Menyiapkan PDF…', 'info')
    try {
      const activities = withList ? await fetchAllActivities() : null
      await exportDashboardPdf({
        chartsEl: chartsRef.current,
        title: 'KINERJA DPMPTSP',
        periodLabel,
        stats: statsPairs(),
        perizinan: data?.by_perizinan || [],
        activities,
        filename: `beranda-${withList ? 'detail-' : ''}${suffix}.pdf`,
      })
    } catch (e) {
      notify(e.message || 'Gagal membuat PDF.', 'error')
    } finally {
      setPdfBusy(false)
    }
  }
  const exportRingkas = () => makePdf(false)
  const exportDetailPdf = () => makePdf(true)
  const exportDetailExcel = () => downloadFile(`/aktivitas/export?from=${from}&to=${to}&all=1`, `aktivitas-${suffix}.xlsx`).catch((e) => notify(e.message || 'Gagal mengunduh detail.', 'error'))

  // Stale-while-revalidate: saat kembali ke beranda, data lama tampil seketika
  // sementara data terbaru diambil di latar belakang lalu diperbarui.
  const { data, loading, refreshing } = useCachedData(
    `dashboard:summary:${from}:${to}`,
    () => api.get('/stats/summary', { params: { from, to } }).then((r) => r.data),
  )

  const { data: actResp, loading: activitiesLoading } = useCachedData(
    `dashboard:activities:${from}:${to}:${user?.role || ''}`,
    () => {
      const params = { per_page: 30, from, to, all: 1 }
      return api.get('/aktivitas', { params }).then((r) => r.data)
    },
  )
  const activities = actResp?.data || []

  const violations = data?.total_violations || 0
  const totalItems = data?.total_items || 0
  const pct = totalItems ? Math.round((violations / totalItems) * 100) : 0
  const top = data?.by_category?.[0]?.category?.name || '-'

  return (
    <div className="space-y-5">
      <div className="flex flex-col md:flex-row md:items-start gap-3 md:justify-between">
        <div>
          <div className="flex items-center gap-2">
            <h1 className="text-xl font-bold">Beranda</h1>
            {refreshing && <span className="text-xs text-slate-400 animate-pulse">memperbarui…</span>}
          </div>
          <p className="text-sm text-slate-500">Ringkasan Laporan dan Portal Catatan Aktivitas Kinerja.</p>
        </div>
        <ActionGroup label="Export" icon="⬇️" items={[
          { label: pdfBusy ? 'Menyiapkan PDF…' : 'Ringkas (PDF)', icon: '📋', onClick: exportRingkas },
          { label: pdfBusy ? 'Menyiapkan PDF…' : 'Detail (PDF, grafik + daftar)', icon: '📄', onClick: exportDetailPdf },
          { label: 'Detail (Excel)', icon: '🧾', onClick: exportDetailExcel },
        ]} />
      </div>

      <PeriodFilter onChange={setPeriod} />

      <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
        {loading ? (
          Array.from({ length: 6 }).map((_, i) => <StatCardSkeleton key={i} />)
        ) : (
          <>
            <StatCard label="Total Laporan" value={data?.total_reports || 0} icon="📄" tone="blue" />
            <StatCard label="Total Pemohon" value={totalItems} icon="📋" tone="violet" />
            <StatCard label="Total Pelanggaran" value={violations} icon="⚠️" tone="red" />
            <StatCard label="Persentase Pelanggaran" value={`${pct}%`} icon="🎯" tone="amber" />
            <StatCard label="Aktivitas Terbanyak" value={top.length > 18 ? top.slice(0, 18) + '…' : top} icon="📊" tone="green" />
            <StatCard label="Periode" value={from === to ? from : `${from} → ${to}`} icon="📅" tone="pink" />
          </>
        )}
      </div>

      <div ref={chartsRef}>
        {loading
          ? <div className="grid grid-cols-1 lg:grid-cols-2 gap-4">{Array.from({ length: 4 }).map((_, i) => <ChartCardSkeleton key={i} />)}</div>
          : <Suspense fallback={<div className="grid grid-cols-1 lg:grid-cols-2 gap-4">{Array.from({ length: 4 }).map((_, i) => <ChartCardSkeleton key={i} />)}</div>}>
              <DashboardCharts data={data} />
            </Suspense>}
      </div>

      {!loading && data?.by_perizinan?.length > 0 && <PerizinanTable rows={data.by_perizinan} />}

      <div className="card overflow-hidden">
        <div className="px-3 py-2 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
          <div className="font-semibold text-sm">Aktivitas Terbaru</div>
          <Link to="/aktivitas" className="text-xs text-brand-600">Lihat semua →</Link>
        </div>
        {activitiesLoading && (
          <div className="p-4 space-y-3">
            {Array.from({ length: 4 }).map((_, i) => (
              <div key={i} className="flex items-center gap-3">
                <Skeleton className="h-4 w-16" />
                <Skeleton className="h-4 w-12" />
                <Skeleton className="h-4 flex-1 max-w-[260px]" />
                <Skeleton className="h-10 w-10 rounded-md" />
              </div>
            ))}
          </div>
        )}
        {!activitiesLoading && activities.length === 0 && (
          <div className="p-6 text-center text-sm text-slate-500">Belum ada aktivitas pada periode ini.</div>
        )}
        {!activitiesLoading && activities.length > 0 && (
          <div className="overflow-x-auto">
            <Table className="min-w-[760px]">
              <TableHeader>
                <TableRow>
                  <TableHead className="w-20">Tanggal</TableHead>
                  <TableHead className="w-14">Waktu</TableHead>
                  <TableHead>Kategori / Pemohon</TableHead>
                  <TableHead>Detail</TableHead>
                  <TableHead className="w-40">Foto</TableHead>
                </TableRow>
              </TableHeader>
              <TableBody>
                {activities.map((it) => {
                  const isServ = !!it.category?.is_service
                  const d = (it.report?.report_date || '').slice(0, 10)
                  return (
                    <TableRow key={it.id} className="align-top">
                      <TableCell className="p-2 text-slate-600 whitespace-nowrap">{d}</TableCell>
                      <TableCell className="p-2 text-slate-600 whitespace-nowrap">{(it.time || '').slice(0, 5) || '-'}</TableCell>
                      <TableCell className="p-2">
                        <span className="pill" style={{ background: (it.category?.color || '#e2e8f0') + '22', color: it.category?.color || '#475569' }}>
                          {it.category?.name}
                        </span>
                        {isServ
                          ? <div className="text-xs mt-1 font-medium">{it.applicant_name || '-'}{it.gender ? ` (${it.gender})` : ''}</div>
                          : it.location && <div className="text-xs text-slate-500 mt-1">📍 {it.location}</div>}
                        {it.company && <div className="text-xs text-slate-500">{it.company}</div>}
                      </TableCell>
                      <TableCell className="p-2 text-xs text-slate-600">
                        {isServ
                          ? (it.jenis_layanan?.name || it.purpose || '-')
                          : (it.notes ? <div className="whitespace-pre-line line-clamp-3">{it.notes}</div> : '-')}
                        {it.complaint && <div className="text-slate-500 mt-1"><b>Aduan:</b> {it.complaint}</div>}
                        <div className="text-slate-400 mt-1">{it.report?.user?.name}{it.loket?.name ? ' · ' + it.loket.name : ''}</div>
                      </TableCell>
                      <TableCell className="p-2">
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
                      </TableCell>
                    </TableRow>
                  )
                })}
              </TableBody>
            </Table>
          </div>
        )}
      </div>
    </div>
  )
}
