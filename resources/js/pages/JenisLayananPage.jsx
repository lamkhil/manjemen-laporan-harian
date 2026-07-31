import { useState } from 'react'
import { api } from '../api/client'
import { getStoredUser } from '../api/auth'
import { useCachedData } from '../lib/useCachedData'
import { clearCache } from '../lib/cache'
import { notify } from '../lib/toast'
import { confirmDialog } from '../lib/confirm'
import { TableSkeleton } from '../components/Skeleton'
import Modal from '../components/Modal'
import Select from '../components/Select'
import CheckList from '../components/CheckList'
import { Button } from '@/ui/button'
import { Input } from '@/ui/input'
import { Badge } from '@/ui/badge'
import { Table, TableHeader, TableBody, TableRow, TableHead, TableCell } from '@/ui/table'
import { catLevelBadge } from './BidangDetailPage'

const empty = {
  name: '', scope_level: 'inherit', bidang_ids: [], sub_bidang_ids: [],
  category_id: '', parent_id: '', description: '', is_active: true, sort_order: 0,
}

const LEVELS = [
  ['inherit', 'Ikut Kategori'],
  ['global', 'Global'],
  ['bidang', 'Per Bidang'],
  ['sub_bidang', 'Per Sub Bidang'],
]

export default function JenisLayananPage() {
  const user = getStoredUser()
  const isAdmin = user?.role === 'admin'

  const { data, loading, refreshing, refetch } = useCachedData('jenislayanan:list', () =>
    api.get('/jenis-layanans').then((r) => r.data))
  const items = data || []
  const { data: bidangs = [] } = useCachedData('jenislayanan:bidangs', () =>
    api.get('/bidangs', { params: { active_only: 1 } }).then((r) => r.data))
  const { data: subBidangs = [] } = useCachedData('jenislayanan:subbidangs', () =>
    api.get('/sub-bidangs', { params: { active_only: 1 } }).then((r) => r.data))
  const { data: categories = [] } = useCachedData('jenislayanan:categories', () =>
    api.get('/categories', { params: { active_only: 1 } }).then((r) => r.data))

  const [editing, setEditing] = useState(null)
  const [form, setForm] = useState(empty)
  const [error, setError] = useState('')
  const [search, setSearch] = useState('')

  function load() {
    clearCache('aktivitas:refs')
    return refetch()
  }

  function startNew() { setEditing('new'); setForm(empty); setError('') }
  function startEdit(jl) {
    setEditing(jl.id)
    setForm({
      ...empty,
      ...jl,
      scope_level: jl.scope_level || 'inherit',
      bidang_ids: (jl.bidangs || []).map((b) => b.id),
      sub_bidang_ids: (jl.sub_bidangs || []).map((s) => s.id),
      category_id: jl.category_id || '',
      parent_id: jl.parent_id || '',
    })
    setError('')
  }
  function cancel() { setEditing(null); setForm(empty); setError('') }

  async function save(e) {
    e.preventDefault()
    setError('')
    try {
      const payload = { ...form }
      Object.keys(payload).forEach((k) => { if (payload[k] === '') payload[k] = null })
      if (editing === 'new') await api.post('/jenis-layanans', payload)
      else await api.patch(`/jenis-layanans/${editing}`, payload)
      cancel(); load(); notify('Jenis layanan tersimpan.')
    } catch (err) {
      const errs = err?.response?.data?.errors
      setError(errs ? Object.values(errs).flat().join(', ') : (err?.response?.data?.message || 'Gagal menyimpan.'))
    }
  }

  async function remove(id) {
    if (!(await confirmDialog({ title: 'Hapus jenis layanan', message: 'Hapus jenis layanan ini?' }))) return
    try { await api.delete(`/jenis-layanans/${id}`); load(); notify('Jenis layanan dihapus.') }
    catch (err) { notify(err?.response?.data?.message || 'Gagal hapus.', 'error') }
  }

  const hasParent = !!form.parent_id
  const parentOptions = items
    .filter((i) => i.id !== editing && !i.parent_id)
    .map((i) => ({ value: i.id, label: i.name }))
  const filtered = search
    ? items.filter((i) => i.name.toLowerCase().includes(search.toLowerCase()))
    : items

  return (
    <div className="space-y-4">
      <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
          <div className="flex items-center gap-2">
            <h1 className="page-title">Jenis Layanan</h1>
            {refreshing && <span className="text-xs text-slate-400 animate-pulse">memperbarui…</span>}
          </div>
          <p className="page-sub mt-0.5">Kelola semua jenis layanan & cakupannya (ikut kategori / global / bidang / sub bidang).</p>
        </div>
        {isAdmin && <Button onClick={startNew}>+ Jenis Layanan</Button>}
      </div>

      <Modal open={!!editing} onClose={cancel} size="lg"
        title={editing === 'new' ? 'Tambah Jenis Layanan' : 'Edit Jenis Layanan'}>
        <form className="space-y-3" onSubmit={save}>
          <div className="grid grid-cols-1 md:grid-cols-2 gap-3">
            <div>
              <label className="label">Nama</label>
              <Input required value={form.name} onChange={(e) => setForm({ ...form, name: e.target.value })} />
            </div>
            <div>
              <label className="label">Kategori</label>
              <Select value={form.category_id || ''} placeholder="— Tanpa kategori —" clearable
                options={categories.map((c) => ({ value: c.id, label: c.name }))}
                onChange={(v) => setForm({ ...form, category_id: v })} />
            </div>
            <div>
              <label className="label">Induk <span className="text-slate-400 font-normal">(opsional)</span></label>
              <Select value={form.parent_id || ''} placeholder="— Tanpa induk —" clearable
                options={parentOptions} onChange={(v) => setForm({ ...form, parent_id: v })} />
            </div>
            <div>
              <label className="label">Urutan</label>
              <Input type="number" value={form.sort_order} onChange={(e) => setForm({ ...form, sort_order: +e.target.value })} />
            </div>

            <div className="md:col-span-2">
              <label className="label">Tingkat Tampil</label>
              {hasParent ? (
                <p className="text-xs text-slate-500">Mengikuti cakupan induknya.</p>
              ) : (
                <>
                  <div className="flex flex-wrap gap-1">
                    {LEVELS.map(([v, lbl]) => (
                      <Button key={v} type="button" size="sm" variant={form.scope_level === v ? 'default' : 'outline'} onClick={() => setForm({ ...form, scope_level: v })}>{lbl}</Button>
                    ))}
                  </div>
                  <p className="text-[11px] text-slate-400 mt-1">Ikut Kategori = tampil mengikuti cakupan kategorinya. Global = semua unit.</p>
                </>
              )}
            </div>
            {!hasParent && form.scope_level === 'bidang' && (
              <div className="md:col-span-2">
                <CheckList label="Pilih Bidang (boleh lebih dari satu)" options={bidangs}
                  selected={form.bidang_ids} onChange={(ids) => setForm({ ...form, bidang_ids: ids })} />
              </div>
            )}
            {!hasParent && form.scope_level === 'sub_bidang' && (
              <div className="md:col-span-2">
                <CheckList label="Pilih Sub Bidang (boleh lintas unit)" options={subBidangs}
                  selected={form.sub_bidang_ids} onChange={(ids) => setForm({ ...form, sub_bidang_ids: ids })} />
              </div>
            )}

            <div className="md:col-span-2">
              <label className="label">Deskripsi</label>
              <Input value={form.description || ''} onChange={(e) => setForm({ ...form, description: e.target.value })} />
            </div>
            <label className="inline-flex items-center gap-2 text-sm">
              <input type="checkbox" checked={!!form.is_active} onChange={(e) => setForm({ ...form, is_active: e.target.checked })} /> Aktif
            </label>
          </div>
          {error && <div className="text-xs text-red-600">{error}</div>}
          <div className="flex justify-end gap-2 pt-1">
            <Button variant="outline" type="button" onClick={cancel}>Batal</Button>
            <Button type="submit">Simpan</Button>
          </div>
        </form>
      </Modal>

      <div className="card p-3">
        <Input placeholder="Cari jenis layanan…" value={search} onChange={(e) => setSearch(e.target.value)} />
      </div>

      <div className="card overflow-hidden">
        <div className="overflow-x-auto">
          <Table className="min-w-[720px]">
            <TableHeader>
              <TableRow><TableHead>Nama</TableHead><TableHead>Tingkat Tampil</TableHead><TableHead>Kategori</TableHead><TableHead className="text-center">Aktif</TableHead><TableHead></TableHead></TableRow>
            </TableHeader>
            <TableBody>
              {loading && <TableSkeleton rows={5} cols={5} />}
              {!loading && filtered.length === 0 && <TableRow><TableCell className="py-8 text-center text-slate-500" colSpan={5}>Tidak ada data.</TableCell></TableRow>}
              {filtered.map((c) => (
                <TableRow key={c.id}>
                  <TableCell className="font-medium text-slate-800">{c.parent ? <span className="text-slate-400">{c.parent.name} › </span> : null}{c.name}</TableCell>
                  <TableCell>{catLevelBadge(c)}</TableCell>
                  <TableCell className="text-xs">{c.category ? <span className="pill" style={{ background: (c.category.color || '#e2e8f0') + '22', color: c.category.color || '#475569' }}>{c.category.name}</span> : <span className="text-slate-300">—</span>}</TableCell>
                  <TableCell className="text-center">{c.is_active ? <Badge variant="success">aktif</Badge> : <Badge variant="secondary">nonaktif</Badge>}</TableCell>
                  <TableCell className="whitespace-nowrap text-right">
                    {isAdmin && <>
                      <button className="font-medium text-brand-600 hover:text-brand-700" onClick={() => startEdit(c)}>Edit</button>
                      <button className="ml-3 font-medium text-red-600 hover:text-red-700" onClick={() => remove(c.id)}>Hapus</button>
                    </>}
                  </TableCell>
                </TableRow>
              ))}
            </TableBody>
          </Table>
        </div>
      </div>
    </div>
  )
}
