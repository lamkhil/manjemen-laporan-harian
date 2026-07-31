import { useRef, useState } from 'react'
import { api } from '../api/client'
import { getStoredUser, isAdmin as isAdminFn, canManageMaster, roleLabel } from '../api/auth'
import { downloadFile } from '../api/download'
import { useCachedData } from '../lib/useCachedData'
import { notify } from '../lib/toast'
import { confirmDialog } from '../lib/confirm'
import { TableSkeleton } from '../components/Skeleton'
import Select from '../components/Select'
import Modal from '../components/Modal'
import { Button } from '@/ui/button'
import { Input } from '@/ui/input'
import { Badge } from '@/ui/badge'
import { Table, TableHeader, TableBody, TableRow, TableHead, TableCell } from '@/ui/table'
import { cn } from '@/lib/utils'

const empty = { name: '', nip: '', email: '', password: '', role: 'staff', bidang_id: '', default_sub_bidang_id: '', default_loket_id: '' }

const ROLE_OPTIONS = [
  ['staff', 'Staff'],
  ['koordinator_bidang', 'Koordinator Bidang'],
  ['koordinator_subbidang', 'Koordinator Sub Bidang'],
  ['admin', 'Administrator'],
]

const ROLE_BADGE = {
  admin: 'bg-violet-100 text-violet-700',
  koordinator_bidang: 'bg-blue-100 text-blue-700',
  koordinator_subbidang: 'bg-teal-100 text-teal-700',
  staff: 'bg-slate-100 text-slate-600',
  user: 'bg-slate-100 text-slate-600',
}

export default function UsersPage() {
  const me = getStoredUser()
  const isAdmin = isAdminFn(me)
  const canManage = canManageMaster(me)
  const [search, setSearch] = useState('')

  const { data, loading, refreshing, refetch } = useCachedData(`users:list:${search}`, () =>
    canManage
      ? api.get('/users', { params: { search, per_page: 100 } }).then((r) => r.data?.data || [])
      : Promise.resolve([]))
  const items = data || []

  const { data: master } = useCachedData('users:master', async () => {
    if (!canManage) return { subBidangs: [], lokets: [], bidangs: [] }
    const [a, b, c] = await Promise.all([
      api.get('/sub-bidangs', { params: { active_only: 1 } }).then((r) => r.data),
      api.get('/lokets', { params: { active_only: 1 } }).then((r) => r.data),
      api.get('/bidangs', { params: { active_only: 1 } }).then((r) => r.data),
    ])
    return { subBidangs: a, lokets: b, bidangs: c }
  })
  const subBidangs = master?.subBidangs || []
  const lokets = master?.lokets || []
  const bidangs = master?.bidangs || []

  const [editing, setEditing] = useState(null)
  const [form, setForm] = useState(empty)
  const [error, setError] = useState('')
  const [importing, setImporting] = useState(false)
  const [importResult, setImportResult] = useState(null)
  const fileRef = useRef(null)

  const load = refetch

  if (!canManage) {
    return <div className="card p-6 text-sm text-slate-500">Anda tidak memiliki akses mengelola pegawai.</div>
  }

  // Koordinator: unit dikunci ke unit mereka & peran selalu staff (ditegakkan backend juga).
  const lockedBidang = isAdmin ? '' : (me?.bidang_id || '')
  function startNew() {
    setEditing('new')
    setForm(isAdmin ? empty : { ...empty, role: 'staff', bidang_id: me?.bidang_id || '', default_sub_bidang_id: me?.default_sub_bidang_id || '' })
    setError('')
  }
  function startEdit(u) {
    setEditing(u.id)
    setForm({
      ...empty,
      ...u,
      password: '',
      bidang_id: u.bidang_id || '',
      default_sub_bidang_id: u.default_sub_bidang_id || '',
      default_loket_id: u.default_loket_id || '',
    })
    setError('')
  }
  function cancel() { setEditing(null); setForm(empty); setError('') }

  async function save(e) {
    e.preventDefault()
    setError('')
    try {
      const payload = { ...form }
      if (!payload.password) delete payload.password
      if (!payload.email) payload.email = null
      payload.bidang_id = payload.bidang_id || null
      payload.default_sub_bidang_id = payload.default_sub_bidang_id || null
      payload.default_loket_id = payload.default_loket_id || null
      if (editing === 'new') await api.post('/users', payload)
      else await api.patch(`/users/${editing}`, payload)
      cancel()
      load()
      notify('Data pegawai tersimpan.')
    } catch (err) {
      const errs = err?.response?.data?.errors
      if (errs) setError(Object.values(errs).flat().join(', '))
      else setError(err?.response?.data?.message || 'Gagal menyimpan.')
    }
  }

  const filteredLokets = form.default_sub_bidang_id
    ? lokets.filter(l => !l.sub_bidang_id || l.sub_bidang_id === +form.default_sub_bidang_id)
    : lokets

  async function remove(id) {
    if (!(await confirmDialog({ title: 'Hapus pegawai', message: 'Hapus pengguna ini?' }))) return
    try { await api.delete(`/users/${id}`); load(); notify('Pegawai dihapus.') }
    catch (err) { notify(err?.response?.data?.message || 'Gagal hapus.', 'error') }
  }

  async function downloadTemplate() {
    try { await downloadFile('/users/import/template', 'template-impor-pegawai.xlsx') }
    catch (e) { notify(e.message || 'Gagal mengunduh template.', 'error') }
  }

  async function uploadCsv(file) {
    setImporting(true)
    setImportResult(null)
    try {
      const fd = new FormData()
      fd.append('file', file)
      const { data } = await api.post('/users/import', fd, { headers: { 'Content-Type': 'multipart/form-data' } })
      setImportResult(data)
      load()
    } catch (err) {
      setImportResult({ error: err?.response?.data?.message || 'Gagal import.' })
    } finally {
      setImporting(false)
      if (fileRef.current) fileRef.current.value = ''
    }
  }

  return (
    <div className="space-y-4">
      <div className="flex flex-col md:flex-row md:items-center md:justify-between gap-2">
        <div>
          <div className="flex items-center gap-2">
            <h1 className="page-title">Manajemen Pegawai</h1>
            {refreshing && <span className="text-xs text-slate-400 animate-pulse">memperbarui…</span>}
          </div>
          <p className="page-sub mt-0.5">{isAdmin ? 'Kelola akun & peran pegawai.' : 'Tambah/atur pegawai pada unit Anda. Jika NIP sudah terdaftar, unit pegawai akan diperbarui.'}</p>
        </div>
        <div className="flex gap-2 flex-wrap">
          {isAdmin && <Button variant="outline" onClick={downloadTemplate}>📥 Template Excel</Button>}
          {isAdmin && (
            <Button asChild variant="outline" className="cursor-pointer">
              <label>
                {importing ? 'Mengimport…' : '📤 Import (Excel/CSV)'}
                <input
                  ref={fileRef}
                  type="file"
                  accept=".xlsx,.xls,.csv,text/csv"
                  className="hidden"
                  onChange={(e) => e.target.files[0] && uploadCsv(e.target.files[0])}
                  disabled={importing}
                />
              </label>
            </Button>
          )}
          <Button onClick={startNew}>+ Pegawai</Button>
        </div>
      </div>

      {importResult && (
        <div className={`card p-3 text-sm ${importResult.error ? 'text-red-700' : 'text-emerald-700'}`}>
          {importResult.error ? (
            <>Error: {importResult.error}</>
          ) : (
            <>
              <div>✓ Import selesai: <b>{importResult.created}</b> dibuat, <b>{importResult.updated}</b> diperbarui (total {importResult.total_processed}).</div>
              {importResult.errors?.length > 0 && (
                <details className="mt-2">
                  <summary className="cursor-pointer text-amber-700">{importResult.errors.length} baris gagal — klik untuk lihat</summary>
                  <ul className="list-disc pl-5 mt-1 text-xs text-amber-700">
                    {importResult.errors.map((e, i) => <li key={i}>{e}</li>)}
                  </ul>
                </details>
              )}
            </>
          )}
        </div>
      )}

      <div className="card p-3 flex gap-2 items-end">
        <div className="flex-1">
          <label className="label">Cari</label>
          <Input value={search} onChange={(e) => setSearch(e.target.value)} placeholder="NIP, nama, atau email…" />
        </div>
      </div>

      <Modal open={!!editing} onClose={cancel} size="lg"
        title={editing === 'new' ? 'Tambah Pegawai' : 'Edit Pegawai'}>
        <form className="space-y-3" onSubmit={save}>
          <div className="grid grid-cols-1 md:grid-cols-2 gap-3">
            <div>
              <label className="label">NIP / NIK</label>
              <Input required value={form.nip} onChange={(e) => setForm({ ...form, nip: e.target.value })} />
            </div>
            <div>
              <label className="label">Nama</label>
              <Input required value={form.name} onChange={(e) => setForm({ ...form, name: e.target.value })} />
            </div>
            <div>
              <label className="label">Email (opsional)</label>
              <Input type="email" value={form.email || ''} onChange={(e) => setForm({ ...form, email: e.target.value })} />
            </div>
            <div>
              <label className="label">Password {editing !== 'new' && <span className="text-slate-400">(kosongkan untuk tidak ubah)</span>}</label>
              <Input type="password" required={editing === 'new'} value={form.password} onChange={(e) => setForm({ ...form, password: e.target.value })} />
            </div>
            {isAdmin && (
              <div>
                <label className="label">Role</label>
                <Select value={form.role} searchable={false}
                  options={ROLE_OPTIONS.map(([v, l]) => ({ value: v, label: l }))}
                  onChange={(v) => setForm({ ...form, role: v })} />
                {form.role !== 'admin' && <p className="text-xs text-slate-400 mt-1">Bidang wajib diisi untuk non-admin.</p>}
                {form.role === 'koordinator_subbidang' && <p className="text-xs text-slate-400 mt-1">Wajib pilih Default Sub Bidang di bawah.</p>}
              </div>
            )}
            {isAdmin ? (
              <div>
                <label className="label">Bidang{form.role !== 'admin' && <span className="text-red-500"> *</span>}</label>
                <Select value={form.bidang_id || ''} placeholder="— Tidak ada —" clearable
                  options={bidangs.map(b => ({ value: b.id, label: b.name }))}
                  onChange={(v) => setForm({ ...form, bidang_id: v, default_sub_bidang_id: '', default_loket_id: '' })} />
              </div>
            ) : (
              <div>
                <label className="label">Unit</label>
                <Input className="bg-slate-50" disabled value={bidangs.find(b => b.id === +lockedBidang)?.name || '—'} />
              </div>
            )}
            <div>
              <label className="label">Default Sub Bidang</label>
              <Select value={form.default_sub_bidang_id || ''} placeholder="— Tidak ada —" clearable
                disabled={!isAdmin && me?.role === 'koordinator_subbidang'}
                options={subBidangs.filter(s => s.bidang_id === +(isAdmin ? form.bidang_id : lockedBidang)).map(l => ({ value: l.id, label: l.name }))}
                onChange={(v) => setForm({ ...form, default_sub_bidang_id: v, default_loket_id: '' })} />
            </div>
            <div>
              <label className="label">Default Loket</label>
              <Select value={form.default_loket_id || ''} placeholder="— Tidak ada —" clearable
                options={filteredLokets.map(l => ({ value: l.id, label: l.name }))}
                onChange={(v) => setForm({ ...form, default_loket_id: v })} />
            </div>
          </div>
          {error && <div className="text-xs text-red-600">{error}</div>}
          <div className="flex justify-end gap-2 pt-1">
            <Button variant="outline" type="button" onClick={cancel}>Batal</Button>
            <Button type="submit">Simpan</Button>
          </div>
        </form>
      </Modal>

      <div className="card overflow-x-auto">
        <Table className="min-w-[880px]">
          <TableHeader>
            <TableRow>
              <TableHead>NIP / NIK</TableHead>
              <TableHead>Nama</TableHead>
              <TableHead>Role</TableHead>
              <TableHead>Sub Bidang / Loket</TableHead>
              <TableHead className="w-28"></TableHead>
            </TableRow>
          </TableHeader>
          <TableBody>
            {loading && <TableSkeleton rows={5} cols={5} />}
            {!loading && items.length === 0 && <TableRow><TableCell colSpan={5} className="py-8 text-center text-slate-500">Tidak ada data.</TableCell></TableRow>}
            {items.map((u) => (
              <TableRow key={u.id}>
                <TableCell>
                  <div className="font-mono text-xs text-slate-600">{u.nip || '-'}</div>
                  {u.email && <div className="text-xs text-slate-400">{u.email}</div>}
                </TableCell>
                <TableCell className="font-medium text-slate-800">{u.name}</TableCell>
                <TableCell>
                  <Badge className={cn('whitespace-nowrap', ROLE_BADGE[u.role] || ROLE_BADGE.staff)}>{roleLabel(u.role)}</Badge>
                </TableCell>
                <TableCell className="text-xs text-slate-600">
                  <div>{u.default_sub_bidang?.name || '-'}</div>
                  {u.default_loket?.name && <div className="text-slate-400">{u.default_loket.name}</div>}
                </TableCell>
                <TableCell className="whitespace-nowrap text-right">
                  <button className="font-medium text-brand-600 hover:text-brand-700" onClick={() => startEdit(u)}>Edit</button>
                  {isAdmin && u.id !== me.id && <button className="ml-3 font-medium text-red-600 hover:text-red-700" onClick={() => remove(u.id)}>Hapus</button>}
                </TableCell>
              </TableRow>
            ))}
          </TableBody>
        </Table>
      </div>
    </div>
  )
}
