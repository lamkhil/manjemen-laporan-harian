// Skeleton shimmer reusable. Kelas `.skeleton` (shimmer) didefinisikan di styles.css.

export default function Skeleton({ className = '' }) {
  return <div className={`skeleton ${className}`} />
}

/** Baris-baris skeleton untuk <tbody> tabel. Pakai di dalam <tbody>. */
export function TableSkeleton({ rows = 5, cols = 4 }) {
  return Array.from({ length: rows }).map((_, r) => (
    <tr key={r}>
      {Array.from({ length: cols }).map((_, c) => (
        <td key={c} className="px-4 py-3">
          <Skeleton className={`h-4 ${c === 0 ? 'w-24' : 'w-full max-w-[140px]'}`} />
        </td>
      ))}
    </tr>
  ))
}

/** Kartu statistik skeleton (grid). */
export function StatCardSkeleton() {
  return (
    <div className="card p-4 flex items-center justify-between">
      <div className="space-y-2">
        <Skeleton className="h-3 w-20" />
        <Skeleton className="h-6 w-12" />
      </div>
      <Skeleton className="h-10 w-10 rounded-full" />
    </div>
  )
}

/** Skeleton halaman detail (header + beberapa kartu relasi). */
export function DetailSkeleton() {
  return (
    <div className="space-y-5">
      <div className="space-y-2">
        <Skeleton className="h-4 w-24" />
        <Skeleton className="h-7 w-56" />
        <Skeleton className="h-4 w-80 max-w-full" />
      </div>
      {[0, 1].map((i) => (
        <div key={i} className="card overflow-hidden">
          <div className="px-4 py-3 border-b border-slate-100"><Skeleton className="h-5 w-40" /></div>
          <div className="p-4 space-y-3">
            {[0, 1, 2].map((j) => (
              <div key={j} className="flex items-center gap-3">
                <Skeleton className="h-4 w-40" />
                <Skeleton className="h-4 w-24" />
                <Skeleton className="h-4 flex-1 max-w-[120px]" />
              </div>
            ))}
          </div>
        </div>
      ))}
    </div>
  )
}

/** Kartu grafik skeleton. */
export function ChartCardSkeleton() {
  return (
    <div className="card p-4">
      <Skeleton className="h-4 w-40 mb-4" />
      <Skeleton className="h-[200px] w-full rounded-lg" />
    </div>
  )
}
