import { useState } from 'react'
import { api } from '../api/client'
import { getStoredUser } from '../api/auth'
import { downloadFile, openPdfPreview } from '../api/download'
import { useCachedData } from '../lib/useCachedData'
import { notify } from '../lib/toast'
import Skeleton, { StatCardSkeleton } from '../components/Skeleton'
import ActionGroup from '../components/ActionGroup'
import PeriodFilter from '../components/PeriodFilter'
import { Table, TableHeader, TableBody, TableFooter, TableRow, TableHead, TableCell } from '@/ui/table'
import KehadiranSection from '../components/reports/KehadiranSection'
import PengunjungSppSection from '../components/reports/PengunjungSppSection'
import DailyCountSection from '../components/reports/DailyCountSection'
import PenanamanModalSection from '../components/reports/PenanamanModalSection'
import VerifikasiTeknisSection from '../components/reports/VerifikasiTeknisSection'

const nf = (v) => Number(v || 0).toLocaleString('id-ID')

function StatCard({ label, value, icon, tone = 'blue' }) {
  const tones = {
    blue: 'bg-blue-100 text-blue-700',
    red: 'bg-red-100 text-red-700',
    green: 'bg-emerald-100 text-emerald-700',
    amber: 'bg-amber-100 text-amber-700',
    violet: 'bg-violet-100 text-violet-700',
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

// Tabel agregat dua kolom (nama + jumlah) dengan baris total.
function CountTable({ title, label, rows, renderName }) {
  const total = rows.reduce((a, r) => a + (Number(r.total) || 0), 0)
  return (
    <div className="card overflow-hidden">
      <div className="px-3 py-2 bg-slate-50 border-b border-slate-200 font-semibold text-sm">{title}</div>
      {rows.length === 0 ? (
        <div className="p-4 text-center text-sm text-slate-400">Tidak ada data.</div>
      ) : (
        <div className="overflow-x-auto">
          <Table>
            <TableHeader>
              <TableRow>
                <TableHead>{label}</TableHead>
                <TableHead className="w-28 text-right">Jumlah</TableHead>
              </TableRow>
            </TableHeader>
            <TableBody>
              {rows.map((r, i) => (
                <TableRow key={i}>
                  <TableCell className="p-2 text-slate-700">{renderName ? renderName(r) : (r.name || '—')}</TableCell>
                  <TableCell className="p-2 text-right font-medium tabular-nums">{nf(r.total)}</TableCell>
                </TableRow>
              ))}
            </TableBody>
            <TableFooter>
              <TableRow>
                <TableCell className="p-2">Total</TableCell>
                <TableCell className="p-2 text-right tabular-nums">{nf(total)}</TableCell>
              </TableRow>
            </TableFooter>
          </Table>
        </div>
      )}
    </div>
  )
}

export default function RekapPage() {
  const user = getStoredUser()
  const isAdmin = user?.role === 'admin'
  const today = new Date().toISOString().slice(0, 10)

  const [period, setPeriod] = useState({ rekapFrom: today, rekapTo: today })
  const from = period.rekapFrom
  const to = period.rekapTo
  const [sendingTg, setSendingTg] = useState(false)

  // Kirim laporan ke grup Telegram. type 'daily' = 5 file rekap harian (tanggal
  // terpilih); type 'weekly' = Rekap Semua minggu ini/lalu. Hanya admin.
  const kirimTelegram = async ({ type = 'daily', week, confirmMsg } = {}) => {
    if (sendingTg) return
    if (confirmMsg && !window.confirm(confirmMsg)) return
    setSendingTg(true)
    try {
      const body = type === 'weekly' ? { type: 'weekly', week } : { type: 'daily', date: from }
      await api.post('/reports-rekap/telegram', body)
      notify('Laporan terkirim ke grup Telegram.', 'success')
    } catch (e) {
      notify(e?.response?.data?.message || e.message || 'Gagal mengirim ke Telegram.', 'error')
    } finally {
      setSendingTg(false)
    }
  }

  const suffix = from === to ? from : `${from}-sd-${to}`
  const exportRingkas = () => downloadFile(`/reports-rekap/pdf?from=${from}&to=${to}`, `rekap-${suffix}.pdf`).catch((e) => notify(e.message || 'Gagal mengunduh ringkasan.', 'error'))
  const exportDetail = () => downloadFile(`/aktivitas/export?from=${from}&to=${to}&all=1`, `aktivitas-${suffix}.xlsx`).catch((e) => notify(e.message || 'Gagal mengunduh detail.', 'error'))
  // PDF gabungan seluruh kategori (semua section dalam satu file).
  const previewSemua = () => openPdfPreview(`/reports-rekap/semua/preview?from=${from}&to=${to}`).catch((e) => notify(e.message || 'Gagal memuat pratinjau.', 'error'))
  const exportSemua = () => downloadFile(`/reports-rekap/semua/pdf?from=${from}&to=${to}`, `rekap-semua-${suffix}.pdf`).catch((e) => notify(e.message || 'Gagal mengunduh PDF gabungan.', 'error'))

  const { data, loading } = useCachedData(
    `rekap:summary:${from}:${to}:${user?.role || ''}`,
    () => api.get('/stats/summary', { params: { from, to } }).then((r) => r.data),
  )

  const violations = data?.total_violations || 0
  const totalItems = data?.total_items || 0
  const pct = totalItems ? Math.round((violations / totalItems) * 100) : 0

  return (
    <div className="space-y-5">
      <div className="flex flex-col md:flex-row md:items-start gap-3 md:justify-between">
        <div>
          <h1 className="text-xl font-bold">Rekap</h1>
          <p className="text-sm text-slate-500">Ringkasan angka dan seluruh laporan per periode dalam satu halaman.</p>
        </div>
        <div className="flex items-center gap-2">
          {isAdmin && (
            <ActionGroup label={sendingTg ? 'Mengirim…' : 'Kirim ke Telegram'} icon="✈️" items={[
              { label: 'Rekap Harian (tanggal terpilih)', icon: '📄', onClick: () => kirimTelegram({ type: 'daily', confirmMsg: `Kirim laporan harian tanggal ${from} ke grup Telegram?` }) },
              { label: 'Rekap Mingguan — Minggu Ini', icon: '📅', onClick: () => kirimTelegram({ type: 'weekly', week: 'this', confirmMsg: 'Kirim Rekap Semua MINGGU INI (Senin–hari ini) ke grup Telegram?' }) },
              { label: 'Rekap Mingguan — Minggu Lalu', icon: '🗓️', onClick: () => kirimTelegram({ type: 'weekly', week: 'last', confirmMsg: 'Kirim Rekap Semua MINGGU LALU (Senin–Minggu) ke grup Telegram?' }) },
            ]} />
          )}
          <ActionGroup label="Export" icon="⬇️" items={[
            { label: 'Pratinjau Semua (PDF Gabungan)', icon: '👁️', onClick: previewSemua },
            { label: 'Unduh Semua (PDF Gabungan)', icon: '📚', onClick: exportSemua },
            { label: 'Ringkas (PDF rekap)', icon: '📋', onClick: exportRingkas },
            { label: 'Detail (Excel)', icon: '🧾', onClick: exportDetail },
          ]} />
        </div>
      </div>

      <PeriodFilter onChange={setPeriod} />

      {/* Kartu total utama */}
      <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
        {loading ? (
          Array.from({ length: 4 }).map((_, i) => <StatCardSkeleton key={i} />)
        ) : (
          <>
            <StatCard label="Total Laporan" value={nf(data?.total_reports)} icon="📄" tone="blue" />
            <StatCard label="Total Pemohon" value={nf(totalItems)} icon="📋" tone="violet" />
            <StatCard label="Total Pelanggaran" value={nf(violations)} icon="⚠️" tone="red" />
            <StatCard label="Persentase Pelanggaran" value={`${pct}%`} icon="🎯" tone="amber" />
          </>
        )}
      </div>

      {/* Tabel agregat ringkas */}
      {loading ? (
        <div className="grid grid-cols-1 lg:grid-cols-2 gap-4">
          {Array.from({ length: 2 }).map((_, i) => <Skeleton key={i} className="h-48 w-full rounded-xl" />)}
        </div>
      ) : (
        <>
          <div className="grid grid-cols-1 lg:grid-cols-2 gap-4">
            <CountTable
              title="Rekap per Kategori"
              label="Kategori"
              rows={data?.by_category || []}
              renderName={(r) => (
                <span className="pill" style={{ background: (r.category?.color || '#e2e8f0') + '22', color: r.category?.color || '#475569' }}>
                  {r.category?.name || '—'}
                </span>
              )}
            />
            <CountTable title="Rekap per Unit (Bidang)" label="Unit / Bidang" rows={data?.by_bidang || []} />
          </div>

          {(data?.by_sub_bidang?.length > 0) && (
            <CountTable title="Rekap per Sub Bidang" label="Sub Bidang" rows={data.by_sub_bidang} />
          )}
        </>
      )}

      {/* Semua laporan ditumpuk, berbagi satu filter periode di atas. Klinik Investasi &
          SPP Pusat sudah tercakup di Pengunjung MPP (Kehadiran), jadi Klinik tidak
          ditampilkan terpisah dan section SPP mengecualikan SPP Pusat — hindari dobel.
          Urutan: Pengunjung MPP → SPP (tanpa Pusat) → Online → Verifikasi → Penanaman. */}
      <div className="pt-2 border-t border-slate-200" />
      <KehadiranSection from={from} to={to} />
      <PengunjungSppSection from={from} to={to} excludeSub={['SPP Pusat']}
        subtitle="Tidak termasuk SPP Pusat (sudah dihitung di Pengunjung MPP)." />
      <DailyCountSection
        from={from} to={to}
        title="Pengunjung Online MPP" base="/reports-rekap/pengunjung-online"
        fileBase="pengunjung-online" cacheKey="pengunjung-online"
        caption="Daftar Jumlah Pengunjung Online MPP"
        emptyText="Tidak ada data pengunjung online MPP pada periode ini."
      />
      <VerifikasiTeknisSection from={from} to={to} />
      <PenanamanModalSection from={from} to={to} />
    </div>
  )
}
