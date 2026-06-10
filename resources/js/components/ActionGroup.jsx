import { useEffect, useMemo, useRef, useState } from 'react'

/**
 * Kelompok aksi ala Filament `ActionGroup`: satu tombol pemicu yang membuka
 * menu dropdown berisi beberapa aksi — merapikan toolbar yang penuh tombol.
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
  const ref = useRef(null)
  const searchRef = useRef(null)

  useEffect(() => {
    function onDoc(e) { if (ref.current && !ref.current.contains(e.target)) close() }
    document.addEventListener('mousedown', onDoc)
    return () => document.removeEventListener('mousedown', onDoc)
  }, [])

  function close() { setOpen(false); setSub(null); setQuery('') }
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
        onClick={() => (open ? close() : setOpen(true))}
        className={`btn-ghost flex items-center gap-1.5 ${open ? 'ring-2 ring-brand-100 border-brand-500' : ''}`}
      >
        {icon && <span>{icon}</span>}
        <span>{label}</span>
        <svg className={`w-4 h-4 shrink-0 text-slate-400 transition-transform ${open ? 'rotate-180' : ''}`} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2"><path d="M6 9l6 6 6-6" strokeLinecap="round" strokeLinejoin="round" /></svg>
      </button>

      {open && (
        <div className={`absolute z-50 mt-1 ${align === 'right' ? 'right-0' : 'left-0'} w-64 card shadow-lg overflow-hidden animate-scale-in origin-top`}>
          {!subItem ? (
            <ul className="py-1 text-sm">
              {items.map((it, i) => {
                if (it.type === 'divider') return <li key={i} aria-hidden><div className="my-1 border-t border-slate-100" /></li>
                if (it.type === 'select') return (
                  <li key={i}>
                    <button type="button" onClick={() => openSub(i)}
                      className="w-full text-left px-3 py-2 flex items-center gap-2 hover:bg-slate-50 text-slate-700">
                      {it.icon && <span className="shrink-0">{it.icon}</span>}
                      <span className="flex-1 truncate">{it.label}</span>
                      <svg className="w-4 h-4 shrink-0 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2"><path d="M9 6l6 6-6 6" strokeLinecap="round" strokeLinejoin="round" /></svg>
                    </button>
                  </li>
                )
                return (
                  <li key={i}>
                    <button type="button" onClick={() => { it.onClick?.(); close() }}
                      className={`w-full text-left px-3 py-2 flex items-center gap-2 hover:bg-slate-50 ${it.danger ? 'text-red-600' : 'text-slate-700'}`}>
                      {it.icon && <span className="shrink-0">{it.icon}</span>}
                      <span className="flex-1 truncate">{it.label}</span>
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
                      className="w-full text-left px-3 py-1.5 hover:bg-slate-50 text-slate-700 truncate">{o.label}</button>
                  </li>
                ))}
              </ul>
            </div>
          )}
        </div>
      )}
    </div>
  )
}
