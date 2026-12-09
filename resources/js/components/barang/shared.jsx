import { Link } from 'react-router-dom'
import { Package, CloudOff, RefreshCw, MapPin } from 'lucide-react'
import { cn } from '@/lib/utils'

// Warna dari Sipeba memakai nama warna Filament (success/warning/danger/info/...).
const TONE = {
  success: 'bg-emerald-50 text-emerald-700 ring-emerald-200',
  warning: 'bg-amber-50 text-amber-800 ring-amber-200',
  danger: 'bg-red-50 text-red-700 ring-red-200',
  info: 'bg-sky-50 text-sky-700 ring-sky-200',
  primary: 'bg-sky-50 text-sky-700 ring-sky-200',
  gray: 'bg-slate-100 text-slate-600 ring-slate-200',
}

export function toneClass(color) {
  return TONE[color] || TONE.gray
}

export function Chip({ color, className, children }) {
  return (
    <span className={cn('inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset whitespace-nowrap', toneClass(color), className)}>
      {children}
    </span>
  )
}

export function ConditionBadge({ condition }) {
  if (!condition) return null
  return <Chip color={condition.color}>Kondisi: {condition.label || condition.value}</Chip>
}

/** Tahap permintaan perbaikan: 1 = terkirim, 2 = sedang dikerjakan, 3 = selesai, -1 = ditolak. */
export function requestStage(status) {
  const v = String(status?.value || '').toLowerCase()
  if (['rejected', 'cancelled', 'canceled', 'ditolak', 'batal'].includes(v) || status?.color === 'danger') return -1
  if (v === 'pending' || v === 'menunggu') return 1
  if (['done', 'completed', 'finished', 'resolved', 'selesai'].includes(v) || status?.color === 'success') return 3
  return 2
}

export function RequestStatusBadge({ status, prefix }) {
  if (!status) return null
  const stage = requestStage(status)
  const color = status.color || (stage === -1 ? 'danger' : stage === 3 ? 'success' : stage === 1 ? 'warning' : 'info')
  return <Chip color={color}>{prefix}{status.label || status.value}</Chip>
}

export function formatDate(value, withTime = false) {
  if (!value) return '—'
  const d = new Date(value.length === 10 ? `${value}T00:00:00` : value)
  if (Number.isNaN(d.getTime())) return value
  return d.toLocaleDateString('id-ID', {
    day: 'numeric', month: 'long', year: 'numeric',
    ...(withTime ? { hour: '2-digit', minute: '2-digit' } : {}),
  })
}

export function placeText(item) {
  return [item?.room?.name, item?.location?.name].filter(Boolean).join(' · ')
}

export function ItemThumb({ item, className }) {
  return item?.photo_url ? (
    <img src={item.photo_url} alt="" loading="lazy" className={cn('h-16 w-16 shrink-0 rounded-xl object-cover ring-1 ring-slate-200', className)} />
  ) : (
    <div className={cn('grid h-16 w-16 shrink-0 place-items-center rounded-xl bg-gold-50 text-gold-700 ring-1 ring-gold-200', className)}>
      <Package className="h-7 w-7" strokeWidth={1.6} />
    </div>
  )
}

export function ItemPlace({ item }) {
  const text = placeText(item)
  if (!text) return null
  return (
    <div className="flex items-start gap-1.5 text-sm text-slate-600">
      <MapPin className="mt-0.5 h-4 w-4 shrink-0 text-slate-400" />
      <span className="min-w-0">{text}</span>
    </div>
  )
}

export function UnavailableBanner({ onRetry, message }) {
  return (
    <div className="card flex flex-col gap-3 border-amber-200 bg-amber-50 p-4 sm:flex-row sm:items-center">
      <div className="flex items-start gap-3">
        <span className="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-amber-100 text-amber-700">
          <CloudOff className="h-5 w-5" />
        </span>
        <div>
          <div className="font-semibold text-amber-900">Data barang sedang tidak bisa dibuka</div>
          <p className="text-sm text-amber-800">
            {message || 'Sistem inventaris kantor sedang tidak dapat dihubungi.'} Ini bukan kesalahan Anda — silakan coba lagi beberapa saat lagi.
          </p>
        </div>
      </div>
      {onRetry && (
        <button type="button" onClick={onRetry} className="btn-ghost h-11 shrink-0 sm:ml-auto">
          <RefreshCw className="h-4 w-4" /> Coba lagi
        </button>
      )}
    </div>
  )
}

export function EmptyState({ icon: Icon = Package, title, children, action }) {
  return (
    <div className="card flex flex-col items-center px-6 py-10 text-center">
      <span className="grid h-14 w-14 place-items-center rounded-full bg-gold-50 text-gold-700 ring-1 ring-gold-200">
        <Icon className="h-7 w-7" strokeWidth={1.6} />
      </span>
      <div className="mt-3 text-base font-semibold text-slate-800">{title}</div>
      {children && <div className="mt-1 max-w-md text-sm text-slate-600">{children}</div>}
      {action && <div className="mt-4">{action}</div>}
    </div>
  )
}

export function ListSkeleton({ rows = 3 }) {
  return (
    <div className="space-y-3">
      {Array.from({ length: rows }).map((_, i) => (
        <div key={i} className="card flex gap-3 p-4">
          <div className="h-16 w-16 animate-pulse rounded-xl bg-slate-100" />
          <div className="flex-1 space-y-2">
            <div className="h-4 w-1/2 animate-pulse rounded bg-slate-100" />
            <div className="h-3 w-1/3 animate-pulse rounded bg-slate-100" />
            <div className="h-3 w-2/3 animate-pulse rounded bg-slate-100" />
          </div>
        </div>
      ))}
    </div>
  )
}

const STEPS = ['Terkirim', 'Sedang dikerjakan', 'Selesai']

export function RequestProgress({ status }) {
  const stage = requestStage(status)
  if (stage === -1) return null
  return (
    <ol className="flex items-center gap-1" aria-label="Tahap perbaikan">
      {STEPS.map((s, i) => (
        <li key={s} className="flex flex-1 flex-col gap-1">
          <span className={cn('h-1.5 rounded-full', i < stage ? (stage === 3 ? 'bg-emerald-500' : 'bg-brand-600') : 'bg-slate-200')} />
          <span className={cn('text-[11px]', i < stage ? 'font-semibold text-slate-700' : 'text-slate-400')}>{s}</span>
        </li>
      ))}
    </ol>
  )
}

export function RequestCard({ req, showItem = true }) {
  const last = Array.isArray(req.progress) && req.progress.length ? req.progress[req.progress.length - 1] : null
  const body = (
    <div className="space-y-2 p-4">
      <div className="flex items-start justify-between gap-2">
        <div className="min-w-0">
          <div className="font-semibold leading-snug text-slate-800">{req.title}</div>
          {showItem && req.item && (
            <div className="text-sm text-slate-600">{req.item.name}{req.item.brand ? ` · ${req.item.brand}` : ''}</div>
          )}
        </div>
        <RequestStatusBadge status={req.status} />
      </div>
      <RequestProgress status={req.status} />
      {req.reject_reason && (
        <div className="rounded-lg bg-red-50 p-2.5 text-sm text-red-700"><b>Alasan ditolak:</b> {req.reject_reason}</div>
      )}
      {last && (
        <div className="rounded-lg bg-slate-50 p-2.5 text-sm text-slate-600">
          <span className="font-semibold text-slate-700">Kabar terakhir ({formatDate(last.date)}):</span> {last.title}
          {last.description ? ` — ${last.description}` : ''}
        </div>
      )}
      <div className="text-xs text-slate-400">
        Dilaporkan {formatDate(req.created_at, true)}{req.priority?.label ? ` · ${req.priority.label}` : ''}
      </div>
    </div>
  )
  return showItem && req.item?.id
    ? <Link to={`/barang/${req.item.id}`} className="card block hover:shadow-md">{body}</Link>
    : <div className="rounded-xl border border-slate-200">{body}</div>
}
