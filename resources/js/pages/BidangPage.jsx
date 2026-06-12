import { useState } from 'react'
import { Link } from 'react-router-dom'
import { api } from '../api/client'
import { getStoredUser } from '../api/auth'
import { useCachedData } from '../lib/useCachedData'
import { clearCache } from '../lib/cache'
import { notify } from '../lib/toast'
import { confirmDialog } from '../lib/confirm'
import RelationManager, { pillAktif } from '../components/RelationManager'
import { catLevelBadge } from './BidangDetailPage'
import { TableSkeleton } from '../components/Skeleton'
import Modal from '../components/Modal'

const empty = { name: '', description: '', is_active: true, sort_order: 0 }

export default function BidangPage() {
  const user = getStoredUser()
  const isAdmin = user?.role === 'admin'
  const { data, loading, refreshing, refetch } = useCachedData('bidangs:list', () =>
    api.get('/bidangs').then((r) => r.data))
  const items = data || []
  const { data: catData } = useCachedData('bidangs:categories', () =>
    api.get('/categories', { params: { active_only: 1 } }).then((r) => r.data))
  const categories = catData || []
  const [editing, setEditing] = useState(null)
  const [form, setForm] = useState(empty)
  const [error, setError] = useState('')

  function load() {
    clearCache('aktivitas:refs')
    return refetch()
  }

  function startNew() { setEditing('new'); setForm(empty); setError('') }
  function startEdit(it) { setEditing(it.id); setForm({ ...empty, ...it }); setError('') }
  function cancel() { setEditing(null); setForm(empty); setError('') }

  async function save(e) {
    e.preventDefault()
    setError('')
    try {
      if (editing === 'new') await api.post('/bidangs', form)
      else await api.patch(`/bidangs/${editing}`, form)
      cancel(); load(); notify('Unit tersimpan.')
    } catch (err) { setError(err?.response?.data?.message || 'Gagal menyimpan.') }
  }

  async function remove(id) {
    if (!(await confirmDialog({ title: 'Hapus unit', message: 'Hapus unit ini? Semua jenis layanan di dalamnya juga akan terhapus.' }))) return
    try { await api.delete(`/bidangs/${id}`); load(); notify('Unit dihapus.') }
    catch (err) { notify(err?.response?.data?.message || 'Gagal hapus.', 'error') }
  }

  return (
    <div className="space-y-4">
      <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
          <div className="flex items-center gap-2">
            <h1 className="page-title">Unit</h1>
            {refreshing && <span className="text-xs text-slate-400 animate-pulse">memperbarui…</span>}
          </div>
          <p className="page-sub mt-0.5">Unit utama: Sekretariat, Penanaman Modal, PTSP.</p>
        </div>
        {isAdmin && <button className="btn-primary" onClick={startNew}>+ Unit</button>}
      </div>

      <Modal open={!!editing} onClose={cancel} size="lg"
        title={editing === 'new' ? 'Tambah Unit' : 'Edit Unit'}>
        <form className="space-y-3" onSubmit={save}>
          <div className="grid grid-cols-1 md:grid-cols-2 gap-3">
            <div>
              <label className="label">Nama</label>
              <input className="input" required value={form.name} onChange={(e) => setForm({ ...form, name: e.target.value })} />
            </div>
            <div>
              <label className="label">Urutan</label>
              <input className="input" type="number" value={form.sort_order} onChange={(e) => setForm({ ...form, sort_order: +e.target.value })} />
            </div>
            <div className="md:col-span-2">
              <label className="label">Deskripsi</label>
              <input className="input" value={form.description || ''} onChange={(e) => setForm({ ...form, description: e.target.value })} />
            </div>
            <label className="inline-flex items-center gap-2 text-sm">
              <input type="checkbox" checked={!!form.is_active} onChange={(e) => setForm({ ...form, is_active: e.target.checked })} /> Aktif
            </label>
          </div>
          {error && <div className="text-xs text-red-600">{error}</div>}
          <div className="flex justify-end gap-2 pt-1">
            <button className="btn-ghost" type="button" onClick={cancel}>Batal</button>
            <button className="btn-primary" type="submit">Simpan</button>
          </div>
        </form>
      </Modal>

      <div className="card overflow-hidden">
        <div className="overflow-x-auto">
        <table className="data-table min-w-[640px]">
          <thead>
            <tr>
              <th>Nama</th>
              <th>Deskripsi</th>
              <th>Jenis Layanan</th>
              <th className="text-center">Aktif</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            {loading && <TableSkeleton rows={3} cols={5} />}
            {!loading && items.length === 0 && <tr><td className="text-slate-500 text-center py-8" colSpan={5}>Tidak ada data.</td></tr>}
            {items.map((it) => (
              <tr key={it.id}>
                <td className="font-medium text-slate-800">{it.name}</td>
                <td className="text-slate-600">{it.description || '-'}</td>
                <td className="text-slate-600 text-xs">
                  {(it.jenis_layanans || []).length === 0 ? '-' : `${it.jenis_layanans.length} jenis`}
                </td>
                <td className="text-center">{it.is_active ? <span className="pill bg-emerald-100 text-emerald-700">aktif</span> : <span className="pill bg-slate-100 text-slate-500">nonaktif</span>}</td>
                <td className="text-right whitespace-nowrap">
                  <Link to={`/bidangs/${it.id}`} className="font-medium text-brand-600 hover:text-brand-700">Kelola →</Link>
                  {isAdmin && <>
                    <button className="ml-3 font-medium text-slate-600 hover:text-slate-800" onClick={() => startEdit(it)}>Edit</button>
                    <button className="ml-3 font-medium text-red-600 hover:text-red-700" onClick={() => remove(it.id)}>Hapus</button>
                  </>}
                </td>
              </tr>
            ))}
          </tbody>
        </table>
        </div>
      </div>

      {isAdmin && (
        <RelationManager
          title="Jenis Layanan (Global / Ikut Kategori)"
          description="Layanan tidak khusus unit. Atur cakupan per bidang/sub di menu Jenis Layanan."
          endpoint="/jenis-layanans"
          scope={{}}
          clientFilter={(r) => { const l = r.scope_level || 'inherit'; return l === 'global' || l === 'inherit' }}
          canManage={isAdmin}
          createLabel="Jenis Layanan"
          columns={[
            { key: 'name', label: 'Nama', render: (r) => <span className="font-medium text-slate-800">{r.parent ? <span className="text-slate-400">{r.parent.name} › </span> : null}{r.name}</span> },
            { key: 'level', label: 'Tampil', render: catLevelBadge },
            { key: 'category', label: 'Kategori', render: (r) => r.category ? <span className="pill" style={{ background: (r.category.color || '#e2e8f0') + '22', color: r.category.color || '#475569' }}>{r.category.name}</span> : <span className="text-slate-300">—</span> },
            { key: 'is_active', label: 'Aktif', align: 'center', render: (r) => pillAktif(r.is_active) },
          ]}
          fields={[
            { name: 'name', label: 'Nama', type: 'text', required: true },
            { name: 'scope_level', label: 'Tingkat Tampil', type: 'select', default: 'global', options: [
              { value: 'inherit', label: 'Ikut Kategori' },
              { value: 'global', label: 'Global (semua unit)' },
            ] },
            { name: 'parent_id', label: 'Induk (opsional)', type: 'parent' },
            { name: 'category_id', label: 'Kategori', type: 'select', options: categories.map((c) => ({ value: c.id, label: c.name })) },
            { name: 'description', label: 'Deskripsi', type: 'text', colSpan: 2 },
            { name: 'is_active', label: 'Aktif', type: 'checkbox', default: true },
          ]}
        />
      )}
    </div>
  )
}
