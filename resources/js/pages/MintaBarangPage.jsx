import { useCallback, useEffect, useRef, useState } from 'react'
import { createPortal } from 'react-dom'
import { useSearchParams } from 'react-router-dom'
import {
  ShoppingBasket, ClipboardList, Search, Loader2, Info, Plus, TriangleAlert, CheckCircle2, PackageOpen,
} from 'lucide-react'
import Modal from '@/components/Modal'
import { cn } from '@/lib/utils'
import { notify } from '@/lib/toast'
import { useSessionState } from '@/lib/useSessionState'
import { barangApi } from '@/api/barang'
import { mintaBarangApi, errorMessage, fieldErrors, isUnavailable } from '@/api/mintaBarang'
import { ItemThumb, Chip, UnavailableBanner, EmptyState, ListSkeleton } from '@/components/barang/shared'
import {
  StockRequestCard, StockRequestDialog, QtyStepper, maxQtyFor, isOpenRequest,
} from '@/components/mintaBarang/shared'

const MAX_LINES = 30

/* ------------------------------------------------------------------ */
/* Katalog                                                             */
/* ------------------------------------------------------------------ */

function StockLine({ item }) {
  if (!item.available || Number(item.stock) <= 0) return <Chip color="danger">Habis</Chip>
  return (
    <span className="text-sm text-slate-600">
      Stok <b className="text-slate-800">{Number(item.stock).toLocaleString('id-ID')}</b> {item.unit}
    </span>
  )
}

function CatalogCard({ item, qty, onAdd, onQty, onRemove, full }) {
  const out = !item.available || Number(item.stock) <= 0
  return (
    <div className={cn('card p-3', out && 'bg-slate-50/70')}>
      <div className="flex gap-3">
        <ItemThumb item={item} className={cn('h-14 w-14', out && 'opacity-60')} />
        <div className="min-w-0 flex-1">
          <div className="break-words font-semibold leading-snug text-slate-800">{item.name}</div>
          <div className="mt-0.5 break-words text-xs text-slate-500">
            {[item.category, item.unit && `per ${item.unit}`].filter(Boolean).join(' · ')}
          </div>
          {item.description && <div className="mt-0.5 line-clamp-2 break-words text-xs text-slate-400">{item.description}</div>}
        </div>
      </div>
      <div className="mt-2.5 flex items-center justify-between gap-2">
        <StockLine item={item} />
        {qty ? (
          <QtyStepper value={qty} max={maxQtyFor(item)} label={`Jumlah ${item.name}`}
            onChange={(n) => onQty(item.id, n)} onRemove={() => onRemove(item.id)} />
        ) : (
          <button type="button" onClick={() => onAdd(item)} disabled={out || full}
            className="btn-ghost h-10 shrink-0 px-4 font-semibold text-brand-700"
            title={out ? 'Stok habis' : full ? `Maksimal ${MAX_LINES} jenis barang` : undefined}>
            <Plus className="h-4 w-4" /> {out ? 'Habis' : 'Tambah'}
          </button>
        )}
      </div>
    </div>
  )
}

function Catalog({ cart, onAdd, onQty, onRemove, disabled }) {
  const [q, setQ] = useSessionState('minta-barang:q', '')
  const [categoryId, setCategoryId] = useSessionState('minta-barang:cat', '')
  const [onlyAvailable, setOnlyAvailable] = useSessionState('minta-barang:avail', false)
  const [categories, setCategories] = useState([])
  const [results, setResults] = useState(null)
  const [meta, setMeta] = useState(null)
  const [loading, setLoading] = useState(false)
  const [error, setError] = useState('')
  const reqId = useRef(0)

  useEffect(() => {
    if (disabled) return
    mintaBarangApi.categories().then(setCategories).catch(() => {})
  }, [disabled])

  async function load(page = 1) {
    const id = ++reqId.current
    setLoading(true); setError('')
    try {
      const params = { page }
      if (q.trim()) params.q = q.trim()
      if (categoryId) params.category_id = categoryId
      if (onlyAvailable) params.available = 1
      const res = await mintaBarangApi.items(params)
      if (id !== reqId.current) return
      const rows = Array.isArray(res?.data) ? res.data : []
      setResults((prev) => (page === 1 || !prev ? rows : [...prev, ...rows]))
      setMeta(res?.meta || null)
    } catch (err) {
      if (id !== reqId.current) return
      setError(errorMessage(err, 'Daftar barang gagal dimuat. Silakan coba lagi.'))
      if (page === 1) setResults([])
    } finally {
      if (id === reqId.current) setLoading(false)
    }
  }

  // Cari otomatis saat kata kunci/filter berubah (jeda 400 ms saat mengetik).
  useEffect(() => {
    if (disabled) return
    const t = setTimeout(() => load(1), q ? 400 : 0)
    return () => clearTimeout(t)
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [q, categoryId, onlyAvailable, disabled])

  if (disabled) return null

  const hasMore = meta && meta.current_page < meta.last_page
  const full = Object.keys(cart).length >= MAX_LINES

  return (
    <div className="space-y-3">
      <div className="space-y-2">
        <div className="relative">
          <Search className="pointer-events-none absolute left-3 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-400" />
          <input type="search" className="input h-12 pl-10 text-base" value={q} onChange={(e) => setQ(e.target.value)}
            placeholder="Cari barang, mis. kertas, tinta, map" aria-label="Cari barang" />
        </div>
        <div className="grid gap-2 sm:grid-cols-2">
          <select className="input h-12 text-base" value={categoryId} onChange={(e) => setCategoryId(e.target.value)} aria-label="Kategori">
            <option value="">Semua kategori</option>
            {categories.map((c) => <option key={c.id} value={c.id}>{c.name}</option>)}
          </select>
          <label className="flex h-12 cursor-pointer items-center gap-3 rounded-lg border border-slate-300 bg-white px-3 text-sm text-slate-700">
            <input type="checkbox" className="h-5 w-5 accent-brand-600" checked={onlyAvailable}
              onChange={(e) => setOnlyAvailable(e.target.checked)} />
            Hanya yang ada stoknya
          </label>
        </div>
      </div>

      {error && <p className="rounded-lg bg-red-50 p-3 text-sm text-red-700">{error}</p>}

      {meta?.total != null && !loading && (
        <div className="text-xs text-slate-500">{meta.total.toLocaleString('id-ID')} barang ditemukan</div>
      )}

      {results === null ? <ListSkeleton rows={3} /> : (
        <div className="grid gap-2 sm:grid-cols-2">
          {results.map((it) => (
            <CatalogCard key={it.id} item={it} qty={cart[it.id]?.qty} full={full}
              onAdd={onAdd} onQty={onQty} onRemove={onRemove} />
          ))}
        </div>
      )}

      {loading && (
        <div className="flex items-center justify-center gap-2 py-4 text-sm text-slate-500">
          <Loader2 className="h-4 w-4 animate-spin" /> Memuat…
        </div>
      )}

      {!loading && !error && results?.length === 0 && (
        <div className="rounded-xl bg-slate-50 p-5 text-center text-sm text-slate-600">
          {!q.trim() && !categoryId ? (
            <>Katalog gudang belum diisi oleh pengurus barang. Silakan coba lagi nanti, atau hubungi pengurus barang
            bila Anda membutuhkan sesuatu sekarang.</>
          ) : (
            <>Barang tidak ditemukan. Coba kata kunci lain atau pilih “Semua kategori”. Bila barang yang Anda
            butuhkan memang tidak ada, hubungi pengurus barang.</>
          )}
        </div>
      )}

      {hasMore && !loading && (
        <button type="button" onClick={() => load(meta.current_page + 1)} className="btn-ghost h-11 w-full">
          Tampilkan lebih banyak
        </button>
      )}
    </div>
  )
}

/* ------------------------------------------------------------------ */
/* Keranjang                                                           */
/* ------------------------------------------------------------------ */

// Melayang di atas tombol "Aktivitas Baru" (fixed bottom-5 right-5 di Layout) agar
// tidak bertumpuk. Dirender lewat portal ke <body> supaya `fixed` selalu relatif
// ke layar, bukan ke pembungkus halaman yang sedang beranimasi (transform).
function CartBar({ count, totalQty, onOpen }) {
  if (!count) return null
  return createPortal(
    <div className="fixed inset-x-4 bottom-24 z-30 md:left-[calc(16rem+1.5rem)] md:right-6">
      <div className="mx-auto flex max-w-3xl items-center gap-3 rounded-2xl border border-[#e7ddc9] bg-white p-2.5 pl-4 shadow-lg">
        <span className="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-gold-50 text-gold-700 ring-1 ring-gold-200">
          <ShoppingBasket className="h-5 w-5" />
        </span>
        <div className="min-w-0 flex-1 leading-tight">
          <div className="truncate text-sm font-semibold text-slate-800">{count} jenis barang dipilih</div>
          <div className="truncate text-xs text-slate-500">Total {totalQty.toLocaleString('id-ID')} buah/unit</div>
        </div>
        <button type="button" onClick={onOpen} className="btn-primary h-11 shrink-0 px-4">Lanjut</button>
      </div>
    </div>,
    document.body,
  )
}

function CartDialog({ open, onClose, cart, onQty, onRemove, onSubmitted }) {
  const [purpose, setPurpose] = useState('')
  const [saving, setSaving] = useState(false)
  const [formError, setFormError] = useState('')
  const [errors, setErrors] = useState({})
  const lines = Object.values(cart)

  useEffect(() => { if (open) { setFormError(''); setErrors({}); setSaving(false) } }, [open])

  async function submit(e) {
    e.preventDefault()
    if (!lines.length) return
    setSaving(true); setFormError(''); setErrors({})
    try {
      const body = { lines: lines.map((l) => ({ stock_item_id: l.item.id, qty: l.qty })) }
      if (purpose.trim()) body.purpose = purpose.trim()
      const created = await mintaBarangApi.create(body)
      setPurpose('')
      onSubmitted(created)
    } catch (err) {
      setErrors(fieldErrors(err))
      setFormError(errorMessage(err, 'Permintaan belum terkirim. Silakan coba lagi.'))
    } finally {
      setSaving(false)
    }
  }

  // Galat per baris dari server: lines.<index>.qty / lines.<index>.stock_item_id.
  const lineError = (i) => errors[`lines.${i}.qty`] || errors[`lines.${i}.stock_item_id`] || errors[`lines.${i}.notes`]

  return (
    <Modal open={open} onClose={() => !saving && onClose()} size="md" title="Periksa Permintaan"
      description="Pastikan barang dan jumlahnya sudah benar, lalu kirim ke gudang.">
      <form onSubmit={submit} className="space-y-5">
        {formError && (
          <div className="flex items-start gap-2 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700">
            <TriangleAlert className="mt-0.5 h-4 w-4 shrink-0" /> <span>{formError}</span>
          </div>
        )}

        {lines.length ? (
          <ul className="divide-y divide-slate-100 rounded-xl border border-slate-200">
            {lines.map((l, i) => (
              <li key={l.item.id} className="p-3">
                <div className="flex items-start gap-3">
                  <div className="min-w-0 flex-1">
                    <div className="break-words font-medium leading-snug text-slate-800">{l.item.name}</div>
                    <div className="text-xs text-slate-500">
                      {l.item.unit ? `Satuan ${l.item.unit}` : ''}{l.item.stock != null ? ` · stok ${l.item.stock}` : ''}
                    </div>
                  </div>
                </div>
                <div className="mt-2 flex items-center justify-between gap-2">
                  <button type="button" onClick={() => onRemove(l.item.id)}
                    className="h-10 text-sm font-semibold text-red-600 hover:underline">Hapus</button>
                  <QtyStepper value={l.qty} max={maxQtyFor(l.item)} label={`Jumlah ${l.item.name}`}
                    onChange={(n) => onQty(l.item.id, n)} onRemove={() => onRemove(l.item.id)} />
                </div>
                {lineError(i) && <p className="mt-1 text-sm text-red-600">{lineError(i)}</p>}
              </li>
            ))}
          </ul>
        ) : (
          <div className="rounded-xl bg-slate-50 p-5 text-center text-sm text-slate-600">Belum ada barang dipilih.</div>
        )}
        {errors.lines && <p className="text-sm text-red-600">{errors.lines}</p>}

        <div>
          <label htmlFor="mb-purpose" className="mb-1.5 block text-sm font-semibold text-slate-700">
            Keperluan <span className="font-normal text-slate-400">(boleh dikosongkan)</span>
          </label>
          <textarea id="mb-purpose" className="input min-h-[80px] text-base" maxLength={1000} value={purpose}
            onChange={(e) => setPurpose(e.target.value)} placeholder="Contoh: Kebutuhan loket pelayanan bulan ini." />
          {errors.purpose && <p className="mt-1 text-sm text-red-600">{errors.purpose}</p>}
        </div>

        <p className="text-xs text-slate-500">
          Pengurus barang akan memeriksa permintaan Anda. Jumlah yang disetujui bisa disesuaikan dengan stok.
          Bila statusnya <b>Siap diambil</b>, silakan ambil barangnya di gudang.
        </p>

        <div className="flex flex-col-reverse gap-2 border-t border-slate-100 pt-4 sm:flex-row sm:justify-end">
          <button type="button" className="btn-ghost h-12" onClick={onClose} disabled={saving}>Pilih barang lagi</button>
          <button type="submit" className="btn-primary h-12 px-6 text-base" disabled={saving || !lines.length}>
            {saving && <Loader2 className="h-5 w-5 animate-spin" />} Kirim Permintaan
          </button>
        </div>
      </form>
    </Modal>
  )
}

/* ------------------------------------------------------------------ */
/* Halaman                                                             */
/* ------------------------------------------------------------------ */

export default function MintaBarangPage() {
  const [params, setParams] = useSearchParams()
  const tab = params.get('tab') === 'permintaan' ? 'permintaan' : 'katalog'
  const setTab = (t) => setParams(t === 'katalog' ? {} : { tab: t }, { replace: true })

  // Keranjang bertahan selama tab browser terbuka: { [itemId]: { item, qty } }.
  const [cart, setCart] = useSessionState('minta-barang:cart', {})
  const [cartOpen, setCartOpen] = useState(false)
  const [requests, setRequests] = useState(null)
  const [openCount, setOpenCount] = useState(null)
  const [detail, setDetail] = useState(null)
  const [justCreated, setJustCreated] = useState(null)
  const [unavailable, setUnavailable] = useState(false)
  const [blocked, setBlocked] = useState('') // mis. akun tanpa NIP (422)

  const load = useCallback(async () => {
    setUnavailable(false); setBlocked('')
    const [r, s] = await Promise.allSettled([mintaBarangApi.requests(), barangApi.summary()])
    if (r.status === 'fulfilled') {
      setRequests(r.value)
    } else {
      setRequests([])
      if (isUnavailable(r.reason)) setUnavailable(true)
      if (r.reason?.response?.status === 422) setBlocked(errorMessage(r.reason))
    }
    const fromSummary = s.status === 'fulfilled' ? s.value?.open_stock_requests : null
    setOpenCount(fromSummary ?? (r.status === 'fulfilled' ? r.value.filter(isOpenRequest).length : null))
  }, [])

  useEffect(() => { load() }, [load])

  // Dibuka dari notifikasi (?permintaan=ID): langsung tampilkan rinciannya.
  const focusId = Number(params.get('permintaan')) || null
  useEffect(() => {
    if (!focusId || !requests) return
    const found = requests.find((r) => r.id === focusId)
    if (found) setDetail(found)
    setParams({ tab: 'permintaan' }, { replace: true })
  }, [focusId, requests]) // eslint-disable-line react-hooks/exhaustive-deps

  const addItem = (item) => setCart((c) => (c[item.id] || Object.keys(c).length >= MAX_LINES ? c : { ...c, [item.id]: { item, qty: 1 } }))
  const setQty = (id, qty) => setCart((c) => (c[id] ? { ...c, [id]: { ...c[id], qty } } : c))
  const removeItem = (id) => setCart((c) => {
    const next = { ...c }
    delete next[id]
    return next
  })

  const cartCount = Object.keys(cart).length
  const totalQty = Object.values(cart).reduce((n, l) => n + (Number(l.qty) || 0), 0)

  function onSubmitted(created) {
    setCart({})
    setCartOpen(false)
    setJustCreated(created?.id ?? null)
    notify('Permintaan terkirim ke gudang.')
    setTab('permintaan')
    load()
  }

  const disabled = unavailable || !!blocked

  return (
    <div className={cn('mx-auto max-w-3xl space-y-5', cartCount && tab === 'katalog' ? 'pb-44' : 'pb-24')}>
      <div>
        <div className="eyebrow">Persediaan Kantor</div>
        <h1 className="page-title mt-1">Minta Barang</h1>
        <p className="page-sub mt-0.5">Minta ATK dan barang habis pakai dari gudang, lalu pantau statusnya di sini.</p>
      </div>

      {blocked && (
        <div className="card flex items-start gap-3 border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
          <Info className="mt-0.5 h-5 w-5 shrink-0 text-amber-600" /> <span>{blocked}</span>
        </div>
      )}
      {unavailable && !blocked && <UnavailableBanner onRetry={load} />}

      <div role="tablist" className="grid grid-cols-2 rounded-xl bg-white p-1 ring-1 ring-[#e7ddc9]">
        {[
          { key: 'katalog', label: 'Pilih barang', icon: ShoppingBasket, badge: cartCount || null },
          { key: 'permintaan', label: 'Permintaan saya', icon: ClipboardList, badge: openCount || null },
        ].map((t) => (
          <button key={t.key} type="button" role="tab" aria-selected={tab === t.key} onClick={() => setTab(t.key)}
            className={cn('flex h-11 min-w-0 items-center justify-center gap-2 rounded-lg px-2 text-sm font-semibold transition',
              tab === t.key ? 'bg-merah-emas text-white shadow-sm' : 'text-slate-600 hover:bg-slate-50')}>
            <t.icon className="hidden h-4 w-4 shrink-0 sm:block" />
            <span className="truncate">{t.label}</span>
            {t.badge != null && (
              <span className={cn('grid h-5 min-w-5 shrink-0 place-items-center rounded-full px-1.5 text-[11px] font-bold',
                tab === t.key ? 'bg-white/25 text-white' : 'bg-brand-50 text-brand-700')}>{t.badge}</span>
            )}
          </button>
        ))}
      </div>

      {tab === 'katalog' ? (
        <>
          <Catalog cart={cart} onAdd={addItem} onQty={setQty} onRemove={removeItem} disabled={disabled} />
          <CartBar count={cartCount} totalQty={totalQty} onOpen={() => setCartOpen(true)} />
        </>
      ) : (
        <div className="space-y-3">
          {justCreated && (
            <div className="card flex items-start gap-3 border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-900">
              <CheckCircle2 className="mt-0.5 h-5 w-5 shrink-0 text-emerald-600" />
              <span>
                Permintaan #{justCreated} sudah terkirim dan sedang <b>menunggu</b> persetujuan pengurus barang.
                Bila statusnya berubah menjadi <b>Siap diambil</b>, silakan ambil barangnya di gudang.
              </span>
            </div>
          )}
          {requests === null ? <ListSkeleton rows={2} /> : requests.length ? (
            requests.map((r) => (
              <StockRequestCard key={r.id} req={r} highlight={r.id === justCreated} onOpen={setDetail} />
            ))
          ) : !disabled && (
            <EmptyState icon={PackageOpen} title="Belum ada permintaan barang"
              action={<button type="button" onClick={() => setTab('katalog')} className="btn-primary h-12 px-6"><ShoppingBasket className="h-5 w-5" /> Pilih Barang</button>}>
              Butuh kertas, tinta, map, atau ATK lain? Pilih barangnya, tentukan jumlahnya, lalu kirim.
              Statusnya akan muncul di sini: <b>Menunggu</b> → <b>Siap diambil</b> (silakan ambil di gudang) →
              <b> Sudah diserahkan</b>.
            </EmptyState>
          )}
        </div>
      )}

      <CartDialog open={cartOpen} onClose={() => setCartOpen(false)} cart={cart}
        onQty={setQty} onRemove={removeItem} onSubmitted={onSubmitted} />
      <StockRequestDialog req={detail} open={!!detail} onClose={() => setDetail(null)} onChanged={load} />
    </div>
  )
}
