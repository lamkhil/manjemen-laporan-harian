import { useEffect, useMemo, useRef, useState } from 'react'
import { createPortal } from 'react-dom'

/**
 * Dropdown ber-search ala Filament `native(false)`.
 * Panel di-render via PORTAL ke <body> (position: fixed) agar tidak terpotong /
 * terhalang oleh container ber-overflow (mis. di dalam Modal).
 *
 * Props:
 *  - value, onChange(value)         : nilai terpilih (string/number) & callback
 *  - options: [{ value, label }]
 *  - placeholder, disabled, searchable, clearable
 */
export default function Select({
  value,
  onChange,
  options = [],
  placeholder = '— Pilih —',
  disabled = false,
  searchable = true,
  clearable = false,
  className = '',
  onCreate, // bila diisi: dropdown bisa menambah entri baru dari teks yang diketik
  createLabel = 'Tambah',
}) {
  const [open, setOpen] = useState(false)
  const [query, setQuery] = useState('')
  const [active, setActive] = useState(0)
  const [coords, setCoords] = useState(null)
  const [creating, setCreating] = useState(false)
  const ref = useRef(null)
  const panelRef = useRef(null)
  const searchRef = useRef(null)

  const canCreate = typeof onCreate === 'function'
  const selected = options.find((o) => String(o.value) === String(value))
  const useSearch = (searchable && options.length > 7) || canCreate

  const filtered = useMemo(() => {
    if (!useSearch || !query) return options
    const q = query.toLowerCase()
    return options.filter((o) => String(o.label).toLowerCase().includes(q))
  }, [options, query, useSearch])

  function updateCoords() {
    const el = ref.current
    if (!el) return
    const r = el.getBoundingClientRect()
    const margin = 8
    const width = Math.min(r.width, window.innerWidth - margin * 2)
    const left = Math.min(Math.max(margin, r.left), window.innerWidth - width - margin)
    setCoords({ left, top: r.bottom + 4, width })
  }

  useEffect(() => {
    function onDoc(e) {
      if (ref.current?.contains(e.target)) return
      if (panelRef.current?.contains(e.target)) return
      close()
    }
    document.addEventListener('mousedown', onDoc)
    return () => document.removeEventListener('mousedown', onDoc)
  }, [])

  useEffect(() => {
    if (!open) return
    // Ikuti posisi tombol saat halaman/modal di-scroll atau jendela diubah ukuran.
    const fn = () => updateCoords()
    window.addEventListener('scroll', fn, true)
    window.addEventListener('resize', fn)
    return () => {
      window.removeEventListener('scroll', fn, true)
      window.removeEventListener('resize', fn)
    }
  }, [open])

  function close() { setOpen(false); setQuery(''); setActive(0) }
  function openPanel() {
    if (disabled) return
    updateCoords()
    setOpen(true); setActive(0)
    if (useSearch) setTimeout(() => searchRef.current?.focus(), 10)
  }
  function pick(o) { onChange?.(o.value); close() }

  const trimmedQuery = query.trim()
  const exactExists = options.some((o) => String(o.label).toLowerCase() === trimmedQuery.toLowerCase())
  const showCreate = canCreate && trimmedQuery && !exactExists

  async function doCreate() {
    if (!showCreate || creating) return
    setCreating(true)
    try { await onCreate(trimmedQuery) } finally { setCreating(false); close() }
  }

  function onKeyDown(e) {
    if (!open) {
      if (['Enter', 'ArrowDown', ' '].includes(e.key)) { e.preventDefault(); openPanel() }
      return
    }
    if (e.key === 'Escape') { e.preventDefault(); close() }
    else if (e.key === 'ArrowDown') { e.preventDefault(); setActive((a) => Math.min(filtered.length - 1, a + 1)) }
    else if (e.key === 'ArrowUp') { e.preventDefault(); setActive((a) => Math.max(0, a - 1)) }
    else if (e.key === 'Enter') {
      e.preventDefault()
      if (filtered[active]) pick(filtered[active])
      else if (showCreate) doCreate()
    }
  }

  return (
    <div className={`relative ${className}`} ref={ref}>
      <button
        type="button"
        disabled={disabled}
        onClick={() => (open ? close() : openPanel())}
        onKeyDown={onKeyDown}
        className={`input flex items-center justify-between gap-2 text-left ${disabled ? 'opacity-60 cursor-not-allowed bg-slate-50' : 'cursor-pointer'} ${open ? 'ring-2 ring-brand-100 border-brand-500' : ''}`}
      >
        <span className={`truncate ${selected ? 'text-slate-800' : 'text-slate-400'}`}>{selected ? selected.label : placeholder}</span>
        <svg className={`w-4 h-4 shrink-0 text-slate-400 transition-transform ${open ? 'rotate-180' : ''}`} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2"><path d="M6 9l6 6 6-6" strokeLinecap="round" strokeLinejoin="round" /></svg>
      </button>

      {open && coords && createPortal(
        <div
          ref={panelRef}
          style={{ position: 'fixed', top: coords.top, left: coords.left, width: coords.width, zIndex: 1000 }}
          className="card shadow-xl overflow-hidden animate-scale-in origin-top"
        >
          {useSearch && (
            <div className="p-2 border-b border-slate-100">
              <input
                ref={searchRef}
                value={query}
                onChange={(e) => { setQuery(e.target.value); setActive(0) }}
                onKeyDown={onKeyDown}
                placeholder={canCreate ? 'Cari atau ketik nama baru…' : 'Cari…'}
                className="w-full rounded-md border border-slate-200 bg-white px-2.5 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-brand-100"
              />
            </div>
          )}
          <ul className="max-h-60 overflow-y-auto py-1 text-sm">
            {clearable && (
              <li>
                <button type="button" onClick={() => pick({ value: '' })} className="w-full text-left px-3 py-1.5 text-slate-400 hover:bg-slate-50">{placeholder}</button>
              </li>
            )}
            {showCreate && (
              <li>
                <button type="button" onClick={doCreate} disabled={creating}
                  className="w-full text-left px-3 py-1.5 flex items-center gap-2 text-brand-700 hover:bg-brand-50 font-medium disabled:opacity-60">
                  <span className="text-base leading-none">＋</span>
                  <span className="break-words">{creating ? 'Menambah…' : <>{createLabel} “{trimmedQuery}”</>}</span>
                </button>
              </li>
            )}
            {filtered.length === 0 && !showCreate && <li className="px-3 py-3 text-slate-400 text-center">Tidak ada hasil.</li>}
            {filtered.map((o, i) => {
              const isSel = String(o.value) === String(value)
              return (
                <li key={`${o.value}`}>
                  <button
                    type="button"
                    onMouseEnter={() => setActive(i)}
                    onClick={() => pick(o)}
                    className={`w-full text-left px-3 py-1.5 flex items-start justify-between gap-2 ${i === active ? 'bg-brand-50 text-brand-700' : 'hover:bg-slate-50 text-slate-700'} ${isSel ? 'font-medium' : ''}`}
                  >
                    <span className="break-words">{o.label}</span>
                    {isSel && <svg className="w-4 h-4 shrink-0 mt-0.5 text-brand-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.2"><path d="M5 13l4 4L19 7" strokeLinecap="round" strokeLinejoin="round" /></svg>}
                  </button>
                </li>
              )
            })}
          </ul>
        </div>,
        document.body,
      )}
    </div>
  )
}
