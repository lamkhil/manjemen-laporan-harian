import { api } from '../../api/client'
import { getStoredUser } from '../../api/auth'
import { useCachedData } from '../../lib/useCachedData'
import Skeleton from '../Skeleton'
import { SectionHeader, nf } from './sectionUtils'

/**
 * Tabel pengunjung harian generik (baris = jenis layanan/loket, kolom = tanggal
 * dengan nama hari, Total bila >1 hari). Dipakai Online MPP & Klinik Investasi.
 */
export default function DailyCountSection({ from, to, title, base, fileBase, cacheKey, caption, emptyText }) {
  const user = getStoredUser()
  const { data, loading, refreshing } = useCachedData(
    `${cacheKey}:${from}:${to}:${user?.role || ''}`,
    () => api.get(`${base}/data`, { params: { from, to } }).then((r) => r.data),
  )
  const days = data?.days || []
  const rows = data?.rows || []
  const colTotals = data?.col_totals || []
  const multiDay = days.length > 1

  return (
    <section className="space-y-3">
      <SectionHeader title={title} base={base} from={from} to={to} fileBase={fileBase} refreshing={refreshing} />
      {loading ? (
        <Skeleton className="h-48 w-full rounded-xl" />
      ) : rows.length === 0 ? (
        <div className="card p-6 text-center text-sm text-slate-500">{emptyText}</div>
      ) : (
        <div className="card overflow-hidden">
          <div className="px-3 py-2 bg-sky-50 border-b border-slate-200 font-semibold text-sm text-sky-900">
            {caption}<span className="font-normal text-slate-400"> · {data?.range_label}</span>
          </div>
          <div className="overflow-x-auto">
            <table className="text-sm border-collapse w-full">
              <thead className="text-xs">
                <tr className="bg-sky-50 text-sky-900">
                  <th rowSpan={2} className="border border-slate-200 px-2 py-1 w-10">No</th>
                  <th rowSpan={2} className="border border-slate-200 px-2 py-1 text-left min-w-[180px]">Jenis Pelayanan</th>
                  {days.map((d) => (
                    <th key={d.date} className="border border-slate-200 px-2 py-1 whitespace-nowrap">{d.dow}</th>
                  ))}
                  {multiDay && <th rowSpan={2} className="border border-slate-200 px-2 py-1 w-20">Total<br />Pengunjung</th>}
                </tr>
                <tr className="bg-slate-50 text-slate-700">
                  {days.map((d) => (
                    <th key={d.date} className="border border-slate-200 px-2 py-1 whitespace-nowrap font-semibold">{d.label}</th>
                  ))}
                </tr>
              </thead>
              <tbody>
                {rows.map((row) => (
                  <tr key={row.no} className="text-slate-700">
                    <td className="border border-slate-200 px-2 py-1 text-center text-slate-500">{row.no}</td>
                    <td className="border border-slate-200 px-2 py-1 text-left">{row.name}</td>
                    {row.cells.map((c, i) => (
                      <td key={i} className="border border-slate-200 px-2 py-1 text-center tabular-nums">{c}</td>
                    ))}
                    {multiDay && <td className="border border-slate-200 px-2 py-1 text-center tabular-nums font-semibold bg-slate-50">{row.total}</td>}
                  </tr>
                ))}
              </tbody>
              <tfoot>
                <tr className="bg-slate-100 font-bold text-slate-800">
                  <td className="border border-slate-300 px-2 py-1.5" />
                  <td className="border border-slate-300 px-2 py-1.5 text-left">Total Pengunjung</td>
                  {colTotals.map((c, i) => (
                    <td key={i} className="border border-slate-300 px-2 py-1.5 text-center tabular-nums">{nf(c)}</td>
                  ))}
                  {multiDay && <td className="border border-slate-300 px-2 py-1.5 text-center tabular-nums">{nf(data?.grand_total)}</td>}
                </tr>
              </tfoot>
            </table>
          </div>
        </div>
      )}
    </section>
  )
}
