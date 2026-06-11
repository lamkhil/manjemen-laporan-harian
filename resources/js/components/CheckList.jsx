/**
 * Daftar centang multi-pilih sederhana (id berbasis `option.id`, label `option.name`).
 * Dipakai di filter export aktivitas & pemilihan cakupan kategori.
 */
export default function CheckList({ label, options, selected, onChange, emptyText }) {
  if (!options || options.length === 0) {
    return emptyText ? <div className="text-xs text-slate-400">{emptyText}</div> : null
  }
  const allChecked = selected.length === options.length
  function toggle(id) {
    onChange(selected.includes(id) ? selected.filter((x) => x !== id) : [...selected, id])
  }
  return (
    <div>
      <div className="flex items-center justify-between mb-1">
        {label && <label className="label mb-0">{label}</label>}
        <button type="button" className="text-xs text-brand-600 hover:underline"
          onClick={() => onChange(allChecked ? [] : options.map((o) => o.id))}>
          {allChecked ? 'Kosongkan' : 'Pilih semua'}
        </button>
      </div>
      <div className="max-h-40 overflow-y-auto rounded-lg border border-slate-200 p-2 grid grid-cols-1 sm:grid-cols-2 gap-x-3 gap-y-1">
        {options.map((o) => (
          <label key={o.id} className="inline-flex items-center gap-2 text-sm text-slate-700">
            <input type="checkbox" checked={selected.includes(o.id)} onChange={() => toggle(o.id)} />
            <span className="truncate">{o.name}</span>
          </label>
        ))}
      </div>
    </div>
  )
}
