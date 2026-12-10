import { useCallback, useEffect, useState } from 'react'
import { Link, useNavigate, useParams } from 'react-router-dom'
import { ArrowLeft, Wrench, Hand, PackageSearch, UserRound, History, Hammer } from 'lucide-react'
import { barangApi, errorMessage, isUnavailable } from '@/api/barang'
import {
  ItemThumb, ItemPlace, ConditionBadge, UnavailableBanner, EmptyState, RequestCard, formatDate,
} from '@/components/barang/shared'
import { ClaimDialog, ReportDamageDialog, ReleaseDialog } from '@/components/barang/dialogs'

function Section({ icon: Icon, title, children }) {
  return (
    <section className="card p-4">
      <h2 className="mb-3 flex items-center gap-2 text-base font-bold text-slate-800">
        <Icon className="h-5 w-5 text-gold-700" /> {title}
      </h2>
      {children}
    </section>
  )
}

function Timeline({ rows }) {
  return (
    <ol className="relative ml-2 space-y-4 border-l-2 border-slate-200 pl-5">
      {rows.map((r, i) => (
        <li key={i} className="relative">
          <span className={`absolute -left-[27px] top-1 h-3 w-3 rounded-full ring-4 ring-white ${r.current ? 'bg-brand-600' : 'bg-slate-300'}`} />
          {r.children}
        </li>
      ))}
    </ol>
  )
}

export default function BarangDetailPage() {
  const { id } = useParams()
  const navigate = useNavigate()
  const [item, setItem] = useState(null)
  const [error, setError] = useState(null)
  const [locations, setLocations] = useState([])
  const [reportOpen, setReportOpen] = useState(false)
  const [releaseOpen, setReleaseOpen] = useState(false)
  const [claimItem, setClaimItem] = useState(false)

  const load = useCallback(async () => {
    setError(null)
    try {
      setItem(await barangApi.item(id))
    } catch (err) {
      setError(err)
    }
  }, [id])

  useEffect(() => { load() }, [load])
  useEffect(() => { barangApi.locations().then(setLocations).catch(() => {}) }, [])

  const back = (
    <Link to="/barang" className="inline-flex h-11 items-center gap-2 text-sm font-semibold text-slate-600 hover:text-slate-900">
      <ArrowLeft className="h-5 w-5" /> Kembali ke Tanggung Jawab Barang
    </Link>
  )

  if (error) {
    return (
      <div className="mx-auto max-w-3xl space-y-4 pb-24">
        {back}
        {isUnavailable(error)
          ? <UnavailableBanner onRetry={load} />
          : <EmptyState title="Barang tidak dapat ditampilkan">{errorMessage(error, 'Barang tidak ditemukan.')}</EmptyState>}
      </div>
    )
  }

  if (!item) {
    return (
      <div className="mx-auto max-w-3xl space-y-4 pb-24">
        {back}
        <div className="card h-40 animate-pulse" />
        <div className="card h-32 animate-pulse" />
      </div>
    )
  }

  const holders = Array.isArray(item.holder_history) ? item.holder_history : []
  const maint = Array.isArray(item.maintenance_history) ? item.maintenance_history : []
  const requests = Array.isArray(item.requests) ? item.requests : []

  return (
    <div className="mx-auto max-w-3xl space-y-4 pb-24">
      {back}

      <div className="card p-4">
        <div className="flex gap-4">
          <ItemThumb item={item} className="h-20 w-20 sm:h-24 sm:w-24" />
          <div className="min-w-0 flex-1 space-y-1">
            <h1 className="text-xl font-extrabold leading-tight text-slate-800">{item.name}</h1>
            <div className="text-slate-600">{item.brand || '—'}</div>
            <div className="break-all font-mono text-[11px] text-slate-400">No. register {item.register_number}</div>
            {item.procurement_year && <div className="text-xs text-slate-500">Tahun pengadaan {item.procurement_year}</div>}
          </div>
        </div>
        <div className="mt-3 space-y-2">
          <ItemPlace item={item} />
          <div className="flex flex-wrap gap-1.5"><ConditionBadge condition={item.condition} /></div>
          <div className="flex items-start gap-1.5 text-sm text-slate-600">
            <UserRound className="mt-0.5 h-4 w-4 shrink-0 text-slate-400" />
            {item.is_mine
              ? <span>Tanggung jawab <b>Anda</b>{item.holder?.since ? ` sejak ${formatDate(item.holder.since)}` : ''}</span>
              : item.holder
                ? <span>Penanggung jawab: <b>{item.holder.name}</b>{item.holder.unit ? ` (${item.holder.unit})` : ''}</span>
                : <span>Belum ada penanggung jawab</span>}
          </div>
        </div>

        <div className="mt-4 grid gap-2 sm:grid-cols-2">
          {item.is_mine ? (
            <>
              <button type="button" className="btn-primary h-12" disabled={!!item.open_request} onClick={() => setReportOpen(true)}>
                <Wrench className="h-5 w-5" /> {item.open_request ? 'Kerusakan sudah dilaporkan' : 'Lapor Kerusakan'}
              </button>
              <button type="button" className="btn-ghost h-12" onClick={() => setReleaseOpen(true)}>
                <Hand className="h-5 w-5" /> Bukan tanggung jawab saya lagi
              </button>
            </>
          ) : (
            <button type="button" className="btn-primary h-12 sm:col-span-2" onClick={() => setClaimItem(true)}>
              <PackageSearch className="h-5 w-5" /> Saya penanggung jawabnya
            </button>
          )}
        </div>
      </div>

      <Section icon={Wrench} title="Permintaan perbaikan">
        {requests.length ? (
          <div className="space-y-2">{requests.map((r) => <RequestCard key={r.id} req={r} showItem={false} />)}</div>
        ) : <p className="text-sm text-slate-500">Belum pernah ada permintaan perbaikan untuk barang ini.</p>}
      </Section>

      <Section icon={History} title="Riwayat penanggung jawab">
        {holders.length ? (
          <Timeline rows={holders.map((h) => ({
            current: !h.until,
            children: (
              <div>
                <div className="font-semibold text-slate-800">{h.name}{h.unit ? <span className="font-normal text-slate-500"> · {h.unit}</span> : null}</div>
                <div className="text-sm text-slate-500">
                  {formatDate(h.since)} — {h.until ? formatDate(h.until) : 'sekarang'}
                </div>
              </div>
            ),
          }))} />
        ) : <p className="text-sm text-slate-500">Belum ada catatan penanggung jawab.</p>}
      </Section>

      <Section icon={Hammer} title="Riwayat perawatan & perbaikan">
        {maint.length ? (
          <Timeline rows={maint.map((m) => ({
            children: (
              <div>
                <div className="text-xs text-slate-500">{formatDate(m.date)}{m.category ? ` · ${m.category}` : ''}</div>
                <div className="font-semibold text-slate-800">{m.title}</div>
                {m.description && <div className="text-sm text-slate-600">{m.description}</div>}
              </div>
            ),
          }))} />
        ) : <p className="text-sm text-slate-500">Belum ada catatan perawatan.</p>}
      </Section>

      <ReportDamageDialog item={item} open={reportOpen} onClose={() => setReportOpen(false)} onDone={load} />
      <ReleaseDialog item={item} open={releaseOpen} onClose={() => setReleaseOpen(false)}
        onDone={() => navigate('/barang', { replace: true })} />
      {/* Klaim dari halaman detail: ClaimDialog langsung membuka langkah konfirmasi untuk barang ini. */}
      <ClaimDialog open={claimItem} onClose={() => setClaimItem(false)} locations={locations} initialItem={item} onDone={load} />
    </div>
  )
}
