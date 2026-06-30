import { api } from '../../api/client'
import { getStoredUser } from '../../api/auth'
import { useCachedData } from '../../lib/useCachedData'
import Skeleton from '../Skeleton'
import { SectionHeader, nf } from './sectionUtils'

const BASE = '/reports-rekap/pengunjung-spp'

function LocationTable({ loc, days }) {
  const multiDay = days.length > 1
  return (
    <div className="card overflow-hidden">
      <div className="px-3 py-2 bg-sky-50 border-b border-slate-200 font-semibold text-sm text-sky-900">
        Daftar Jumlah Pengunjung {loc.name}
      </div>
      <div className="overflow-x-auto">
        <table className="text-sm border-collapse w-full">
          <thead className="text-xs">
            <tr className="bg-slate-50 text-slate-700">
              <th className="border border-slate-200 px-2 py-1 w-10">No</th>
              <th className="border border-slate-200 px-2 py-1 text-left min-w-[180px]">Jenis Pelayanan</th>
              {days.map((d) => (
                <th key={d.date} className="border border-slate-200 px-2 py-1 whitespace-nowrap">{d.label}</th>
              ))}
              {multiDay && <th className="border border-slate-200 px-2 py-1 w-16">Total</th>}
            </tr>
          </thead>
          <tbody>
            {loc.rows.map((row) => (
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
              {loc.col_totals.map((c, i) => (
                <td key={i} className="border border-slate-300 px-2 py-1.5 text-center tabular-nums">{nf(c)}</td>
              ))}
              {multiDay && <td className="border border-slate-300 px-2 py-1.5 text-center tabular-nums">{nf(loc.total)}</td>}
            </tr>
          </tfoot>
        </table>
      </div>
    </div>
  )
}

export default function PengunjungSppSection({ from, to, excludeSub = [], title = 'Pengunjung SPP', subtitle }) {
  const user = getStoredUser()
  const { data, loading, refreshing } = useCachedData(
    `pengunjung-spp:${from}:${to}:${excludeSub.join(',')}:${user?.role || ''}`,
    () => api.get(`${BASE}/data`, { params: { from, to, exclude_sub: excludeSub } }).then((r) => r.data),
  )
  const days = data?.days || []
  const locations = data?.locations || []

  return (
    <section className="space-y-3">
      <SectionHeader title={title} subtitle={subtitle} base={BASE} from={from} to={to} fileBase="pengunjung-spp" refreshing={refreshing}
        extraParams={excludeSub.length ? { exclude_sub: excludeSub } : undefined} />
      {loading ? (
        <Skeleton className="h-48 w-full rounded-xl" />
      ) : locations.length === 0 ? (
        <div className="card p-6 text-center text-sm text-slate-500">Tidak ada data pengunjung SPP (loket) pada periode ini.</div>
      ) : (
        <div className="space-y-4">
          {locations.map((loc) => <LocationTable key={loc.name} loc={loc} days={days} />)}
        </div>
      )}
    </section>
  )
}
