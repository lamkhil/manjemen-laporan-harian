import { useEffect, useState } from 'react'
import { api } from '../api/client'
import { notify } from '../lib/toast'
import { TableSkeleton } from './Skeleton'
import Select from './Select'

function pillAktif(active) {
  return active
    ? <span className="pill bg-emerald-100 text-emerald-700">aktif</span>
    : <span className="pill bg-slate-100 text-slate-500">nonaktif</span>
}

function blankValue(field) {
  if (field.type === 'checkbox') return field.default ?? false
  return field.default ?? ''
}

/**
 * Relation manager ala Filament: satu kartu berisi tabel anak ter-scope + form inline CRUD.
 * Konfigurasi deklaratif via props (columns, fields). Backend menegakkan otorisasi/scope.
 */
export default function RelationManager({
  title,
  description,
  endpoint,
  scope = {},
  columns = [],
  fields = [],
  clientFilter,
  canManage = false,
  rowActions,
  createLabel,
  onChanged,
}) {
  const [items, setItems] = useState([])
  const [loading, setLoading] = useState(false)
  const [editing, setEditing] = useState(null) // 'new' | id | null
  const [form, setForm] = useState({})
  const [error, setError] = useState('')

  const scopeKey = JSON.stringify(scope)

  function emptyForm() {
    const f = {}
    fields.forEach((fl) => { f[fl.name] = blankValue(fl) })
    return f
  }

  async function load() {
    setLoading(true)
    try {
      const { data } = await api.get(endpoint, { params: { ...scope, active_only: 0 } })
      setItems(clientFilter ? data.filter(clientFilter) : data)
    } finally { setLoading(false) }
  }
  useEffect(() => { load() }, [endpoint, scopeKey])

  function startNew() { setEditing('new'); setForm(emptyForm()); setError('') }
  function startEdit(row) {
    const f = {}
    fields.forEach((fl) => {
      const v = row[fl.name]
      f[fl.name] = fl.type === 'checkbox' ? !!v : (v ?? '')
    })
    setEditing(row.id); setForm(f); setError('')
  }
  function cancel() { setEditing(null); setForm({}); setError('') }

  function setField(name, value) { setForm((f) => ({ ...f, [name]: value })) }

  async function save(e) {
    e.preventDefault()
    setError('')
    try {
      const payload = { ...form }
      Object.keys(payload).forEach((k) => { if (payload[k] === '') payload[k] = null })
      if (editing === 'new') await api.post(endpoint, { ...payload, ...scope })
      else await api.patch(`${endpoint}/${editing}`, payload)
      cancel(); await load(); onChanged?.()
      notify(`${title} tersimpan.`)
    } catch (err) {
      const errs = err?.response?.data?.errors
      setError(errs ? Object.values(errs).flat().join(', ') : (err?.response?.data?.message || 'Gagal menyimpan.'))
    }
  }

  async function remove(row) {
    if (!confirm(`Hapus ${title}: ${row.name || ''}?`)) return
    try { await api.delete(`${endpoint}/${row.id}`); await load(); onChanged?.(); notify(`${title} dihapus.`) }
    catch (err) { notify(err?.response?.data?.message || 'Gagal hapus.', 'error') }
  }

  const colCount = columns.length + (canManage || rowActions ? 1 : 0)

  return (
    <div className="card overflow-hidden">
      <div className="px-4 py-3 border-b border-slate-100 flex items-center justify-between gap-3">
        <div>
          <div className="font-semibold text-slate-800">{title}</div>
          {description && <div className="text-xs text-slate-500 mt-0.5">{description}</div>}
        </div>
        {canManage && editing === null && (
          <button className="btn-primary btn-sm" onClick={startNew}>+ {createLabel || title}</button>
        )}
      </div>

      {canManage && editing !== null && (
        <form onSubmit={save} className="p-4 bg-slate-50/60 border-b border-slate-100 space-y-3 animate-fade-in-up">
          <div className="grid grid-cols-1 md:grid-cols-2 gap-3">
            {fields.map((fl) => {
              const full = fl.colSpan === 2 || fl.type === 'textarea'
              if (fl.type === 'checkbox') {
                return (
                  <label key={fl.name} className="inline-flex items-center gap-2 text-sm self-end">
                    <input type="checkbox" checked={!!form[fl.name]} onChange={(e) => setField(fl.name, e.target.checked)} /> {fl.label}
                  </label>
                )
              }
              return (
                <div key={fl.name} className={full ? 'md:col-span-2' : ''}>
                  <label className="label">{fl.label}</label>
                  {fl.type === 'select' ? (
                    <Select
                      value={form[fl.name] ?? ''}
                      onChange={(v) => setField(fl.name, v)}
                      options={fl.options || []}
                      placeholder={fl.placeholder || '— Pilih —'}
                      clearable={!fl.required}
                    />
                  ) : fl.type === 'textarea' ? (
                    <textarea className="input" rows={2} value={form[fl.name] ?? ''} onChange={(e) => setField(fl.name, e.target.value)} />
                  ) : (
                    <input className="input" type={fl.type || 'text'} required={fl.required} value={form[fl.name] ?? ''} onChange={(e) => setField(fl.name, fl.type === 'number' ? e.target.value : e.target.value)} />
                  )}
                </div>
              )
            })}
          </div>
          {error && <div className="text-xs text-red-600">{error}</div>}
          <div className="flex gap-2">
            <button className="btn-primary btn-sm" type="submit">Simpan</button>
            <button className="btn-ghost btn-sm" type="button" onClick={cancel}>Batal</button>
          </div>
        </form>
      )}

      <div className="overflow-x-auto">
        <table className="data-table">
          <thead>
            <tr>
              {columns.map((c) => <th key={c.key} className={c.align === 'center' ? 'text-center' : ''}>{c.label}</th>)}
              {(canManage || rowActions) && <th></th>}
            </tr>
          </thead>
          <tbody>
            {loading && <TableSkeleton rows={3} cols={colCount} />}
            {!loading && items.length === 0 && <tr><td className="text-slate-400 text-center py-6" colSpan={colCount}>Belum ada data.</td></tr>}
            {!loading && items.map((row) => (
              <tr key={row.id}>
                {columns.map((c) => (
                  <td key={c.key} className={c.align === 'center' ? 'text-center' : (c.muted ? 'text-slate-600 text-xs' : 'text-slate-700')}>
                    {c.render ? c.render(row) : (row[c.key] ?? '-')}
                  </td>
                ))}
                {(canManage || rowActions) && (
                  <td className="text-right whitespace-nowrap">
                    {rowActions?.(row)}
                    {canManage && <>
                      <button className="ml-3 font-medium text-brand-600 hover:text-brand-700" onClick={() => startEdit(row)}>Edit</button>
                      <button className="ml-3 font-medium text-red-600 hover:text-red-700" onClick={() => remove(row)}>Hapus</button>
                    </>}
                  </td>
                )}
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </div>
  )
}

export { pillAktif }
