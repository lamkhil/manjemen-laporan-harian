import { useEffect, useState } from 'react'
import { api } from '../api/client'
import { getStoredUser } from '../api/auth'

const empty = { name: '', bidang_id: '', description: '', is_active: true, sort_order: 0 }

export default function SubBidangPage() {
  const user = getStoredUser()
  const isAdmin = user?.role === 'admin'
  const isKoordBidang = user?.role === 'koordinator_bidang'
  const isKoordSub = user?.role === 'koordinator_subbidang'
  const canCreate = isAdmin || isKoordBidang

  const [items, setItems] = useState([])
  const [bidangs, setBidangs] = useState([])
  const [loading, setLoading] = useState(false)
  const [editing, setEditing] = useState(null)
  const [form, setForm] = useState(empty)
  const [error, setError] = useState('')

  function canEdit(it) {
    if (isAdmin) return true
    if (isKoordBidang) return it.bidang_id === user.bidang_id
    if (isKoordSub) return it.id === user.default_sub_bidang_id
    return false
  }
  function canDelete(it) {
    if (isAdmin) return true
    if (isKoordBidang) return it.bidang_id === user.bidang_id
    return false
  }

  async function load() {
    setLoading(true)
    try {
      const params = isAdmin ? {} : { mine: 1 }
      const [a, b] = await Promise.all([
        api.get('/sub-bidangs', { params }),
        api.get('/bidangs', { params: { active_only: 1 } }),
      ])
      setItems(a.data)
      setBidangs(b.data)
    } finally { setLoading(false) }
  }
  useEffect(() => { load() }, [])

  function startNew() {
    setEditing('new')
    setForm({ ...empty, bidang_id: isKoordBidang ? (user.bidang_id || '') : '' })
    setError('')
  }
  function startEdit(it) { setEditing(it.id); setForm({ ...empty, ...it, bidang_id: it.bidang_id || '' }); setError('') }
  function cancel() { setEditing(null); setForm(empty); setError('') }

  async function save(e) {
    e.preventDefault()
    setError('')
    try {
      const payload = { ...form, bidang_id: form.bidang_id || null }
      if (editing === 'new') await api.post('/sub-bidangs', payload)
      else await api.patch(`/sub-bidangs/${editing}`, payload)
      cancel(); load()
    } catch (err) {
      setError(err?.response?.data?.message || 'Gagal menyimpan.')
    }
  }

  async function remove(id) {
    if (!confirm('Hapus sub bidang ini?')) return
    try { await api.delete(`/sub-bidangs/${id}`); load() }
    catch (err) { alert(err?.response?.data?.message || 'Gagal hapus.') }
  }

  return (
    <div className="space-y-4">
      <div className="flex items-center justify-between">
        <div>
          <h1 className="text-xl font-bold">Sub Bidang</h1>
          <p className="text-sm text-slate-500">Unit pelayanan di bawah Bidang (cth. Klinik Investasi, SPP Nambangan).</p>
        </div>
        {canCreate && <button className="btn-primary" onClick={startNew}>+ Sub Bidang</button>}
      </div>

      {editing && (
        <form className="card p-4 space-y-3" onSubmit={save}>
          <div className="grid grid-cols-1 md:grid-cols-2 gap-3">
            <div>
              <label className="label">Nama</label>
              <input className="input" required value={form.name} onChange={(e) => setForm({ ...form, name: e.target.value })} />
            </div>
            <div>
              <label className="label">Unit / Bidang</label>
              <select className="input" value={form.bidang_id} disabled={!isAdmin}
                onChange={(e) => setForm({ ...form, bidang_id: e.target.value })}>
                <option value="">— Tanpa unit —</option>
                {bidangs.map(b => <option key={b.id} value={b.id}>{b.name}</option>)}
              </select>
            </div>
            <div className="md:col-span-2">
              <label className="label">Deskripsi</label>
              <input className="input" value={form.description || ''} onChange={(e) => setForm({ ...form, description: e.target.value })} />
            </div>
            <div>
              <label className="label">Urutan</label>
              <input className="input" type="number" value={form.sort_order} onChange={(e) => setForm({ ...form, sort_order: +e.target.value })} />
            </div>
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
        <table className="w-full text-sm min-w-[720px]">
          <thead className="bg-slate-50 text-slate-600">
            <tr>
              <th className="text-left p-3">Nama</th>
              <th className="text-left p-3">Unit</th>
              <th className="text-left p-3">Loket</th>
              <th className="p-3">Aktif</th>
              <th className="p-3"></th>
            </tr>
          </thead>
          <tbody>
            {loading && <tr><td className="p-3 text-slate-500" colSpan={5}>Memuat…</td></tr>}
            {!loading && items.length === 0 && <tr><td className="p-3 text-slate-500" colSpan={5}>Tidak ada data.</td></tr>}
            {items.map((it) => (
              <tr key={it.id} className="border-t border-slate-100">
                <td className="p-3 font-medium">{it.name}</td>
                <td className="p-3 text-slate-600">{it.bidang?.name || '-'}</td>
                <td className="p-3 text-slate-600 text-xs">
                  {(it.lokets || []).map(l => l.name).join(', ') || '-'}
                </td>
                <td className="p-3 text-center">{it.is_active ? <span className="pill bg-emerald-100 text-emerald-700">aktif</span> : <span className="pill bg-slate-100">nonaktif</span>}</td>
                <td className="p-3 text-right whitespace-nowrap">
                  {canEdit(it) && <button className="text-brand-600 mr-3" onClick={() => startEdit(it)}>Edit</button>}
                  {canDelete(it) && <button className="text-red-600" onClick={() => remove(it.id)}>Hapus</button>}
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
