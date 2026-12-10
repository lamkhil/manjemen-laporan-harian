import { useEffect, useState } from 'react'
import { Minus, Plus, Trash2, Warehouse, FileCheck2, Loader2, TriangleAlert, ChevronRight } from 'lucide-react'
import Modal from '@/components/Modal'
import { cn } from '@/lib/utils'
import { notify } from '@/lib/toast'
import { confirmDialog } from '@/lib/confirm'
import { Chip, formatDate } from '@/components/barang/shared'
import { mintaBarangApi, errorMessage } from '@/api/mintaBarang'

/* ------------------------------------------------------------------ */
/* Status permintaan                                                   */
/* ------------------------------------------------------------------ */

// Label & warna kanonis per status (Sipeba juga mengirim label/color; ini cadangan
// sekaligus penyeragam istilah di Laporan).
const STATUS = {
  pending: { label: 'Menunggu', color: 'warning' },
  approved: { label: 'Siap diambil', color: 'info' },
  fulfilled: { label: 'Sudah diserahkan', color: 'success' },
  rejected: { label: 'Ditolak', color: 'danger' },
  cancelled: { label: 'Dibatalkan', color: 'gray' },
}

function statusValue(status) {
  return String(status?.value || '').toLowerCase()
}

/** Tahap: 1 = menunggu, 2 = siap diambil, 3 = sudah diserahkan, -1 = ditolak/dibatalkan. */
export function stockStage(status) {
  const v = statusValue(status)
  if (v === 'rejected' || v === 'cancelled') return -1
  if (v === 'approved') return 2
  if (v === 'fulfilled') return 3
  return 1
}

export function isOpenRequest(req) {
  return [1, 2].includes(stockStage(req?.status))
}

export function StockStatusBadge({ status }) {
  if (!status) return null
  const known = STATUS[statusValue(status)]
  return <Chip color={known?.color || status.color}>{known?.label || status.label || status.value}</Chip>
}

const STEPS = ['Menunggu', 'Siap diambil', 'Sudah diserahkan']

export function StockProgress({ status }) {
  const stage = stockStage(status)
  if (stage === -1) return null
  return (
    <ol className="flex items-center gap-1" aria-label="Tahap permintaan">
      {STEPS.map((s, i) => (
        <li key={s} className="flex min-w-0 flex-1 flex-col gap-1">
          <span className={cn('h-1.5 rounded-full', i < stage ? (stage === 3 ? 'bg-emerald-500' : 'bg-brand-600') : 'bg-slate-200')} />
          <span className={cn('truncate text-[11px]', i < stage ? 'font-semibold text-slate-700' : 'text-slate-400')}>{s}</span>
        </li>
      ))}
    </ol>
  )
}

/** Kotak penjelasan sesuai status (siap diambil / ditolak / catatan pengurus / BAST). */
export function StatusNotes({ req }) {
  const v = statusValue(req.status)
  return (
    <>
      {v === 'approved' && (
        <div className="flex items-start gap-2 rounded-lg bg-sky-50 p-2.5 text-sm text-sky-800">
          <Warehouse className="mt-0.5 h-4 w-4 shrink-0" />
          <span><b>Siap diambil</b> — silakan ambil barangnya di gudang.</span>
        </div>
      )}
      {req.response_note && (
        <div className={cn('rounded-lg p-2.5 text-sm break-words',
          v === 'rejected' ? 'bg-red-50 text-red-700' : 'bg-slate-50 text-slate-600')}>
          <b>{v === 'rejected' ? 'Alasan ditolak:' : 'Catatan pengurus:'}</b> {req.response_note}
        </div>
      )}
      {req.bast_number && (
        <div className="flex items-start gap-2 rounded-lg bg-emerald-50 p-2.5 text-sm text-emerald-800">
          <FileCheck2 className="mt-0.5 h-4 w-4 shrink-0" />
          <span className="min-w-0 break-all">No. BAST <b>{req.bast_number}</b></span>
        </div>
      )}
    </>
  )
}

/* ------------------------------------------------------------------ */
/* Jumlah diminta vs disetujui                                         */
/* ------------------------------------------------------------------ */

function approvedState(line) {
  if (line.qty_approved == null) return null
  if (Number(line.qty_approved) === 0) return 'zero'
  if (Number(line.qty_approved) < Number(line.qty)) return 'reduced'
  return 'full'
}

export function LineQty({ line }) {
  const unit = line.item?.unit || ''
  const st = approvedState(line)
  return (
    <div className="flex flex-wrap items-center gap-x-3 gap-y-1 text-sm">
      <span className="text-slate-600">Diminta <b className="text-slate-800">{line.qty}</b> {unit}</span>
      {st && (
        <span className={cn('rounded-md px-1.5 py-0.5',
          st === 'zero' ? 'bg-red-50 font-semibold text-red-700'
            : st === 'reduced' ? 'bg-amber-50 font-semibold text-amber-800'
              : 'text-emerald-700')}>
          {st === 'zero' ? 'Tidak disetujui' : <>Disetujui <b>{line.qty_approved}</b> {unit}</>}
          {st === 'reduced' && ' (dikurangi)'}
        </span>
      )}
    </div>
  )
}

/* ------------------------------------------------------------------ */
/* Kartu daftar permintaan                                             */
/* ------------------------------------------------------------------ */

function linesSummary(lines = []) {
  const names = lines.slice(0, 3).map((l) => `${l.item?.name || 'Barang'} (${l.qty} ${l.item?.unit || ''})`.replace(' )', ')'))
  const rest = lines.length - names.length
  return names.join(', ') + (rest > 0 ? `, +${rest} lainnya` : '')
}

export function StockRequestCard({ req, highlight, onOpen }) {
  const reduced = req.lines?.some((l) => ['zero', 'reduced'].includes(approvedState(l)))
  return (
    <button type="button" onClick={() => onOpen(req)}
      className={cn('card block w-full text-left transition hover:shadow-md', highlight && 'ring-2 ring-emerald-400')}>
      <div className="space-y-2 p-4">
        <div className="flex items-start justify-between gap-2">
          <div className="min-w-0">
            <div className="font-semibold leading-snug text-slate-800">Permintaan #{req.id}</div>
            <div className="text-xs text-slate-400">{formatDate(req.created_at, true)}</div>
          </div>
          <div className="flex shrink-0 items-center gap-1">
            <StockStatusBadge status={req.status} />
            <ChevronRight className="h-5 w-5 text-slate-300" />
          </div>
        </div>
        <p className="break-words text-sm text-slate-600">{linesSummary(req.lines)}</p>
        {req.purpose && <p className="break-words text-xs text-slate-500">Keperluan: {req.purpose}</p>}
        <StockProgress status={req.status} />
        <StatusNotes req={req} />
        {reduced && stockStage(req.status) !== -1 && (
          <div className="text-xs font-semibold text-amber-700">Sebagian jumlah disesuaikan pengurus — buka untuk rinciannya.</div>
        )}
      </div>
    </button>
  )
}

/* ------------------------------------------------------------------ */
/* Detail permintaan                                                   */
/* ------------------------------------------------------------------ */

export function StockRequestDialog({ req: initial, open, onClose, onChanged }) {
  const [req, setReq] = useState(initial)
  const [cancelling, setCancelling] = useState(false)
  const [error, setError] = useState('')

  useEffect(() => {
    if (!open || !initial) return
    setReq(initial); setError('')
    let alive = true
    // Ambil versi terbaru (termasuk nama pengurus yang menangani).
    mintaBarangApi.request(initial.id).then((r) => { if (alive && r) setReq(r) }).catch(() => {})
    return () => { alive = false }
  }, [open, initial])

  async function cancel() {
    const ok = await confirmDialog({
      title: 'Batalkan permintaan ini?',
      message: 'Permintaan yang dibatalkan tidak akan diproses gudang. Anda bisa membuat permintaan baru kapan saja.',
      confirmText: 'Ya, batalkan',
      cancelText: 'Tidak',
      tone: 'danger',
    })
    if (!ok) return
    setCancelling(true); setError('')
    try {
      const updated = await mintaBarangApi.cancel(req.id)
      if (updated) setReq(updated)
      notify('Permintaan dibatalkan.')
      onChanged?.()
    } catch (err) {
      setError(errorMessage(err, 'Belum berhasil membatalkan. Silakan coba lagi.'))
      // 409: status sudah berubah di gudang — muat ulang agar tampilan sesuai.
      mintaBarangApi.request(req.id).then((r) => r && setReq(r)).catch(() => {})
      onChanged?.()
    } finally {
      setCancelling(false)
    }
  }

  return (
    <Modal open={open} onClose={() => !cancelling && onClose()} size="md"
      title={req ? `Permintaan #${req.id}` : 'Permintaan'}
      description={req ? `Dikirim ${formatDate(req.created_at, true)}` : null}>
      {req && (
        <div className="space-y-4">
          <div className="flex flex-wrap items-center gap-2">
            <StockStatusBadge status={req.status} />
            {req.handled_by && <span className="text-xs text-slate-500">Ditangani {req.handled_by}</span>}
          </div>
          <StockProgress status={req.status} />
          <StatusNotes req={req} />

          {req.purpose && (
            <div>
              <div className="mb-1 text-sm font-semibold text-slate-700">Keperluan</div>
              <p className="break-words text-sm text-slate-600">{req.purpose}</p>
            </div>
          )}

          <div>
            <div className="mb-1.5 text-sm font-semibold text-slate-700">Barang yang diminta</div>
            <ul className="divide-y divide-slate-100 rounded-xl border border-slate-200">
              {(req.lines || []).map((l, i) => (
                <li key={i} className="space-y-1 p-3">
                  <div className="break-words font-medium text-slate-800">{l.item?.name || 'Barang tidak lagi tersedia'}</div>
                  <LineQty line={l} />
                  {l.notes && <div className="break-words text-xs text-slate-500">Catatan: {l.notes}</div>}
                </li>
              ))}
            </ul>
          </div>

          {error && (
            <div className="flex items-start gap-2 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700">
              <TriangleAlert className="mt-0.5 h-4 w-4 shrink-0" /> <span>{error}</span>
            </div>
          )}

          <div className="flex flex-col-reverse gap-2 border-t border-slate-100 pt-4 sm:flex-row sm:justify-end">
            <button type="button" className="btn-ghost h-12" onClick={onClose} disabled={cancelling}>Tutup</button>
            {req.can_cancel && (
              <button type="button" className="btn-danger h-12 px-6" onClick={cancel} disabled={cancelling}>
                {cancelling && <Loader2 className="h-5 w-5 animate-spin" />} Batalkan Permintaan
              </button>
            )}
          </div>
        </div>
      )}
    </Modal>
  )
}

/* ------------------------------------------------------------------ */
/* Pengatur jumlah                                                     */
/* ------------------------------------------------------------------ */

export const MAX_QTY = 10000

export function maxQtyFor(item) {
  const stock = Number(item?.stock)
  return stock > 0 ? Math.min(stock, MAX_QTY) : MAX_QTY
}

export function QtyStepper({ value, max = MAX_QTY, onChange, onRemove, label }) {
  const [draft, setDraft] = useState(String(value))
  useEffect(() => { setDraft(String(value)) }, [value])

  function commit(raw) {
    const n = parseInt(raw, 10)
    if (Number.isNaN(n) || n < 1) { setDraft(String(value)); return }
    const clamped = Math.min(n, max)
    setDraft(String(clamped))
    if (clamped !== value) onChange(clamped)
  }

  return (
    <div className="inline-flex shrink-0 items-center overflow-hidden rounded-lg border border-slate-300 bg-white" role="group" aria-label={label}>
      <button type="button" className="grid h-10 w-10 place-items-center text-slate-600 hover:bg-slate-50"
        onClick={() => (value <= 1 ? onRemove?.() : onChange(value - 1))}
        aria-label={value <= 1 ? 'Hapus dari daftar' : 'Kurangi'}>
        {value <= 1 && onRemove ? <Trash2 className="h-4 w-4 text-red-600" /> : <Minus className="h-4 w-4" />}
      </button>
      <input type="text" inputMode="numeric" pattern="[0-9]*" aria-label="Jumlah"
        className="h-10 w-12 border-x border-slate-200 text-center text-base font-semibold text-slate-800 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-brand-100"
        value={draft}
        onChange={(e) => setDraft(e.target.value.replace(/\D/g, '').slice(0, 5))}
        onBlur={(e) => commit(e.target.value)}
        onKeyDown={(e) => { if (e.key === 'Enter') { e.preventDefault(); e.currentTarget.blur() } }} />
      <button type="button" className="grid h-10 w-10 place-items-center text-slate-600 hover:bg-slate-50 disabled:opacity-40"
        onClick={() => onChange(Math.min(value + 1, max))} disabled={value >= max} aria-label="Tambah">
        <Plus className="h-4 w-4" />
      </button>
    </div>
  )
}
