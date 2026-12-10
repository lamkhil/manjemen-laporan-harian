import { useEffect, useMemo, useRef, useState } from 'react'
import { Camera, ImagePlus, Search, X, TriangleAlert, CheckCircle2, Loader2, UserRound } from 'lucide-react'
import Modal from '@/components/Modal'
import { notify } from '@/lib/toast'
import { cn } from '@/lib/utils'
import { barangApi, errorMessage, fieldErrors } from '@/api/barang'
import { ItemThumb, ItemPlace, ConditionBadge, formatDate } from './shared'

const MAX_PHOTO = 5 * 1024 * 1024

/**
 * Perkecil foto kamera HP (sering 4–10 MB) jadi JPEG ≤ 1920px sebelum diunggah.
 * Bila gagal (format tak didukung browser), file asli dipakai apa adanya.
 */
async function shrinkPhoto(file) {
  if (!file?.type?.startsWith('image/') || file.size <= 1.5 * 1024 * 1024) return file
  try {
    const bitmap = await createImageBitmap(file)
    const scale = Math.min(1, 1920 / Math.max(bitmap.width, bitmap.height))
    const canvas = document.createElement('canvas')
    canvas.width = Math.round(bitmap.width * scale)
    canvas.height = Math.round(bitmap.height * scale)
    canvas.getContext('2d').drawImage(bitmap, 0, 0, canvas.width, canvas.height)
    const blob = await new Promise((res) => canvas.toBlob(res, 'image/jpeg', 0.85))
    if (!blob || blob.size >= file.size) return file
    return new File([blob], (file.name || 'foto').replace(/\.\w+$/, '') + '.jpg', { type: 'image/jpeg' })
  } catch {
    return file
  }
}

function FieldError({ children }) {
  if (!children) return null
  return <p className="mt-1 text-sm text-red-600">{children}</p>
}

const URGENCY = [
  { value: 'low', label: 'Bisa menunggu', hint: 'Masih bisa dipakai, tidak mengganggu pekerjaan.' },
  { value: 'medium', label: 'Sedang', hint: 'Agak mengganggu pekerjaan sehari-hari.' },
  { value: 'high', label: 'Mendesak', hint: 'Tidak bisa dipakai sama sekali / menghambat pelayanan.' },
]

/* ------------------------------------------------------------------ */
/* Lapor Kerusakan                                                     */
/* ------------------------------------------------------------------ */

export function ReportDamageDialog({ item, open, onClose, onDone }) {
  const [title, setTitle] = useState('')
  const [reason, setReason] = useState('')
  const [priority, setPriority] = useState('medium')
  const [photo, setPhoto] = useState(null)
  const [preview, setPreview] = useState(null)
  const [errors, setErrors] = useState({})
  const [formError, setFormError] = useState('')
  const [saving, setSaving] = useState(false)
  const cameraRef = useRef(null)
  const galleryRef = useRef(null)

  useEffect(() => {
    if (open) {
      setTitle(''); setReason(''); setPriority('medium'); setPhoto(null)
      setErrors({}); setFormError(''); setSaving(false)
    }
  }, [open, item?.id])

  useEffect(() => {
    if (!photo) { setPreview(null); return }
    const url = URL.createObjectURL(photo)
    setPreview(url)
    return () => URL.revokeObjectURL(url)
  }, [photo])

  async function pickPhoto(file) {
    if (!file) return
    if (!file.type?.startsWith('image/')) {
      setErrors((e) => ({ ...e, photo: 'File harus berupa foto (JPG, PNG, atau WEBP).' }))
      return
    }
    const small = await shrinkPhoto(file)
    if (small.size > MAX_PHOTO) {
      setErrors((e) => ({ ...e, photo: 'Foto terlalu besar (maksimal 5 MB). Coba ambil ulang dengan resolusi lebih kecil.' }))
      return
    }
    setErrors((e) => ({ ...e, photo: undefined }))
    setPhoto(small)
  }

  async function submit(e) {
    e.preventDefault()
    const local = {}
    if (!title.trim()) local.title = 'Tulis singkat apa masalahnya.'
    if (!reason.trim()) local.reason = 'Ceritakan masalahnya agar petugas bisa menyiapkan perbaikan.'
    setErrors(local); setFormError('')
    if (Object.keys(local).length) return

    const fd = new FormData()
    fd.append('item_id', item.id)
    fd.append('title', title.trim())
    fd.append('reason', reason.trim())
    fd.append('priority', priority)
    if (photo) fd.append('photo', photo)

    setSaving(true)
    try {
      const created = await barangApi.createRequest(fd)
      notify('Laporan kerusakan terkirim. Petugas akan menindaklanjuti.')
      onDone?.(created)
      onClose()
    } catch (err) {
      setErrors(fieldErrors(err))
      setFormError(errorMessage(err, 'Laporan belum terkirim. Silakan coba lagi.'))
    } finally {
      setSaving(false)
    }
  }

  return (
    <Modal
      open={open}
      onClose={() => !saving && onClose()}
      title="Lapor Kerusakan"
      description="Beri tahu petugas barang apa yang bermasalah. Anda bisa memantau perkembangannya di halaman ini."
      size="md"
    >
      {item && (
        <form onSubmit={submit} className="space-y-5" id="lapor-kerusakan-form">
          <div className="flex items-center gap-3 rounded-xl bg-slate-50 p-3">
            <ItemThumb item={item} className="h-12 w-12" />
            <div className="min-w-0">
              <div className="truncate font-semibold text-slate-800">{item.name}</div>
              <div className="truncate text-sm text-slate-500">{item.brand || '—'}</div>
            </div>
          </div>

          {formError && (
            <div className="flex items-start gap-2 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700">
              <TriangleAlert className="mt-0.5 h-4 w-4 shrink-0" /> <span>{formError}</span>
            </div>
          )}

          <div>
            <label className="mb-1.5 block text-sm font-semibold text-slate-700" htmlFor="lk-title">Apa masalahnya? (singkat)</label>
            <input id="lk-title" className="input h-12 text-base" maxLength={120} value={title}
              onChange={(e) => setTitle(e.target.value)} placeholder="Contoh: Printer tidak mau menarik kertas" />
            <FieldError>{errors.title}</FieldError>
          </div>

          <div>
            <label className="mb-1.5 block text-sm font-semibold text-slate-700" htmlFor="lk-reason">Ceritakan masalahnya</label>
            <textarea id="lk-reason" className="input min-h-[110px] text-base" maxLength={2000} value={reason}
              onChange={(e) => setReason(e.target.value)}
              placeholder="Sejak kapan, apa yang terjadi, dan apa yang sudah dicoba." />
            <div className="mt-1 flex justify-between text-xs text-slate-400">
              <FieldError>{errors.reason}</FieldError>
              <span className="ml-auto">{reason.length}/2000</span>
            </div>
          </div>

          <fieldset>
            <legend className="mb-1.5 block text-sm font-semibold text-slate-700">Seberapa mendesak?</legend>
            <div className="grid gap-2 sm:grid-cols-3">
              {URGENCY.map((u) => (
                <label key={u.value}
                  className={cn('flex cursor-pointer flex-col rounded-xl border-2 p-3 transition-colors',
                    priority === u.value
                      ? u.value === 'high' ? 'border-red-500 bg-red-50' : 'border-brand-600 bg-brand-50'
                      : 'border-slate-200 hover:bg-slate-50')}>
                  <input type="radio" name="priority" value={u.value} className="sr-only"
                    checked={priority === u.value} onChange={() => setPriority(u.value)} />
                  <span className="font-semibold text-slate-800">{u.label}</span>
                  <span className="mt-0.5 text-xs text-slate-500">{u.hint}</span>
                </label>
              ))}
            </div>
            <FieldError>{errors.priority}</FieldError>
          </fieldset>

          <div>
            <div className="mb-1.5 text-sm font-semibold text-slate-700">Foto kerusakan <span className="font-normal text-slate-400">(boleh dilewati)</span></div>
            {preview ? (
              <div className="relative inline-block">
                <img src={preview} alt="Foto kerusakan" className="max-h-56 rounded-xl ring-1 ring-slate-200" />
                <button type="button" onClick={() => setPhoto(null)} aria-label="Hapus foto"
                  className="absolute right-2 top-2 grid h-9 w-9 place-items-center rounded-full bg-black/60 text-white">
                  <X className="h-5 w-5" />
                </button>
              </div>
            ) : (
              <div className="grid grid-cols-2 gap-2">
                <button type="button" onClick={() => cameraRef.current?.click()} className="btn-ghost h-12">
                  <Camera className="h-5 w-5" /> Ambil Foto
                </button>
                <button type="button" onClick={() => galleryRef.current?.click()} className="btn-ghost h-12">
                  <ImagePlus className="h-5 w-5" /> Pilih dari Galeri
                </button>
              </div>
            )}
            <input ref={cameraRef} type="file" accept="image/*" capture="environment" className="hidden"
              onChange={(e) => { pickPhoto(e.target.files?.[0]); e.target.value = '' }} />
            <input ref={galleryRef} type="file" accept="image/jpeg,image/png,image/webp" className="hidden"
              onChange={(e) => { pickPhoto(e.target.files?.[0]); e.target.value = '' }} />
            <FieldError>{errors.photo}</FieldError>
          </div>

          <div className="flex flex-col-reverse gap-2 border-t border-slate-100 pt-4 sm:flex-row sm:justify-end">
            <button type="button" className="btn-ghost h-12" onClick={onClose} disabled={saving}>Batal</button>
            <button type="submit" className="btn-primary h-12 px-6 text-base" disabled={saving}>
              {saving && <Loader2 className="h-5 w-5 animate-spin" />} Kirim Laporan
            </button>
          </div>
        </form>
      )}
    </Modal>
  )
}

/* ------------------------------------------------------------------ */
/* Bukan lagi saya (lepas barang)                                      */
/* ------------------------------------------------------------------ */

export function ReleaseDialog({ item, open, onClose, onDone }) {
  const [reason, setReason] = useState('')
  const [saving, setSaving] = useState(false)
  const [error, setError] = useState('')

  useEffect(() => { if (open) { setReason(''); setError(''); setSaving(false) } }, [open, item?.id])

  async function submit() {
    setSaving(true); setError('')
    try {
      await barangApi.release(item.id, reason.trim() ? { reason: reason.trim() } : {})
      notify('Anda tidak lagi tercatat sebagai penanggung jawab barang ini.')
      onDone?.()
      onClose()
    } catch (err) {
      setError(errorMessage(err, 'Belum berhasil. Silakan coba lagi.'))
    } finally {
      setSaving(false)
    }
  }

  return (
    <Modal open={open} onClose={() => !saving && onClose()} size="sm" title="Bukan lagi tanggung jawab Anda?"
      description="Anda tidak lagi tercatat sebagai penanggung jawab barang ini. Riwayatnya tetap tersimpan.">
      {item && (
        <div className="space-y-4">
          <div className="flex items-center gap-3 rounded-xl bg-slate-50 p-3">
            <ItemThumb item={item} className="h-12 w-12" />
            <div className="min-w-0">
              <div className="truncate font-semibold text-slate-800">{item.name}</div>
              <div className="truncate text-sm text-slate-500">{item.brand || '—'}</div>
            </div>
          </div>
          <div>
            <label htmlFor="rl-reason" className="mb-1.5 block text-sm font-semibold text-slate-700">
              Alasannya <span className="font-normal text-slate-400">(boleh dikosongkan)</span>
            </label>
            <textarea id="rl-reason" className="input min-h-[80px] text-base" maxLength={500} value={reason}
              onChange={(e) => setReason(e.target.value)}
              placeholder="Contoh: Sudah dikembalikan ke bagian umum / dipakai rekan lain." />
          </div>
          {error && <p className="text-sm text-red-600">{error}</p>}
          <div className="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            <button type="button" className="btn-ghost h-12" onClick={onClose} disabled={saving}>Batal</button>
            <button type="button" className="btn-danger h-12 px-6" onClick={submit} disabled={saving}>
              {saving && <Loader2 className="h-5 w-5 animate-spin" />} Ya, lepaskan
            </button>
          </div>
        </div>
      )}
    </Modal>
  )
}

/* ------------------------------------------------------------------ */
/* Klaim Barang                                                        */
/* ------------------------------------------------------------------ */

function HolderLine({ item }) {
  if (item.is_mine) {
    return <div className="flex items-center gap-1.5 text-sm font-medium text-emerald-700"><CheckCircle2 className="h-4 w-4" /> Sudah menjadi tanggung jawab Anda</div>
  }
  if (!item.holder) {
    return <div className="text-sm font-medium text-emerald-700">Belum ada penanggung jawab</div>
  }
  return (
    <div className="flex items-start gap-1.5 text-sm text-amber-800">
      <UserRound className="mt-0.5 h-4 w-4 shrink-0" />
      <span>Penanggung jawab saat ini: <b>{item.holder.name}</b>{item.holder.unit ? ` (${item.holder.unit})` : ''}</span>
    </div>
  )
}

export function ClaimDialog({ open, onClose, onDone, locations = [], initialItem = null }) {
  const [q, setQ] = useState('')
  const [locationId, setLocationId] = useState('')
  const [onlyUnclaimed, setOnlyUnclaimed] = useState(false)
  const [results, setResults] = useState([])
  const [meta, setMeta] = useState(null)
  const [loading, setLoading] = useState(false)
  const [error, setError] = useState('')
  const [picked, setPicked] = useState(null)
  const reqId = useRef(0)

  useEffect(() => {
    if (open) { setPicked(initialItem || null); setError('') }
  }, [open, initialItem])

  // Dibuka dari halaman detail barang: langsung ke langkah konfirmasi, tanpa mencari.
  const skipSearch = !!(open && initialItem && picked === initialItem)

  async function load(page = 1) {
    const id = ++reqId.current
    setLoading(true); setError('')
    try {
      const params = { page }
      if (q.trim()) params.q = q.trim()
      if (locationId) params.location_id = locationId
      if (onlyUnclaimed) params.unclaimed = 1
      const res = await barangApi.search(params)
      if (id !== reqId.current) return
      const rows = Array.isArray(res?.data) ? res.data : []
      setResults((prev) => (page === 1 ? rows : [...prev, ...rows]))
      setMeta(res?.meta || null)
    } catch (err) {
      if (id !== reqId.current) return
      setError(errorMessage(err, 'Pencarian gagal. Silakan coba lagi.'))
      if (page === 1) setResults([])
    } finally {
      if (id === reqId.current) setLoading(false)
    }
  }

  // Cari otomatis saat kata kunci/filter berubah (jeda 400 ms saat mengetik).
  useEffect(() => {
    if (!open || skipSearch) return
    const t = setTimeout(() => load(1), q ? 400 : 0)
    return () => clearTimeout(t)
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [open, q, locationId, onlyUnclaimed, skipSearch])

  const hasMore = meta && meta.current_page < meta.last_page

  return (
    <Modal open={open} onClose={onClose} size="lg"
      title={picked ? 'Pastikan barangnya benar' : 'Tambah Barang'}
      description={picked ? null : 'Cari barang kantor yang Anda pakai sehari-hari, lalu catat Anda sebagai penanggung jawabnya.'}>
      {picked ? (
        <ClaimConfirm item={picked} locations={locations} onBack={() => setPicked(null)}
          onDone={(it) => { onDone?.(it); onClose() }} />
      ) : (
        <div className="space-y-4">
          <div className="space-y-3">
            <div className="relative">
              <Search className="pointer-events-none absolute left-3 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-400" />
              <input type="search" autoFocus className="input h-12 pl-10 text-base" value={q} onChange={(e) => setQ(e.target.value)}
                placeholder="Ketik nama barang, merk, atau nomor register" aria-label="Cari barang" />
            </div>
            <div className="grid gap-2 sm:grid-cols-2">
              <select className="input h-12 text-base" value={locationId} onChange={(e) => setLocationId(e.target.value)} aria-label="Lokasi">
                <option value="">Semua lokasi</option>
                {locations.map((l) => <option key={l.id} value={l.id}>{l.name}</option>)}
              </select>
              <label className="flex h-12 cursor-pointer items-center gap-3 rounded-lg border border-slate-300 bg-white px-3 text-sm text-slate-700">
                <input type="checkbox" className="h-5 w-5 accent-brand-600" checked={onlyUnclaimed}
                  onChange={(e) => setOnlyUnclaimed(e.target.checked)} />
                Hanya yang belum ada penanggung jawabnya
              </label>
            </div>
          </div>

          {error && <p className="rounded-lg bg-red-50 p-3 text-sm text-red-700">{error}</p>}

          {meta?.total != null && !loading && (
            <div className="text-xs text-slate-500">{meta.total.toLocaleString('id-ID')} barang ditemukan</div>
          )}

          <div className="space-y-2">
            {results.map((it) => (
              <div key={it.id} className="rounded-xl border border-slate-200 p-3">
                <div className="flex gap-3">
                  <ItemThumb item={it} className="h-14 w-14" />
                  <div className="min-w-0 flex-1 space-y-1">
                    <div className="font-semibold leading-snug text-slate-800">{it.name}</div>
                    <div className="text-sm text-slate-600">{it.brand || '—'}</div>
                    <div className="break-all font-mono text-[11px] text-slate-400">No. register {it.register_number}</div>
                    <ItemPlace item={it} />
                    <HolderLine item={it} />
                  </div>
                </div>
                {!it.is_mine && (
                  <button type="button" onClick={() => setPicked(it)} className="btn-primary mt-3 h-11 w-full">
                    Pilih
                  </button>
                )}
              </div>
            ))}
          </div>

          {loading && (
            <div className="flex items-center justify-center gap-2 py-4 text-sm text-slate-500">
              <Loader2 className="h-4 w-4 animate-spin" /> Mencari…
            </div>
          )}

          {!loading && !error && results.length === 0 && (
            <div className="rounded-xl bg-slate-50 p-5 text-center text-sm text-slate-600">
              Barang tidak ditemukan. Coba kata kunci lain (mis. “laptop”, “printer”), atau lihat nomor register
              pada stiker/label di badan barang. Jika tetap tidak ada, hubungi pengurus barang.
            </div>
          )}

          {hasMore && !loading && (
            <button type="button" onClick={() => load(meta.current_page + 1)} className="btn-ghost h-11 w-full">
              Tampilkan lebih banyak
            </button>
          )}
        </div>
      )}
    </Modal>
  )
}

function ClaimConfirm({ item, locations, onBack, onDone }) {
  const rooms = useMemo(
    () => locations.find((l) => String(l.id) === String(item.location?.id))?.rooms || [],
    [locations, item]
  )
  const [roomId, setRoomId] = useState(item.room?.id ? String(item.room.id) : '')
  const [note, setNote] = useState('')
  const [saving, setSaving] = useState(false)
  const [error, setError] = useState('')

  async function submit() {
    setSaving(true); setError('')
    try {
      const body = {}
      if (roomId) body.room_id = Number(roomId)
      if (note.trim()) body.note = note.trim()
      const updated = await barangApi.claim(item.id, body)
      notify('Berhasil! Anda sekarang tercatat sebagai penanggung jawab barang ini.')
      onDone?.(updated)
    } catch (err) {
      setError(errorMessage(err, 'Belum berhasil. Silakan coba lagi.'))
    } finally {
      setSaving(false)
    }
  }

  return (
    <div className="space-y-4">
      <div className="flex gap-3 rounded-xl bg-slate-50 p-3">
        <ItemThumb item={item} />
        <div className="min-w-0 space-y-1">
          <div className="font-semibold text-slate-800">{item.name}</div>
          <div className="text-sm text-slate-600">{item.brand || '—'}</div>
          <div className="break-all font-mono text-[11px] text-slate-400">No. register {item.register_number}</div>
          <ConditionBadge condition={item.condition} />
        </div>
      </div>

      {item.holder && (
        <div className="flex items-start gap-3 rounded-xl border border-amber-300 bg-amber-50 p-3 text-sm text-amber-900">
          <TriangleAlert className="mt-0.5 h-5 w-5 shrink-0 text-amber-600" />
          <div>
            Penanggung jawab barang ini sekarang <b>{item.holder.name}</b>
            {item.holder.since ? ` sejak ${formatDate(item.holder.since)}` : ''}.
            Jika Anda lanjutkan, <b>tanggung jawabnya pindah ke Anda</b> dan {item.holder.name} tidak lagi
            tercatat sebagai penanggung jawab. Pastikan barang ini memang Anda yang pakai.
          </div>
        </div>
      )}

      {rooms.length > 0 && (
        <div>
          <label htmlFor="cl-room" className="mb-1.5 block text-sm font-semibold text-slate-700">
            Barang ini ada di ruangan mana? <span className="font-normal text-slate-400">(boleh dilewati)</span>
          </label>
          <select id="cl-room" className="input h-12 text-base" value={roomId} onChange={(e) => setRoomId(e.target.value)}>
            <option value="">Tidak tahu / biarkan seperti sekarang</option>
            {rooms.map((r) => <option key={r.id} value={r.id}>{r.name}</option>)}
          </select>
        </div>
      )}

      <div>
        <label htmlFor="cl-note" className="mb-1.5 block text-sm font-semibold text-slate-700">
          Catatan <span className="font-normal text-slate-400">(boleh dikosongkan)</span>
        </label>
        <textarea id="cl-note" className="input min-h-[70px] text-base" maxLength={500} value={note}
          onChange={(e) => setNote(e.target.value)} placeholder="Contoh: Dipakai di meja loket 3." />
      </div>

      {error && <p className="rounded-lg bg-red-50 p-3 text-sm text-red-700">{error}</p>}

      <div className="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
        <button type="button" className="btn-ghost h-12" onClick={onBack} disabled={saving}>Kembali</button>
        <button type="button" className="btn-primary h-12 px-6 text-base" onClick={submit} disabled={saving}>
          {saving && <Loader2 className="h-5 w-5 animate-spin" />} Ya, saya penanggung jawabnya
        </button>
      </div>
    </div>
  )
}
