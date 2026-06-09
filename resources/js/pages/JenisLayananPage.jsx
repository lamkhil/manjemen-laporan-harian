import { useEffect, useState } from 'react'
import { api } from '../api/client'
import { getStoredUser } from '../api/auth'

const empty = {
  name: '', description: '', is_active: true, sort_order: 0,
  category_id: '', cakupan: 'bidang', bidang_id: '', sub_bidang_id: '',
}

function cakupanOf(it) {
  if (it.sub_bidang_id) return 'subbidang'
  if (it.bidang_id) return 'bidang'
  return 'global'
}

export default function JenisLayananPage() {
  const user = getStoredUser()
  const isAdmin = user?.role === 'admin'
  const isKoordBidang = user?.role === 'koordinator_bidang'
  const isKoordSub = user?.role === 'koordinator_subbidang'
  const canManage = isAdmin || isKoordBidang || isKoordSub

  const [items, setItems] = useState([])
  const [bidangs, setBidangs] = useState([])
  const [subBidangs, setSubBidangs] = useState([])
  const [categories, setCategories] = useState([])
  const [loading, setLoading] = useState(false)
  const [editing, setEditing] = useState(null)
  const [form, setForm] = useState(empty)
  const [error, setError] = useState('')
  const [filterBidang, setFilterBidang] = useState('')

  function canEdit(it) {
    if (isAdmin) return true
    if (isKoordBidang) return it.bidang_id === user.bidang_id || it.sub_bidang?.bidang_id === user.bidang_id
    if (isKoordSub) return it.sub_bidang_id === user.default_sub_bidang_id
    return false
  }

  async function load() {
    setLoading(true)
    try {
      const scope = isAdmin ? {} : { mine: 1 }
      const params = filterBidang ? { ...scope, bidang_id: filterBidang } : scope
      const [a, b, c, d] = await Promise.all([
        api.get('/jenis-layanans', { params }),
        api.get('/bidangs', { params: { active_only: 1 } }),
        api.get('/sub-bidangs', { params: { ...scope, active_only: 1 } }),
        api.get('/categories', { params: { active_only: 1 } }),
      ])
      setItems(a.data); setBidangs(b.data); setSubBidangs(c.data); setCategories(d.data)
    } finally { setLoading(false) }
  }
  useEffect(() => { load() }, [filterBidang])

  function defaultCakupan() {
    if (isKoordSub) return 'subbidang'
    return 'bidang'
  }

  function startNew() {
    setEditing('new')
    setForm({
      ...empty,
      cakupan: defaultCakupan(),
      bidang_id: isKoordBidang ? (user.bidang_id || '') : (filterBidang || ''),
      sub_bidang_id: isKoordSub ? (user.default_sub_bidang_id || '') : '',
    })
    setError('')
  }
  function startEdit(it) {
    setEditing(it.id)
    setForm({
      ...empty, ...it,
      category_id: it.category_id || '',
      cakupan: cakupanOf(it),
      bidang_id: it.bidang_id || '',
      sub_bidang_id: it.sub_bidang_id || '',
    })
    setError('')
  }
  function cancel() { setEditing(null); setForm(empty); setError('') }

  function buildPayload() {
    const p = {
      name: form.name,
      description: form.description || null,
      is_active: form.is_active,
      sort_order: form.sort_order,
      category_id: form.category_id || null,
      bidang_id: null,
      sub_bidang_id: null,
    }
    if (form.cakupan === 'bidang') p.bidang_id = form.bidang_id || null
    if (form.cakupan === 'subbidang') p.sub_bidang_id = form.sub_bidang_id || null
    return p
  }

  async function save(e) {
    e.preventDefault()
    setError('')
    try {
      const payload = buildPayload()
      if (editing === 'new') await api.post('/jenis-layanans', payload)
      else await api.patch(`/jenis-layanans/${editing}`, payload)
      cancel(); load()
    } catch (err) { setError(err?.response?.data?.message || 'Gagal menyimpan.') }
  }

  async function remove(id) {
    if (!confirm('Hapus jenis layanan ini?')) return
    try { await api.delete(`/jenis-layanans/${id}`); load() }
    catch (err) { alert(err?.response?.data?.message || 'Gagal hapus.') }
  }

  return (
    <div className="space-y-4">
      <div className="flex items-center justify-between gap-2">
        <div>
          <h1 className="text-xl font-bold">Jenis Layanan</h1>
          <p className="text-sm text-slate-500">Layanan spesifik (global, per unit, atau per sub bidang) — tiap layanan punya kategori.</p>
        </div>
        <div className="flex gap-2">
          {isAdmin && (
            <select className="input" value={filterBidang} onChange={(e) => setFilterBidang(e.target.value)}>
              <option value="">Semua unit</option>
              {bidangs.map(b => <option key={b.id} value={b.id}>{b.name}</option>)}
            </select>
          )}
          {canManage && <button className="btn-primary" onClick={startNew}>+ Jenis Layanan</button>}
        </div>
      </div>

      {editing && (
        <form className="card p-4 space-y-3" onSubmit={save}>
          <div className="grid grid-cols-1 md:grid-cols-2 gap-3">
            <div>
              <label className="label">Nama</label>
              <input className="input" required value={form.name} onChange={(e) => setForm({ ...form, name: e.target.value })} />
            </div>
            <div>
              <label className="label">Kategori</label>
              <select className="input" value={form.category_id} onChange={(e) => setForm({ ...form, category_id: e.target.value })}>
                <option value="">— Pilih kategori —</option>
                {categories.map(c => <option key={c.id} value={c.id}>{c.name}</option>)}
              </select>
            </div>
            <div>
              <label className="label">Cakupan</label>
              <select className="input" value={form.cakupan} disabled={isKoordSub}
                onChange={(e) => setForm({ ...form, cakupan: e.target.value })}>
                {isAdmin && <option value="global">Global (semua unit)</option>}
                {(isAdmin || isKoordBidang) && <option value="bidang">Per Unit / Bidang</option>}
                <option value="subbidang">Spesifik Sub Bidang</option>
              </select>
            </div>
            {form.cakupan === 'bidang' && (
              <div>
                <label className="label">Unit / Bidang</label>
                <select className="input" required value={form.bidang_id} disabled={isKoordBidang}
                  onChange={(e) => setForm({ ...form, bidang_id: e.target.value })}>
                  <option value="">Pilih unit…</option>
                  {bidangs.map(b => <option key={b.id} value={b.id}>{b.name}</option>)}
                </select>
              </div>
            )}
            {form.cakupan === 'subbidang' && (
              <div>
                <label className="label">Sub Bidang</label>
                <select className="input" required value={form.sub_bidang_id} disabled={isKoordSub}
                  onChange={(e) => setForm({ ...form, sub_bidang_id: e.target.value })}>
                  <option value="">Pilih sub bidang…</option>
                  {subBidangs.map(s => <option key={s.id} value={s.id}>{s.name}</option>)}
                </select>
              </div>
            )}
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
        <table className="w-full text-sm min-w-[760px]">
          <thead className="bg-slate-50 text-slate-600">
            <tr>
              <th className="text-left p-3">Nama</th>
              <th className="text-left p-3">Kategori</th>
              <th className="text-left p-3">Cakupan</th>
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
                <td className="p-3">
                  {it.category
                    ? <span className="pill" style={{ background: (it.category.color || '#e2e8f0') + '22', color: it.category.color || '#475569' }}>{it.category.name}</span>
                    : <span className="text-slate-400">-</span>}
                </td>
                <td className="p-3 text-slate-600 text-xs">
                  {it.sub_bidang ? `Sub: ${it.sub_bidang.name}` : it.bidang ? `Unit: ${it.bidang.name}` : 'Global'}
                </td>
                <td className="p-3 text-center">{it.is_active ? <span className="pill bg-emerald-100 text-emerald-700">aktif</span> : <span className="pill bg-slate-100">nonaktif</span>}</td>
                <td className="p-3 text-right whitespace-nowrap">
                  {canEdit(it) && <>
                    <button className="text-brand-600 mr-3" onClick={() => startEdit(it)}>Edit</button>
                    <button className="text-red-600" onClick={() => remove(it.id)}>Hapus</button>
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
