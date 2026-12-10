import { useCallback, useEffect, useState } from 'react'
import { Link, useSearchParams } from 'react-router-dom'
import { Package, Wrench, PackageSearch, Hand, ChevronRight, ClipboardList, Info } from 'lucide-react'
import { cn } from '@/lib/utils'
import { barangApi, errorMessage, isUnavailable } from '@/api/barang'
import {
  ItemThumb, ItemPlace, ConditionBadge, RequestStatusBadge, UnavailableBanner, EmptyState,
  ListSkeleton, RequestCard, requestStage,
} from '@/components/barang/shared'
import { ClaimDialog, ReportDamageDialog, ReleaseDialog } from '@/components/barang/dialogs'

function SummaryCard({ icon: Icon, label, value, tone, onClick }) {
  return (
    <button type="button" onClick={onClick}
      className="card flex w-full items-center gap-3 p-4 text-left transition hover:shadow-md active:scale-[.99]">
      <span className={cn('grid h-11 w-11 shrink-0 place-items-center rounded-xl', tone)}>
        <Icon className="h-6 w-6" strokeWidth={1.8} />
      </span>
      <span className="min-w-0">
        <span className="block text-2xl font-extrabold leading-none text-slate-800">{value ?? '–'}</span>
        <span className="mt-1 block text-sm leading-snug text-slate-600">{label}</span>
      </span>
    </button>
  )
}

function MyItemCard({ item, onReport, onRelease }) {
  return (
    <div className="card overflow-hidden">
      <Link to={`/barang/${item.id}`} className="flex gap-3 p-4 hover:bg-slate-50/70">
        <ItemThumb item={item} />
        <div className="min-w-0 flex-1 space-y-1">
          <div className="flex items-start justify-between gap-2">
            <div className="font-semibold leading-snug text-slate-800">{item.name}</div>
            <ChevronRight className="mt-0.5 h-5 w-5 shrink-0 text-slate-300" />
          </div>
          <div className="text-sm text-slate-600">{item.brand || '—'}</div>
          <div className="break-all font-mono text-[11px] text-slate-400">No. register {item.register_number}</div>
          <ItemPlace item={item} />
          <div className="flex flex-wrap gap-1.5 pt-1">
            <ConditionBadge condition={item.condition} />
            {item.open_request && <RequestStatusBadge status={item.open_request.status} prefix="Perbaikan: " />}
          </div>
        </div>
      </Link>
      <div className="grid grid-cols-2 border-t border-slate-100">
        {item.open_request ? (
          <Link to={`/barang/${item.id}`} className="flex h-12 items-center justify-center gap-2 text-sm font-semibold text-slate-500 hover:bg-slate-50">
            <Wrench className="h-4 w-4" /> Sudah dilaporkan
          </Link>
        ) : (
          <button type="button" onClick={() => onReport(item)}
            className="flex h-12 items-center justify-center gap-2 text-sm font-semibold text-brand-700 hover:bg-brand-50">
            <Wrench className="h-4 w-4" /> Lapor Kerusakan
          </button>
        )}
        <button type="button" onClick={() => onRelease(item)}
          className="flex h-12 items-center justify-center gap-2 border-l border-slate-100 text-sm font-semibold text-slate-600 hover:bg-slate-50">
          <Hand className="h-4 w-4" /> Bukan lagi saya
        </button>
      </div>
    </div>
  )
}

export default function BarangSayaPage() {
  const [params, setParams] = useSearchParams()
  const tab = params.get('tab') === 'perbaikan' ? 'perbaikan' : 'barang'
  const setTab = (t) => setParams(t === 'barang' ? {} : { tab: t }, { replace: true })

  const [summary, setSummary] = useState(null)
  const [items, setItems] = useState(null)
  const [requests, setRequests] = useState(null)
  const [locations, setLocations] = useState([])
  const [unavailable, setUnavailable] = useState(false)
  const [blocked, setBlocked] = useState('') // mis. akun tanpa NIP (422)

  const [claimOpen, setClaimOpen] = useState(false)
  const [reportItem, setReportItem] = useState(null)
  const [releaseItem, setReleaseItem] = useState(null)

  const load = useCallback(async () => {
    setUnavailable(false); setBlocked('')
    const results = await Promise.allSettled([
      barangApi.summary(), barangApi.myItems(), barangApi.requests(), barangApi.locations(),
    ])
    const failed = results.filter((r) => r.status === 'rejected').map((r) => r.reason)
    if (failed.some(isUnavailable)) setUnavailable(true)
    const blockedErr = failed.find((e) => e?.response?.status === 422)
    if (blockedErr) setBlocked(errorMessage(blockedErr))
    const [s, i, r, l] = results
    setSummary(s.status === 'fulfilled' ? s.value : null)
    setItems(i.status === 'fulfilled' ? i.value : [])
    setRequests(r.status === 'fulfilled' ? r.value : [])
    if (l.status === 'fulfilled') setLocations(l.value)
  }, [])

  useEffect(() => { load() }, [load])

  const loading = items === null
  const openCount = summary?.open_requests ?? requests?.filter((q) => [1, 2].includes(requestStage(q.status))).length

  return (
    <div className="mx-auto max-w-3xl space-y-5 pb-24">
      <div className="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
          <div className="eyebrow">Inventaris Kantor</div>
          <h1 className="page-title mt-1">Tanggung Jawab Barang</h1>
          <p className="page-sub mt-0.5">Barang milik kantor yang menjadi tanggung jawab Anda. Laporkan di sini bila ada yang rusak.</p>
        </div>
        <button type="button" onClick={() => setClaimOpen(true)} disabled={unavailable || !!blocked}
          className="btn-primary h-12 px-6 text-base shadow-md">
          <PackageSearch className="h-5 w-5" /> Tambah Barang
        </button>
      </div>

      {blocked && (
        <div className="card flex items-start gap-3 border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
          <Info className="mt-0.5 h-5 w-5 shrink-0 text-amber-600" /> <span>{blocked}</span>
        </div>
      )}
      {unavailable && !blocked && <UnavailableBanner onRetry={load} />}

      {!blocked && (
        <div className="grid grid-cols-1 gap-3 sm:grid-cols-3">
          <SummaryCard icon={Package} label="Barang tanggung jawab saya" value={summary?.my_items ?? items?.length}
            tone="bg-gold-50 text-gold-700" onClick={() => setTab('barang')} />
          <SummaryCard icon={Wrench} label="Perbaikan sedang berjalan" value={openCount}
            tone="bg-sky-50 text-sky-700" onClick={() => setTab('perbaikan')} />
          <SummaryCard icon={PackageSearch} label="Barang kantor belum ada penanggung jawabnya" value={summary?.unclaimed_items}
            tone="bg-emerald-50 text-emerald-700" onClick={() => setClaimOpen(true)} />
        </div>
      )}

      <div role="tablist" className="grid grid-cols-2 rounded-xl bg-white p-1 ring-1 ring-[#e7ddc9]">
        {[
          { key: 'barang', label: 'Tanggung jawab saya', icon: Package },
          { key: 'perbaikan', label: 'Permintaan perbaikan', icon: ClipboardList },
        ].map((t) => (
          <button key={t.key} type="button" role="tab" aria-selected={tab === t.key} onClick={() => setTab(t.key)}
            className={cn('flex h-11 items-center justify-center gap-2 rounded-lg px-2 text-sm font-semibold transition',
              tab === t.key ? 'bg-merah-emas text-white shadow-sm' : 'text-slate-600 hover:bg-slate-50')}>
            <t.icon className="hidden h-4 w-4 sm:block" /> {t.label}
          </button>
        ))}
      </div>

      {tab === 'barang' ? (
        loading ? <ListSkeleton /> : items.length ? (
          <div className="space-y-3">
            {items.map((it) => (
              <MyItemCard key={it.id} item={it} onReport={setReportItem} onRelease={setReleaseItem} />
            ))}
          </div>
        ) : !unavailable && !blocked && (
          <EmptyState title="Belum ada barang yang menjadi tanggung jawab Anda"
            action={<button type="button" onClick={() => setClaimOpen(true)} className="btn-primary h-12 px-6"><PackageSearch className="h-5 w-5" /> Tambah Barang</button>}>
            Apakah Anda memakai laptop, komputer, printer, atau barang kantor lain setiap hari?
            Tekan <b>Tambah Barang</b>, cari barangnya, lalu catat Anda sebagai penanggung jawabnya.
            Barangnya tetap milik kantor. Setelah itu Anda bisa melaporkan kerusakan langsung dari sini.
          </EmptyState>
        )
      ) : (
        requests === null ? <ListSkeleton rows={2} /> : requests.length ? (
          <div className="space-y-3">
            {requests.map((r) => <RequestCard key={r.id} req={r} />)}
          </div>
        ) : !unavailable && !blocked && (
          <EmptyState icon={Wrench} title="Belum ada permintaan perbaikan">
            Bila ada barang tanggung jawab Anda yang rusak, buka tab <b>Tanggung jawab saya</b> lalu tekan
            <b> Lapor Kerusakan</b> pada barang tersebut. Perkembangannya akan muncul di sini.
          </EmptyState>
        )
      )}

      <ClaimDialog open={claimOpen} onClose={() => setClaimOpen(false)} locations={locations} onDone={load} />
      <ReportDamageDialog item={reportItem} open={!!reportItem} onClose={() => setReportItem(null)}
        onDone={() => { load(); setTab('perbaikan') }} />
      <ReleaseDialog item={releaseItem} open={!!releaseItem} onClose={() => setReleaseItem(null)} onDone={load} />
    </div>
  )
}
