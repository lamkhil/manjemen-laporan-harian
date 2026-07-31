import { useEffect, useState } from 'react'
import { api } from '../api/client'
import { notify } from '../lib/toast'
import { confirmDialog } from '../lib/confirm'
import { TableSkeleton } from './Skeleton'
import Select from './Select'
import Modal from './Modal'
import { Button } from '@/ui/button'
import { Input } from '@/ui/input'
import { Textarea } from '@/ui/textarea'
import { Badge } from '@/ui/badge'
import { Table, TableHeader, TableBody, TableRow, TableHead, TableCell } from '@/ui/table'

function pillAktif(active) {
  return active
    ? <Badge variant="success">aktif</Badge>
    : <Badge variant="secondary">nonaktif</Badge>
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
  loadParams,
  columns = [],
  fields = [],
  clientFilter,
  sortRows,
  reorderable = false,
  onReorder,
  canManage = false,
  rowActions,
  rowLock,
  createLabel,
  onChanged,
}) {
  const [items, setItems] = useState([])
  const [loading, setLoading] = useState(false)
  const [editing, setEditing] = useState(null) // 'new' | id | null
  const [form, setForm] = useState({})
  const [error, setError] = useState('')

  const scopeKey = JSON.stringify(loadParams ?? scope)

  function emptyForm() {
    const f = {}
    fields.forEach((fl) => { f[fl.name] = blankValue(fl) })
    return f
  }

  async function load() {
    setLoading(true)
    try {
      const { data } = await api.get(endpoint, { params: { ...(loadParams ?? scope), active_only: 0 } })
      let rows = clientFilter ? data.filter(clientFilter) : data
      if (sortRows) rows = [...rows].sort(sortRows)
      setItems(rows)
    } finally { setLoading(false) }
  }
  useEffect(() => { load() }, [endpoint, scopeKey])

  function startNew() { setEditing('new'); setForm(emptyForm()); setError('') }
  function startEdit(row) {
    const locked = rowLock?.(row)
    if (locked) { notify(locked, 'info'); return }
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
    if (!(await confirmDialog({ title: `Hapus ${title}`, message: `Hapus ${title}: ${row.name || ''}?` }))) return
    try { await api.delete(`${endpoint}/${row.id}`); await load(); onChanged?.(); notify(`${title} dihapus.`) }
    catch (err) { notify(err?.response?.data?.message || 'Gagal hapus.', 'error') }
  }

  async function move(row, dir) {
    // Mode urutan per-unit: geser SEMUA baris (termasuk warisan) & simpan via onReorder.
    if (onReorder) {
      const idx = items.findIndex((r) => r.id === row.id)
      const j = idx + dir
      if (idx < 0 || j < 0 || j >= items.length) return
      const arr = [...items]
      ;[arr[idx], arr[j]] = [arr[j], arr[idx]]
      setItems(arr)
      try { await onReorder(arr.map((r) => r.id)); onChanged?.() }
      catch (err) { notify(err?.response?.data?.message || 'Gagal mengubah urutan.', 'error'); load() }
      return
    }
    // Mode sort_order item: hanya antar baris yang bisa diedit (cakupan sendiri).
    const movable = items.filter((r) => !(rowLock?.(r)))
    const idx = movable.findIndex((r) => r.id === row.id)
    const j = idx + dir
    if (idx < 0 || j < 0 || j >= movable.length) return
    const arr = [...movable]
    ;[arr[idx], arr[j]] = [arr[j], arr[idx]]
    try {
      await Promise.all(
        arr.map((r, i) => (r.sort_order === i ? null : api.patch(`${endpoint}/${r.id}`, { sort_order: i }))).filter(Boolean),
      )
      await load(); onChanged?.()
    } catch (err) {
      notify(err?.response?.data?.message || 'Gagal mengubah urutan.', 'error')
    }
  }

  const colCount = columns.length + (canManage || rowActions ? 1 : 0)

  return (
    <div className="card overflow-hidden">
      <div className="px-4 py-3 border-b border-slate-100 flex items-center justify-between gap-3">
        <div>
          <div className="font-semibold text-slate-800">{title}</div>
          {description && <div className="text-xs text-slate-500 mt-0.5">{description}</div>}
        </div>
        {canManage && (
          <Button size="sm" onClick={startNew}>+ {createLabel || title}</Button>
        )}
      </div>

      <Modal open={canManage && editing !== null} onClose={cancel} size="lg"
        title={`${editing === 'new' ? 'Tambah' : 'Edit'} ${createLabel || title}`}>
        <form onSubmit={save} className="space-y-3">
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
              // Field 'parent' = pilih induk dari item yang sudah dimuat (hanya yang belum punya induk, kecuali dirinya sendiri).
              const isParent = fl.type === 'parent'
              const parentOptions = isParent
                ? items.filter((i) => i.id !== editing && !i.parent_id && !(rowLock?.(i))).map((i) => ({ value: i.id, label: i.name }))
                : (fl.options || [])
              return (
                <div key={fl.name} className={full ? 'md:col-span-2' : ''}>
                  <label className="label">{fl.label}</label>
                  {(fl.type === 'select' || isParent) ? (
                    <Select
                      value={form[fl.name] ?? ''}
                      onChange={(v) => setField(fl.name, v)}
                      options={parentOptions}
                      placeholder={fl.placeholder || (isParent ? '— Tanpa induk —' : '— Pilih —')}
                      clearable={!fl.required}
                    />
                  ) : fl.type === 'textarea' ? (
                    <Textarea rows={2} value={form[fl.name] ?? ''} onChange={(e) => setField(fl.name, e.target.value)} />
                  ) : (
                    <Input type={fl.type || 'text'} required={fl.required} value={form[fl.name] ?? ''} onChange={(e) => setField(fl.name, e.target.value)} />
                  )}
                </div>
              )
            })}
          </div>
          {error && <div className="text-xs text-red-600">{error}</div>}
          <div className="flex justify-end gap-2 pt-1">
            <Button variant="outline" type="button" onClick={cancel}>Batal</Button>
            <Button type="submit">Simpan</Button>
          </div>
        </form>
      </Modal>

      <div className="overflow-x-auto">
        <Table>
          <TableHeader>
            <TableRow>
              {columns.map((c) => <TableHead key={c.key} className={c.align === 'center' ? 'text-center' : ''}>{c.label}</TableHead>)}
              {(canManage || rowActions) && <TableHead></TableHead>}
            </TableRow>
          </TableHeader>
          <TableBody>
            {loading && <TableSkeleton rows={3} cols={colCount} />}
            {!loading && items.length === 0 && <TableRow><TableCell className="py-6 text-center text-slate-400" colSpan={colCount}>Belum ada data.</TableCell></TableRow>}
            {!loading && items.map((row) => (
              <TableRow key={row.id}>
                {columns.map((c) => (
                  <TableCell key={c.key} className={c.align === 'center' ? 'text-center' : (c.muted ? 'text-xs text-slate-600' : 'text-slate-700')}>
                    {c.render ? c.render(row) : (row[c.key] ?? '-')}
                  </TableCell>
                ))}
                {(canManage || rowActions) && (
                  <TableCell className="whitespace-nowrap text-right">
                    {rowActions?.(row)}
                    {canManage && (() => {
                      const locked = rowLock?.(row)
                      const showMove = onReorder || (reorderable && !locked)
                      return (
                        <>
                          {showMove && <>
                            <button title="Naik" className="text-slate-400 hover:text-slate-700 px-1" onClick={() => move(row, -1)}>↑</button>
                            <button title="Turun" className="text-slate-400 hover:text-slate-700 px-1" onClick={() => move(row, 1)}>↓</button>
                          </>}
                          {locked ? (
                            <>
                              <span title={locked} className="ml-3 align-middle text-slate-300">🔒</span>
                              <button className="ml-2 font-medium text-slate-400 hover:text-slate-500" onClick={() => notify(locked, 'info')}>Edit</button>
                            </>
                          ) : (
                            <>
                              <button className="ml-3 font-medium text-brand-600 hover:text-brand-700" onClick={() => startEdit(row)}>Edit</button>
                              <button className="ml-3 font-medium text-red-600 hover:text-red-700" onClick={() => remove(row)}>Hapus</button>
                            </>
                          )}
                        </>
                      )
                    })()}
                  </TableCell>
                )}
              </TableRow>
            ))}
          </TableBody>
        </Table>
      </div>
    </div>
  )
}

export { pillAktif }
