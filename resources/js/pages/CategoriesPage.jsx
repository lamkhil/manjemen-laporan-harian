import { useState } from 'react'
import { api } from '../api/client'
import { getStoredUser } from '../api/auth'
import { useCachedData } from '../lib/useCachedData'
import { clearCache } from '../lib/cache'
import { notify } from '../lib/toast'
import { confirmDialog } from '../lib/confirm'
import { TableSkeleton } from '../components/Skeleton'
import Modal from '../components/Modal'
import CheckList from '../components/CheckList'
import { Button } from '@/ui/button'
import { Input } from '@/ui/input'
import { Textarea } from '@/ui/textarea'
import { Badge } from '@/ui/badge'
import { Table, TableHeader, TableBody, TableRow, TableHead, TableCell } from '@/ui/table'

const empty = { name: '', color: '#3b82f6', scope_level: 'global', bidang_ids: [], sub_bidang_ids: [], is_violation: false, is_service: false, is_perizinan: false, is_count_only: false, is_active: true, sort_order: 0, description: '' }

export default function CategoriesPage() {
  const user = getStoredUser()
  const isAdmin = user?.role === 'admin'
  const { data, loading, refreshing, refetch } = useCachedData('categories:list', () =>
    api.get('/categories').then((r) => r.data))
  const items = data || []
  const { data: bidangs = [] } = useCachedData('categories:bidangs', () =>
    api.get('/bidangs', { params: { active_only: 1 } }).then((r) => r.data))
  const { data: subBidangs = [] } = useCachedData('categories:subbidangs', () =>
    api.get('/sub-bidangs', { params: { active_only: 1 } }).then((r) => r.data))
  const [editing, setEditing] = useState(null)
  const [form, setForm] = useState(empty)
  const [error, setError] = useState('')

  function load() {
    clearCache('aktivitas:refs') // select kategori di halaman aktivitas ikut diperbarui
    return refetch()
  }

  function startNew() { setEditing('new'); setForm(empty); setError('') }
  function startEdit(cat) {
    setEditing(cat.id)
    setForm({
      ...empty,
      ...cat,
      scope_level: cat.scope_level || 'global',
      bidang_ids: (cat.bidangs || []).map((b) => b.id),
      sub_bidang_ids: (cat.sub_bidangs || []).map((s) => s.id),
    })
    setError('')
  }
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
    if (!(await confirmDialog({ title: 'Hapus kategori', message: 'Hapus kategori ini?' }))) return
    try { await api.delete(`/categories/${id}`); load(); notify('Kategori dihapus.') }
    catch (err) { notify(err?.response?.data?.message || 'Gagal hapus.', 'error') }
  }

  return (
    <div className="space-y-4">
      <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
          <div className="flex items-center gap-2">
            <h1 className="page-title">Kategori Laporan</h1>
            {refreshing && <span className="text-xs text-slate-400 animate-pulse">memperbarui…</span>}
          </div>
          <p className="page-sub mt-0.5">Klasifikasi umum aktivitas (Pelayanan, Konsultasi, dll).</p>
        </div>
        {isAdmin && <Button onClick={startNew}>+ Kategori</Button>}
      </div>

      <Modal open={!!editing} onClose={cancel} size="lg"
        title={editing === 'new' ? 'Tambah Kategori' : 'Edit Kategori'}>
        <form className="space-y-3" onSubmit={save}>
          <div className="grid grid-cols-1 md:grid-cols-2 gap-3">
            <div>
              <label className="label">Nama</label>
              <Input required value={form.name} onChange={(e) => setForm({ ...form, name: e.target.value })} />
            </div>
            <div>
              <label className="label">Warna</label>
              <Input type="color" value={form.color} onChange={(e) => setForm({ ...form, color: e.target.value })} />
            </div>
            <div className="md:col-span-2">
              <label className="label">Tingkat Tampil</label>
              <div className="flex flex-wrap gap-1">
                {[['global', 'Global (semua unit)'], ['bidang', 'Per Bidang'], ['sub_bidang', 'Per Sub Bidang']].map(([v, lbl]) => (
                  <Button key={v} type="button" size="sm" variant={form.scope_level === v ? 'default' : 'outline'} onClick={() => setForm({ ...form, scope_level: v })}>{lbl}</Button>
                ))}
              </div>
              <p className="text-[11px] text-slate-400 mt-1">Global = berlaku di semua unit. Per Bidang/Sub Bidang = pilih satu atau beberapa.</p>
            </div>
            {form.scope_level === 'bidang' && (
              <div className="md:col-span-2">
                <CheckList label="Pilih Bidang (boleh lebih dari satu)" options={bidangs}
                  selected={form.bidang_ids} onChange={(ids) => setForm({ ...form, bidang_ids: ids })} />
              </div>
            )}
            {form.scope_level === 'sub_bidang' && (
              <div className="md:col-span-2">
                <CheckList label="Pilih Sub Bidang (boleh lintas unit)" options={subBidangs}
                  selected={form.sub_bidang_ids} onChange={(ids) => setForm({ ...form, sub_bidang_ids: ids })} />
              </div>
            )}
            <div className="md:col-span-2">
              <label className="label">Deskripsi</label>
              <Textarea rows={2} value={form.description || ''} onChange={(e) => setForm({ ...form, description: e.target.value })} />
            </div>
            <label className="inline-flex items-center gap-2 text-sm">
              <input type="checkbox" checked={!!form.is_violation} onChange={(e) => setForm({ ...form, is_violation: e.target.checked })} /> Bisa input jumlah pelanggaran
            </label>
            <label className="inline-flex items-center gap-2 text-sm">
              <input type="checkbox" checked={!!form.is_service} onChange={(e) => setForm({ ...form, is_service: e.target.checked })} /> Kategori pelayanan (form lengkap)
            </label>
            <label className="inline-flex items-center gap-2 text-sm">
              <input type="checkbox" checked={!!form.is_perizinan} onChange={(e) => setForm({ ...form, is_perizinan: e.target.checked })} /> Kategori perizinan (input 4 tahap proses)
            </label>
            <label className="inline-flex items-center gap-2 text-sm">
              <input type="checkbox" checked={!!form.is_count_only} onChange={(e) => setForm({ ...form, is_count_only: e.target.checked })} /> Kategori rekap jumlah (cukup pilih layanan + jumlah)
            </label>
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

      <div className="card overflow-hidden">
        <div className="overflow-x-auto">
        <Table className="min-w-[720px]">
          <TableHeader>
            <TableRow><TableHead>Nama</TableHead><TableHead>Cakupan</TableHead><TableHead className="text-center">Warna</TableHead><TableHead className="text-center">Input Pelanggaran</TableHead><TableHead className="text-center">Pelayanan</TableHead><TableHead className="text-center">Aktif</TableHead><TableHead></TableHead></TableRow>
          </TableHeader>
          <TableBody>
            {loading && <TableSkeleton rows={4} cols={7} />}
            {!loading && items.length === 0 && <TableRow><TableCell className="py-8 text-center text-slate-500" colSpan={7}>Tidak ada data.</TableCell></TableRow>}
            {items.map((c) => (
              <TableRow key={c.id}>
                <TableCell className="font-medium text-slate-800">{c.name}</TableCell>
                <TableCell className="text-xs text-slate-500">
                  {c.scope_level === 'bidang'
                    ? <>Bidang: {(c.bidangs || []).map((b) => b.name).join(', ') || '—'}</>
                    : c.scope_level === 'sub_bidang'
                      ? <>Sub: {(c.sub_bidangs || []).map((s) => s.name).join(', ') || '—'}</>
                      : <Badge variant="secondary">Global</Badge>}
                </TableCell>
                <TableCell className="text-center"><span className="inline-block h-5 w-5 rounded ring-1 ring-slate-200" style={{ background: c.color }} /></TableCell>
                <TableCell className="text-center">{c.is_violation ? <Badge variant="destructive">YA</Badge> : <span className="text-slate-300">—</span>}</TableCell>
                <TableCell className="text-center">{c.is_service ? <Badge className="bg-sky-100 text-sky-700">YA</Badge> : <span className="text-slate-300">—</span>}</TableCell>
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
