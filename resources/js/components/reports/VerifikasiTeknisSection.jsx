import { useState, useEffect } from 'react'
import { api } from '../../api/client'
import { getStoredUser } from '../../api/auth'
import { useCachedData } from '../../lib/useCachedData'
import Skeleton from '../Skeleton'
import { SectionHeader, n } from './sectionUtils'
import { Table, TableHeader, TableBody, TableFooter, TableRow, TableHead, TableCell } from '@/ui/table'

const BASE = '/reports-rekap/verifikasi-teknis'

const NUM_COLS = [
  { key: 'berkas_masuk', label: 'Berkas Masuk', cls: '' },
  { key: 'perlu_perbaikan', label: 'Perlu Perbaikan', cls: 'text-amber-700' },
  { key: 'proses', label: 'Proses', cls: 'text-blue-700' },
  { key: 'selesai', label: 'Selesai', cls: 'text-emerald-700' },
]
const STORAGE_KEY = 'vt-cols'
const DEFAULT_COLS = { berkas_masuk: true, perlu_perbaikan: false, proses: true, selesai: true, keterangan: false }

function FunnelTable({ caption, rows, cols, isTotal = false }) {
  const showKet = !isTotal && cols.keterangan
  const numCols = NUM_COLS.filter((c) => cols[c.key])
  const colCount = 1 + numCols.length + (showKet ? 1 : 0)
  const tot = {}
  numCols.forEach((c) => { tot[c.key] = (rows || []).reduce((a, r) => a + n(r[c.key]), 0) })

  return (
    <div className="card overflow-hidden">
      <div className={`px-3 py-2 border-b border-slate-200 font-semibold text-sm ${isTotal ? 'bg-sky-900 text-white' : 'bg-sky-50 text-sky-900'}`}>{caption}</div>
      <div className="overflow-x-auto">
        <Table>
          <TableHeader>
            <TableRow>
              <TableHead>Jenis Layanan</TableHead>
              {numCols.map((c) => <TableHead key={c.key} className="w-28 text-center">{c.label}</TableHead>)}
              {showKet && <TableHead>Keterangan</TableHead>}
            </TableRow>
          </TableHeader>
          <TableBody>
            {(rows || []).length === 0 ? (
              <TableRow><TableCell colSpan={colCount} className="p-3 text-center text-slate-400">Tidak ada data.</TableCell></TableRow>
            ) : rows.map((r, i) => (
              <TableRow key={i} className="align-top">
                <TableCell className="p-2 font-medium text-slate-700">{r.name}</TableCell>
                {numCols.map((c) => <TableCell key={c.key} className={`p-2 text-center tabular-nums ${c.cls}`}>{n(r[c.key])}</TableCell>)}
                {showKet && <TableCell className="p-2 text-xs text-slate-500 whitespace-pre-line">{r.keterangan || '-'}</TableCell>}
              </TableRow>
            ))}
          </TableBody>
          <TableFooter>
            <TableRow>
              <TableCell className="p-2">Jumlah</TableCell>
              {numCols.map((c) => <TableCell key={c.key} className={`p-2 text-center tabular-nums ${c.cls}`}>{tot[c.key]}</TableCell>)}
              {showKet && <TableCell className="p-2" />}
            </TableRow>
          </TableFooter>
        </Table>
      </div>
    </div>
  )
}

export default function VerifikasiTeknisSection({ from, to }) {
  const user = getStoredUser()
  const [cols, setCols] = useState(() => {
    try { const s = sessionStorage.getItem(STORAGE_KEY); return s ? { ...DEFAULT_COLS, ...JSON.parse(s) } : DEFAULT_COLS } catch { return DEFAULT_COLS }
  })
  useEffect(() => { try { sessionStorage.setItem(STORAGE_KEY, JSON.stringify(cols)) } catch { /* abaikan */ } }, [cols])
  const toggle = (key) => setCols((c) => ({ ...c, [key]: !c[key] }))

  const { data, loading, refreshing } = useCachedData(
    `verifikasi-teknis:${from}:${to}:${user?.role || ''}`,
    () => api.get(`${BASE}/data`, { params: { from, to } }).then((r) => r.data),
  )
  const days = data?.days || []
  const totalRows = data?.total_rows || []
  const showTotal = days.length > 1
  const COL_OPTS = [...NUM_COLS, { key: 'keterangan', label: 'Keterangan' }]

  return (
    <section className="space-y-3">
      <SectionHeader title="Rekap Verifikasi Teknis" subtitle="Perizinan: berkas masuk → proses → selesai." base={BASE} from={from} to={to} fileBase="verifikasi-teknis" refreshing={refreshing} cols={cols} />

      <div className="card p-3">
        <div className="flex flex-wrap items-center gap-x-4 gap-y-2">
          <span className="text-xs font-semibold text-slate-500 uppercase tracking-wider">Tampilkan kolom:</span>
          {COL_OPTS.map((c) => (
            <label key={c.key} className="flex items-center gap-1.5 text-sm text-slate-700 cursor-pointer select-none">
              <input type="checkbox" className="rounded border-slate-300 text-brand-600 focus:ring-brand-500" checked={!!cols[c.key]} onChange={() => toggle(c.key)} />
              {c.label}
            </label>
          ))}
        </div>
      </div>

      {loading ? (
        <Skeleton className="h-48 w-full rounded-xl" />
      ) : days.length === 0 ? (
        <div className="card p-6 text-center text-sm text-slate-500">Tidak ada data perizinan pada periode ini.</div>
      ) : (
        <div className="space-y-4">
          {days.map((day, i) => <FunnelTable key={i} caption={day.label} rows={day.rows} cols={cols} />)}
          {showTotal && <FunnelTable caption={data?.total_label || 'Total'} rows={totalRows} cols={cols} isTotal />}
        </div>
      )}
    </section>
  )
}
