import { useEffect, useMemo, useRef, useState } from 'react'
import { createPortal } from 'react-dom'

/**
 * Kelompok aksi ala Filament `ActionGroup`: satu tombol pemicu yang membuka
 * menu dropdown berisi beberapa aksi — merapikan toolbar yang penuh tombol.
 *
 * Panel di-render via PORTAL ke <body> (position: fixed) dan posisinya dijepit
 * ke dalam viewport, sehingga tidak pernah keluar layar / terpotong container
 * ber-overflow — termasuk di layar mobile saat tombol berada di tepi.
 *
 * items: array of —
 *  - { label, icon?, onClick, danger? }              → aksi biasa
 *  - { type: 'divider' }                             → garis pemisah
 *  - { type: 'select', label, icon?, placeholder?,   → submenu ber-search;
 *      options: [{ value, label }], onSelect(value) }   memilih satu dari banyak
 */
export default function ActionGroup({ label = 'Aksi', icon = '⚙️', items = [], align = 'right', className = '' }) {
  const [open, setOpen] = useState(false)
  const [sub, setSub] = useState(null) // index item 'select' yang sedang dibuka
  const [query, setQuery] = useState('')
  const [coords, setCoords] = useState(null)
  const ref = useRef(null)
  const panelRef = useRef(null)
  const searchRef = useRef(null)

  function updateCoords() {
    const el = ref.current
    if (!el) return
    const r = el.getBoundingClientRect()
    const margin = 8
    const width = Math.min(256, window.innerWidth - margin * 2) // w-64, dijepit ke lebar layar
    let left = align === 'right' ? r.right - width : r.left
    left = Math.min(Math.max(margin, left), window.innerWidth - width - margin)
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
    const fn = () => updateCoords()
    window.addEventListener('scroll', fn, true)
    window.addEventListener('resize', fn)
    return () => {
      window.removeEventListener('scroll', fn, true)
      window.removeEventListener('resize', fn)
    }
  }, [open])

  function close() { setOpen(false); setSub(null); setQuery('') }
  function openMenu() { updateCoords(); setOpen(true) }
  function openSub(i) { setSub(i); setQuery(''); setTimeout(() => searchRef.current?.focus(), 10) }

  const subItem = sub != null ? items[sub] : null
  const filtered = useMemo(() => {
    if (!subItem) return []
    const opts = subItem.options || []
    const q = query.trim().toLowerCase()
    return q ? opts.filter((o) => String(o.label).toLowerCase().includes(q)) : opts
  }, [subItem, query])

  return (
    <div className={`relative ${className}`} ref={ref}>
      <button
        type="button"
        onClick={() => (open ? close() : openMenu())}
        className={`btn-ghost flex items-center gap-1.5 ${open ? 'ring-2 ring-brand-100 border-brand-500' : ''}`}
      >
        {icon && <span>{icon}</span>}
        <span>{label}</span>
        <svg className={`w-4 h-4 shrink-0 text-slate-400 transition-transform ${open ? 'rotate-180' : ''}`} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2"><path d="M6 9l6 6 6-6" strokeLinecap="round" strokeLinejoin="round" /></svg>
      </button>

      {open && coords && createPortal(
        <div
          ref={panelRef}
          style={{ position: 'fixed', top: coords.top, left: coords.left, width: coords.width, zIndex: 1000 }}
          className="card shadow-lg overflow-hidden animate-scale-in origin-top"
        >
          {!subItem ? (
            <ul className="py-1 text-sm">
              {items.map((it, i) => {
                if (it.type === 'divider') return <li key={i} aria-hidden><div className="my-1 border-t border-slate-100" /></li>
                if (it.type === 'select') return (
                  <li key={i}>
                    <button type="button" onClick={() => openSub(i)}
                      className="w-full text-left px-3 py-2 flex items-center gap-2 hover:bg-slate-50 text-slate-700">
                      {it.icon && <span className="shrink-0">{it.icon}</span>}
                      <span className="flex-1 break-words">{it.label}</span>
                      <svg className="w-4 h-4 shrink-0 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2"><path d="M9 6l6 6-6 6" strokeLinecap="round" strokeLinejoin="round" /></svg>
                    </button>
                  </li>
                )
                return (
                  <li key={i}>
                    <button type="button" onClick={() => { it.onClick?.(); close() }}
                      className={`w-full text-left px-3 py-2 flex items-center gap-2 hover:bg-slate-50 ${it.danger ? 'text-red-600' : 'text-slate-700'}`}>
                      {it.icon && <span className="shrink-0">{it.icon}</span>}
                      <span className="flex-1 break-words">{it.label}</span>
                    </button>
                  </li>
                )
              })}
            </ul>
          ) : (
            <div>
              <div className="flex items-center gap-1 px-2 py-2 border-b border-slate-100">
                <button type="button" onClick={() => { setSub(null); setQuery('') }} className="text-slate-400 hover:text-slate-600 p-1 shrink-0" aria-label="Kembali">
                  <svg className="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2"><path d="M15 6l-6 6 6 6" strokeLinecap="round" strokeLinejoin="round" /></svg>
                </button>
                <input ref={searchRef} value={query} onChange={(e) => setQuery(e.target.value)}
                  placeholder={subItem.placeholder || 'Cari…'}
                  className="w-full rounded-md border border-slate-200 bg-white px-2.5 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-brand-100" />
              </div>
              <ul className="max-h-60 overflow-y-auto py-1 text-sm">
                {filtered.length === 0 && <li className="px-3 py-3 text-slate-400 text-center">Tidak ada hasil.</li>}
                {filtered.map((o) => (
                  <li key={`${o.value}`}>
                    <button type="button" onClick={() => { subItem.onSelect?.(o.value); close() }}
                      className="w-full text-left px-3 py-1.5 hover:bg-slate-50 text-slate-700 break-words">{o.label}</button>
                  </li>
                ))}
              </ul>
            </div>
          )}
        </div>,
        document.body,
      )}
    </div>
  )
}
