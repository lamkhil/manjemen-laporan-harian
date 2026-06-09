import { useEffect, useMemo, useRef, useState } from 'react'

/**
 * Dropdown ber-search ala Filament `native(false)`.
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
}) {
  const [open, setOpen] = useState(false)
  const [query, setQuery] = useState('')
  const [active, setActive] = useState(0)
  const ref = useRef(null)
  const searchRef = useRef(null)

  const selected = options.find((o) => String(o.value) === String(value))
  const useSearch = searchable && options.length > 7

  const filtered = useMemo(() => {
    if (!useSearch || !query) return options
    const q = query.toLowerCase()
    return options.filter((o) => String(o.label).toLowerCase().includes(q))
  }, [options, query, useSearch])

  useEffect(() => {
    function onDoc(e) { if (ref.current && !ref.current.contains(e.target)) close() }
    document.addEventListener('mousedown', onDoc)
    return () => document.removeEventListener('mousedown', onDoc)
  }, [])

  function close() { setOpen(false); setQuery(''); setActive(0) }
  function openPanel() {
    if (disabled) return
    setOpen(true); setActive(0)
    if (useSearch) setTimeout(() => searchRef.current?.focus(), 10)
  }
  function pick(o) { onChange?.(o.value); close() }

  function onKeyDown(e) {
    if (!open) {
      if (['Enter', 'ArrowDown', ' '].includes(e.key)) { e.preventDefault(); openPanel() }
      return
    }
    if (e.key === 'Escape') { e.preventDefault(); close() }
    else if (e.key === 'ArrowDown') { e.preventDefault(); setActive((a) => Math.min(filtered.length - 1, a + 1)) }
    else if (e.key === 'ArrowUp') { e.preventDefault(); setActive((a) => Math.max(0, a - 1)) }
    else if (e.key === 'Enter') { e.preventDefault(); if (filtered[active]) pick(filtered[active]) }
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

      {open && (
        <div className="absolute z-50 mt-1 w-full min-w-[12rem] card shadow-lg overflow-hidden animate-scale-in origin-top">
          {useSearch && (
            <div className="p-2 border-b border-slate-100">
              <input
                ref={searchRef}
                value={query}
                onChange={(e) => { setQuery(e.target.value); setActive(0) }}
                onKeyDown={onKeyDown}
                placeholder="Cari…"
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
            {filtered.length === 0 && <li className="px-3 py-3 text-slate-400 text-center">Tidak ada hasil.</li>}
            {filtered.map((o, i) => {
              const isSel = String(o.value) === String(value)
              return (
                <li key={`${o.value}`}>
                  <button
                    type="button"
                    onMouseEnter={() => setActive(i)}
                    onClick={() => pick(o)}
                    className={`w-full text-left px-3 py-1.5 flex items-center justify-between gap-2 ${i === active ? 'bg-brand-50 text-brand-700' : 'hover:bg-slate-50 text-slate-700'} ${isSel ? 'font-medium' : ''}`}
                  >
                    <span className="truncate">{o.label}</span>
                    {isSel && <svg className="w-4 h-4 shrink-0 text-brand-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.2"><path d="M5 13l4 4L19 7" strokeLinecap="round" strokeLinejoin="round" /></svg>}
                  </button>
                </li>
              )
            })}
          </ul>
        </div>
      )}
    </div>
  )
}
