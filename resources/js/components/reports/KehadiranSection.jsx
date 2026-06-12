import { api } from '../../api/client'
import { getStoredUser } from '../../api/auth'
import { useCachedData } from '../../lib/useCachedData'
import Skeleton from '../Skeleton'
import { SectionHeader, nf } from './sectionUtils'

const BASE = '/reports-rekap/kehadiran'

function FragmentRow({ row }) {
  return (
    <>
      <tr className="bg-slate-50 font-semibold text-slate-800">
        <td className="border border-slate-200 px-2 py-1 text-center text-slate-500">{row.no}</td>
        <td className="border border-slate-200 px-2 py-1 text-left">{row.name}</td>
        {row.cells.map((c, i) => (
          <td key={i} className="border border-slate-200 px-2 py-1 text-center tabular-nums">{c}</td>
        ))}
        <td className="border border-slate-200 px-2 py-1 text-center tabular-nums bg-slate-100">{row.total}</td>
      </tr>
      {row.children.map((child, ci) => (
        <tr key={ci} className="text-slate-600">
          <td className="border border-slate-200 px-2 py-1" />
          <td className="border border-slate-200 px-2 py-1 text-left pl-6">{child.name}</td>
          {child.cells.map((c, i) => (
            <td key={i} className="border border-slate-200 px-2 py-1 text-center tabular-nums">{c}</td>
          ))}
          <td className="border border-slate-200 px-2 py-1 text-center tabular-nums bg-slate-50">{child.total}</td>
        </tr>
      ))}
    </>
  )
}

export default function KehadiranSection({ from, to }) {
  const user = getStoredUser()
  const { data, loading, refreshing } = useCachedData(
    `kehadiran:${from}:${to}:${user?.role || ''}`,
    () => api.get(`${BASE}/data`, { params: { from, to } }).then((r) => r.data),
  )
  const days = data?.days || []
  const rows = data?.rows || []
  const colTotals = data?.col_totals || []

  return (
    <section className="space-y-3">
      <SectionHeader title="Kehadiran Pemohon di MPP" base={BASE} from={from} to={to} fileBase="kehadiran-pemohon" refreshing={refreshing} />
      {loading ? (
        <Skeleton className="h-48 w-full rounded-xl" />
      ) : rows.length === 0 ? (
        <div className="card p-6 text-center text-sm text-slate-500">Tidak ada data kehadiran pemohon pada periode ini.</div>
      ) : (
        <div className="card overflow-hidden">
          <div className="px-3 py-2 bg-slate-50 border-b border-slate-200 font-semibold text-sm">
            {data?.period_label} <span className="font-normal text-slate-400">· {data?.range_label}</span>
          </div>
          <div className="overflow-x-auto">
            <table className="text-sm border-collapse w-full">
              <thead className="text-xs">
                <tr className="bg-sky-50 text-sky-900">
                  <th rowSpan={2} className="border border-slate-200 px-2 py-1 w-10">No</th>
                  <th rowSpan={2} className="border border-slate-200 px-2 py-1 text-left min-w-[220px]">Jenis Pelayanan</th>
                  {days.map((d) => (
                    <th key={d.date} className="border border-slate-200 px-2 py-1 w-12">{d.dow}</th>
                  ))}
                  <th rowSpan={2} className="border border-slate-200 px-2 py-1 w-20">Total<br />Per Layanan</th>
                </tr>
                <tr className="bg-sky-50 text-sky-900">
                  {days.map((d) => (
                    <th key={d.date} className="border border-slate-200 px-2 py-1 font-semibold">{d.label}</th>
                  ))}
                </tr>
              </thead>
              <tbody>
                {rows.map((row) => <FragmentRow key={row.no} row={row} />)}
              </tbody>
              <tfoot>
                <tr className="bg-sky-900 text-white font-bold">
                  <td className="border border-slate-300 px-2 py-1.5" />
                  <td className="border border-slate-300 px-2 py-1.5 text-left">TOTAL KESELURUHAN</td>
                  {colTotals.map((c, i) => (
                    <td key={i} className="border border-slate-300 px-2 py-1.5 text-center tabular-nums">{nf(c)}</td>
                  ))}
                  <td className="border border-slate-300 px-2 py-1.5 text-center tabular-nums">{nf(data?.grand_total)}</td>
                </tr>
              </tfoot>
            </table>
          </div>
        </div>
      )}
    </section>
  )
}
