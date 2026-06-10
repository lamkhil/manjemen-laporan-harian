import { useState } from 'react'
import { Link } from 'react-router-dom'
import { api } from '../api/client'
import { getStoredUser } from '../api/auth'
import { downloadFile } from '../api/download'
import { useCachedData } from '../lib/useCachedData'
import { notify } from '../lib/toast'
import Skeleton, { StatCardSkeleton } from '../components/Skeleton'
import ActionGroup from '../components/ActionGroup'
import PeriodFilter from '../components/PeriodFilter'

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
          <table className="w-full text-sm">
            <thead className="bg-slate-50 text-slate-600 text-xs">
              <tr>
                <th className="p-2 text-left">{label}</th>
                <th className="p-2 text-right w-28">Jumlah</th>
              </tr>
            </thead>
            <tbody>
              {rows.map((r, i) => (
                <tr key={i} className="border-t border-slate-100">
                  <td className="p-2 text-slate-700">{renderName ? renderName(r) : (r.name || '—')}</td>
                  <td className="p-2 text-right font-medium tabular-nums">{nf(r.total)}</td>
                </tr>
              ))}
            </tbody>
            <tfoot>
              <tr className="border-t-2 border-slate-200 bg-slate-50 font-semibold">
                <td className="p-2">Total</td>
                <td className="p-2 text-right tabular-nums">{nf(total)}</td>
              </tr>
            </tfoot>
          </table>
        </div>
      )}
    </div>
  )
}

// Corong perizinan: berkas masuk → perlu perbaikan → proses → selesai.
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
        <table className="w-full text-sm min-w-[560px]">
          <thead className="bg-slate-50 text-slate-600 text-xs">
            <tr>
              <th className="p-2 text-left">Jenis Layanan</th>
              <th className="p-2 text-center w-28">Berkas Masuk</th>
              <th className="p-2 text-center w-28">Perlu Perbaikan</th>
              <th className="p-2 text-center w-24">Proses</th>
              <th className="p-2 text-center w-24">Selesai</th>
            </tr>
          </thead>
          <tbody>
            {rows.map((r, i) => (
              <tr key={i} className="border-t border-slate-100">
                <td className="p-2 font-medium text-slate-700">{r.name}</td>
                <td className="p-2 text-center tabular-nums">{n(r.berkas_masuk)}</td>
                <td className="p-2 text-center text-amber-700 tabular-nums">{n(r.perlu_perbaikan)}</td>
                <td className="p-2 text-center text-blue-700 tabular-nums">{n(r.proses)}</td>
                <td className="p-2 text-center text-emerald-700 tabular-nums">{n(r.selesai)}</td>
              </tr>
            ))}
          </tbody>
          <tfoot>
            <tr className="border-t-2 border-slate-200 bg-slate-50 font-semibold">
              <td className="p-2">Total Keseluruhan</td>
              <td className="p-2 text-center tabular-nums">{tot.berkas_masuk}</td>
              <td className="p-2 text-center text-amber-700 tabular-nums">{tot.perlu_perbaikan}</td>
              <td className="p-2 text-center text-blue-700 tabular-nums">{tot.proses}</td>
              <td className="p-2 text-center text-emerald-700 tabular-nums">{tot.selesai}</td>
            </tr>
          </tfoot>
        </table>
      </div>
    </div>
  )
}

export default function RekapPage() {
  const user = getStoredUser()
  const today = new Date().toISOString().slice(0, 10)

  const [period, setPeriod] = useState({ rekapFrom: today, rekapTo: today })
  const from = period.rekapFrom
  const to = period.rekapTo

  const suffix = from === to ? from : `${from}-sd-${to}`
  const exportRingkas = () => downloadFile(`/reports-rekap/pdf?from=${from}&to=${to}`, `rekap-${suffix}.pdf`).catch((e) => notify(e.message || 'Gagal mengunduh ringkasan.', 'error'))
  const exportDetail = () => downloadFile(`/aktivitas/export?from=${from}&to=${to}`, `aktivitas-${suffix}.xlsx`).catch((e) => notify(e.message || 'Gagal mengunduh detail.', 'error'))

  const { data, loading, refreshing } = useCachedData(
    `rekap:summary:${from}:${to}:${user?.role || ''}`,
    () => api.get('/stats/summary', { params: { from, to } }).then((r) => r.data),
  )

  const { data: actResp, loading: actLoading } = useCachedData(
    `rekap:activities:${from}:${to}:${user?.role || ''}`,
    () => {
      const params = { per_page: 100, from, to }
      if (user?.role === 'admin') params.all = 1
      return api.get('/aktivitas', { params }).then((r) => r.data)
    },
  )
  const activities = actResp?.data || []
  const totalActivities = actResp?.total || activities.length

  const violations = data?.total_violations || 0
  const totalItems = data?.total_items || 0
  const pct = totalItems ? Math.round((violations / totalItems) * 100) : 0

  return (
    <div className="space-y-5">
      <div className="flex flex-col md:flex-row md:items-start gap-3 md:justify-between">
        <div>
          <div className="flex items-center gap-2">
            <h1 className="text-xl font-bold">Rekap Ringkas</h1>
            {refreshing && <span className="text-xs text-slate-400 animate-pulse">memperbarui…</span>}
          </div>
          <p className="text-sm text-slate-500">Ringkasan angka dan tabel rekap aktivitas per periode.</p>
        </div>
        <ActionGroup label="Export" icon="⬇️" items={[
          { label: 'Ringkas (PDF rekap)', icon: '📋', onClick: exportRingkas },
          { label: 'Detail (Excel)', icon: '🧾', onClick: exportDetail },
        ]} />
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

          {(data?.by_perizinan?.length > 0) && <PerizinanTable rows={data.by_perizinan} />}
        </>
      )}

      {/* Tabel rincian aktivitas (tanpa nama pelapor) */}
      <div className="card overflow-hidden">
        <div className="px-3 py-2 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
          <div className="font-semibold text-sm">Rincian Aktivitas</div>
          <Link to="/aktivitas" className="text-xs text-brand-600">Buka daftar lengkap →</Link>
        </div>
        {actLoading && (
          <div className="p-4 space-y-3">
            {Array.from({ length: 5 }).map((_, i) => (
              <div key={i} className="flex items-center gap-3">
                <Skeleton className="h-4 w-16" />
                <Skeleton className="h-4 w-12" />
                <Skeleton className="h-4 flex-1 max-w-[320px]" />
              </div>
            ))}
          </div>
        )}
        {!actLoading && activities.length === 0 && (
          <div className="p-6 text-center text-sm text-slate-500">Belum ada aktivitas pada periode ini.</div>
        )}
        {!actLoading && activities.length > 0 && (
          <>
            <div className="overflow-x-auto">
              <table className="w-full text-sm min-w-[820px]">
                <thead className="bg-slate-50 text-slate-600 text-xs">
                  <tr>
                    <th className="p-2 text-left w-20">Tanggal</th>
                    <th className="p-2 text-left w-14">Waktu</th>
                    <th className="p-2 text-left">Kategori</th>
                    <th className="p-2 text-left">Jenis Layanan</th>
                    <th className="p-2 text-left">Pemohon / Catatan</th>
                    <th className="p-2 text-right w-16">Jumlah</th>
                    <th className="p-2 text-left w-28">Loket</th>
                  </tr>
                </thead>
                <tbody>
                  {activities.map((it) => {
                    const isServ = !!it.category?.is_service
                    const d = (it.report?.report_date || '').slice(0, 10)
                    return (
                      <tr key={it.id} className="border-t border-slate-100 align-top">
                        <td className="p-2 text-slate-600 whitespace-nowrap">{d}</td>
                        <td className="p-2 text-slate-600 whitespace-nowrap">{(it.time || '').slice(0, 5) || '-'}</td>
                        <td className="p-2">
                          <span className="pill" style={{ background: (it.category?.color || '#e2e8f0') + '22', color: it.category?.color || '#475569' }}>
                            {it.category?.name}
                          </span>
                        </td>
                        <td className="p-2 text-xs text-slate-600">{it.jenis_layanan?.name || '-'}</td>
                        <td className="p-2 text-xs text-slate-600">
                          {isServ
                            ? <div className="font-medium text-slate-700">{it.applicant_name || it.purpose || '-'}{it.gender ? ` (${it.gender})` : ''}</div>
                            : (it.location && <div className="text-slate-500">📍 {it.location}</div>)}
                          {it.company && <div className="text-slate-500">{it.company}</div>}
                          {it.notes && <div className="whitespace-pre-line line-clamp-2 text-slate-500">{it.notes}</div>}
                          {it.complaint && <div className="text-slate-500"><b>Aduan:</b> {it.complaint}</div>}
                        </td>
                        <td className="p-2 text-right tabular-nums">{nf(it.jumlah || 1)}</td>
                        <td className="p-2 text-xs text-slate-500">{it.loket?.name || '-'}</td>
                      </tr>
                    )
                  })}
                </tbody>
              </table>
            </div>
            {totalActivities > activities.length && (
              <div className="px-3 py-2 border-t border-slate-100 text-xs text-slate-500">
                Menampilkan {nf(activities.length)} dari {nf(totalActivities)} aktivitas.{' '}
                <Link to="/aktivitas" className="text-brand-600">Lihat semua di halaman Aktivitas →</Link>
              </div>
            )}
          </>
        )}
      </div>
    </div>
  )
}
