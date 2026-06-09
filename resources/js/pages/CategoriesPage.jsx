import { useEffect, useState } from 'react'
import { api } from '../api/client'
import { getStoredUser } from '../api/auth'
import { notify } from '../lib/toast'
import { TableSkeleton } from '../components/Skeleton'

const empty = { name: '', color: '#3b82f6', is_violation: false, is_service: false, is_active: true, sort_order: 0, description: '' }

export default function CategoriesPage() {
  const user = getStoredUser()
  const isAdmin = user?.role === 'admin'
  const [items, setItems] = useState([])
  const [loading, setLoading] = useState(false)
  const [editing, setEditing] = useState(null)
  const [form, setForm] = useState(empty)
  const [error, setError] = useState('')

  async function load() {
    setLoading(true)
    try { const { data } = await api.get('/categories'); setItems(data) }
    finally { setLoading(false) }
  }
  useEffect(() => { load() }, [])

  function startNew() { setEditing('new'); setForm(empty); setError('') }
  function startEdit(cat) { setEditing(cat.id); setForm({ ...empty, ...cat }); setError('') }
  function cancel() { setEditing(null); setForm(empty); setError('') }

  async function save(e) {
    e.preventDefault()
    setError('')
    try {
      if (editing === 'new') await api.post('/categories', form)
      else await api.patch(`/categories/${editing}`, form)
      cancel()
      load()
      notify('Kategori tersimpan.')
    } catch (err) {
      setError(err?.response?.data?.message || 'Gagal menyimpan.')
    }
  }

  async function remove(id) {
    if (!confirm('Hapus kategori ini?')) return
    try { await api.delete(`/categories/${id}`); load(); notify('Kategori dihapus.') }
    catch (err) { notify(err?.response?.data?.message || 'Gagal hapus.', 'error') }
  }

  return (
    <div className="space-y-4">
      <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
          <h1 className="page-title">Kategori Laporan</h1>
          <p className="page-sub mt-0.5">Klasifikasi umum aktivitas (Pelayanan, Konsultasi, dll).</p>
        </div>
        {isAdmin && <button className="btn-primary" onClick={startNew}>+ Kategori</button>}
      </div>

      {editing && (
        <form className="card p-4 space-y-3" onSubmit={save}>
          <div className="grid grid-cols-1 md:grid-cols-2 gap-3">
            <div>
              <label className="label">Nama</label>
              <input className="input" required value={form.name} onChange={(e) => setForm({ ...form, name: e.target.value })} />
            </div>
            <div>
              <label className="label">Warna</label>
              <input className="input" type="color" value={form.color} onChange={(e) => setForm({ ...form, color: e.target.value })} />
            </div>
            <div className="md:col-span-2">
              <label className="label">Deskripsi</label>
              <textarea className="input" rows={2} value={form.description || ''} onChange={(e) => setForm({ ...form, description: e.target.value })} />
            </div>
            <label className="inline-flex items-center gap-2 text-sm">
              <input type="checkbox" checked={!!form.is_violation} onChange={(e) => setForm({ ...form, is_violation: e.target.checked })} /> Bisa input jumlah pelanggaran
            </label>
            <label className="inline-flex items-center gap-2 text-sm">
              <input type="checkbox" checked={!!form.is_service} onChange={(e) => setForm({ ...form, is_service: e.target.checked })} /> Kategori pelayanan (form lengkap)
            </label>
            <label className="inline-flex items-center gap-2 text-sm">
              <input type="checkbox" checked={!!form.is_active} onChange={(e) => setForm({ ...form, is_active: e.target.checked })} /> Aktif
            </label>
          </div>
          {error && <div className="text-xs text-red-600">{error}</div>}
          <div className="flex gap-2">
            <button className="btn-primary" type="submit">Simpan</button>
            <button className="btn-ghost" type="button" onClick={cancel}>Batal</button>
          </div>
        </form>
      )}

      <div className="card overflow-hidden">
        <div className="overflow-x-auto">
        <table className="data-table min-w-[720px]">
          <thead>
            <tr><th>Nama</th><th className="text-center">Warna</th><th className="text-center">Input Pelanggaran</th><th className="text-center">Pelayanan</th><th className="text-center">Aktif</th><th></th></tr>
          </thead>
          <tbody>
            {loading && <TableSkeleton rows={4} cols={6} />}
            {!loading && items.length === 0 && <tr><td className="text-slate-500 text-center py-8" colSpan={6}>Tidak ada data.</td></tr>}
            {items.map((c) => (
              <tr key={c.id}>
                <td className="font-medium text-slate-800">{c.name}</td>
                <td className="text-center"><span className="inline-block w-5 h-5 rounded ring-1 ring-slate-200" style={{ background: c.color }} /></td>
                <td className="text-center">{c.is_violation ? <span className="pill bg-red-100 text-red-700">YA</span> : <span className="text-slate-300">—</span>}</td>
                <td className="text-center">{c.is_service ? <span className="pill bg-sky-100 text-sky-700">YA</span> : <span className="text-slate-300">—</span>}</td>
                <td className="text-center">{c.is_active ? <span className="pill bg-emerald-100 text-emerald-700">aktif</span> : <span className="pill bg-slate-100 text-slate-500">nonaktif</span>}</td>
                <td className="text-right whitespace-nowrap">
                  {isAdmin && <>
                    <button className="font-medium text-brand-600 hover:text-brand-700" onClick={() => startEdit(c)}>Edit</button>
                    <button className="ml-3 font-medium text-red-600 hover:text-red-700" onClick={() => remove(c.id)}>Hapus</button>
                  </>}
                </td>
              </tr>
            ))}
          </tbody>
        </table>
        </div>
      </div>
    </div>
  )
}
