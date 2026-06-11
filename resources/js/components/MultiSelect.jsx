import { useEffect, useMemo, useRef, useState } from 'react'
import { createPortal } from 'react-dom'

/**
 * Dropdown multi-pilih ber-search (panel via PORTAL ke <body>, position: fixed),
 * sepadan dengan komponen Select tunggal tetapi mengembalikan array nilai.
 *
 * Props:
 *  - values: array nilai terpilih
 *  - onChange(values)
 *  - options: [{ value, label }]
 *  - placeholder, disabled, className
 */
export default function MultiSelect({
  values = [],
  onChange,
  options = [],
  placeholder = 'Semua',
  disabled = false,
  className = '',
}) {
  const [open, setOpen] = useState(false)
  const [query, setQuery] = useState('')
  const [coords, setCoords] = useState(null)
  const ref = useRef(null)
  const panelRef = useRef(null)
  const searchRef = useRef(null)

  const useSearch = options.length > 7
  const selectedSet = useMemo(() => new Set(values.map(String)), [values])

  const filtered = useMemo(() => {
    if (!useSearch || !query) return options
    const q = query.toLowerCase()
    return options.filter((o) => String(o.label).toLowerCase().includes(q))
  }, [options, query, useSearch])

  const label = values.length === 0
    ? placeholder
    : values.length === 1
      ? (options.find((o) => String(o.value) === String(values[0]))?.label || `${values.length} dipilih`)
      : `${values.length} dipilih`

  function updateCoords() {
    const el = ref.current
    if (!el) return
    const r = el.getBoundingClientRect()
    const margin = 8
    const width = Math.min(Math.max(r.width, 220), window.innerWidth - margin * 2)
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
    const fn = () => updateCoords()
    window.addEventListener('scroll', fn, true)
    window.addEventListener('resize', fn)
    return () => {
      window.removeEventListener('scroll', fn, true)
      window.removeEventListener('resize', fn)
    }
  }, [open])

  function close() { setOpen(false); setQuery('') }
  function openPanel() {
    if (disabled) return
    updateCoords()
    setOpen(true)
    if (useSearch) setTimeout(() => searchRef.current?.focus(), 10)
  }

  function toggle(val) {
    const exists = selectedSet.has(String(val))
    onChange?.(exists ? values.filter((v) => String(v) !== String(val)) : [...values, val])
  }

  const allFilteredChecked = filtered.length > 0 && filtered.every((o) => selectedSet.has(String(o.value)))

  return (
    <div className={`relative ${className}`} ref={ref}>
      <button
        type="button"
        disabled={disabled}
        onClick={() => (open ? close() : openPanel())}
        className={`input flex items-center justify-between gap-2 text-left ${disabled ? 'opacity-60 cursor-not-allowed bg-slate-50' : 'cursor-pointer'} ${open ? 'ring-2 ring-brand-100 border-brand-500' : ''}`}
      >
        <span className={`truncate ${values.length ? 'text-slate-800' : 'text-slate-400'}`}>{label}</span>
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
                onChange={(e) => setQuery(e.target.value)}
                placeholder="Cari…"
                className="w-full rounded-md border border-slate-200 bg-white px-2.5 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-brand-100"
              />
            </div>
          )}
          <div className="flex items-center justify-between px-3 py-1.5 border-b border-slate-100 text-xs">
            <button type="button" className="text-brand-600 hover:underline"
              onClick={() => {
                const ids = filtered.map((o) => o.value)
                if (allFilteredChecked) onChange?.(values.filter((v) => !ids.some((id) => String(id) === String(v))))
                else onChange?.([...new Set([...values, ...ids].map(String))].map((s) => {
                  const opt = options.find((o) => String(o.value) === s); return opt ? opt.value : s
                }))
              }}>
              {allFilteredChecked ? 'Kosongkan' : 'Pilih semua'}
            </button>
            {values.length > 0 && (
              <button type="button" className="text-slate-400 hover:underline" onClick={() => onChange?.([])}>Reset</button>
            )}
          </div>
          <ul className="max-h-60 overflow-y-auto py-1 text-sm">
            {filtered.length === 0 && <li className="px-3 py-3 text-slate-400 text-center">Tidak ada hasil.</li>}
            {filtered.map((o) => {
              const isSel = selectedSet.has(String(o.value))
              return (
                <li key={`${o.value}`}>
                  <button
                    type="button"
                    onClick={() => toggle(o.value)}
                    className={`w-full text-left px-3 py-1.5 flex items-center gap-2 ${isSel ? 'bg-brand-50/60 text-brand-700' : 'hover:bg-slate-50 text-slate-700'}`}
                  >
                    <input type="checkbox" readOnly checked={isSel} className="pointer-events-none" />
                    <span className="break-words">{o.label}</span>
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
