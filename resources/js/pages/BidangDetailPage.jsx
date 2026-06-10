import { useState, useEffect } from 'react'
import { Link, Navigate, useParams } from 'react-router-dom'
import { api } from '../api/client'
import { getStoredUser, isAdmin, canManageMaster, scopeLock } from '../api/auth'
import { useCachedData } from '../lib/useCachedData'
import RelationManager, { pillAktif } from '../components/RelationManager'
import { DetailSkeleton } from '../components/Skeleton'

function catPill(row) {
  return row.category
    ? <span className="pill" style={{ background: (row.category.color || '#e2e8f0') + '22', color: row.category.color || '#475569' }}>{row.category.name}</span>
    : <span className="text-slate-300">—</span>
}

export function catName(r) {
  return (
    <span className="font-medium text-slate-800">
      <span className="inline-block w-3 h-3 rounded-sm align-middle mr-1.5 ring-1 ring-slate-200" style={{ background: r.color || '#e2e8f0' }} />
      {r.name}
    </span>
  )
}

export function levelBadge(r) {
  if (r.sub_bidang_id) return <span className="pill bg-violet-100 text-violet-700">{r.sub_bidang?.name || 'Sub-Bidang'}</span>
  if (r.bidang_id) return <span className="pill bg-blue-100 text-blue-700">{r.bidang?.name || 'Bidang'}</span>
  return <span className="pill bg-slate-100 text-slate-500">Global</span>
}

// Urut dari cakupan terkecil (Sub-Bidang) → Bidang → Global; dalam tiap level pakai sort_order.
const levelRank = (r) => (r.sub_bidang_id ? 0 : (r.bidang_id ? 1 : 2))
export function byLevel(a, b) {
  return levelRank(a) - levelRank(b)
    || (a.sort_order ?? 0) - (b.sort_order ?? 0)
    || String(a.name || '').localeCompare(String(b.name || ''))
}

// Komparator urutan per-unit: ikuti daftar id (orderIds); sisanya jatuh ke byLevel.
export function orderComparator(orderIds = []) {
  const ids = orderIds || []
  const pos = (r) => { const i = ids.indexOf(r.id); return i === -1 ? Number.MAX_SAFE_INTEGER : i }
  return (a, b) => (pos(a) - pos(b)) || byLevel(a, b)
}

export function catSifat(r) {
  const tags = []
  if (r.is_service) tags.push(['Pelayanan', 'bg-sky-100 text-sky-700'])
  if (r.is_perizinan) tags.push(['Perizinan', 'bg-red-100 text-red-700'])
  if (r.is_count_only) tags.push(['Rekap jumlah', 'bg-emerald-100 text-emerald-700'])
  if (r.is_violation) tags.push(['Pelanggaran', 'bg-amber-100 text-amber-700'])
  return tags.length
    ? <span className="flex flex-wrap gap-1">{tags.map(([t, c], i) => <span key={i} className={`pill ${c}`}>{t}</span>)}</span>
    : <span className="text-slate-300">—</span>
}

export const categoryFields = [
  { name: 'name', label: 'Nama', type: 'text', required: true },
  { name: 'description', label: 'Deskripsi', type: 'text', colSpan: 2 },
  { name: 'is_service', label: 'Kategori pelayanan (form pemohon)', type: 'checkbox' },
  { name: 'is_perizinan', label: 'Kategori perizinan (4 tahap)', type: 'checkbox' },
  { name: 'is_count_only', label: 'Rekap jumlah (pilih layanan + jumlah)', type: 'checkbox' },
  { name: 'is_violation', label: 'Bisa input jumlah pelanggaran', type: 'checkbox' },
  { name: 'is_active', label: 'Aktif', type: 'checkbox', default: true },
]

export default function BidangDetailPage() {
  const { id } = useParams()
  const bidId = +id
  const user = getStoredUser()
  const admin = isAdmin(user)
  const canManage = canManageMaster(user)

  const { data, loading } = useCachedData(`bidang-detail:${bidId}`, async () => {
    const [b, c] = await Promise.all([
      api.get('/bidangs', { params: { active_only: 0 } }).then((r) => r.data),
      api.get('/categories', { params: { active_only: 1 } }).then((r) => r.data),
    ])
    return { unit: b.find((x) => x.id === bidId) || null, categories: c }
  })
  const unit = data?.unit || null
  const categories = data?.categories || []

  // Urutan tampilan per-unit (override). Tombol ↑↓ menata SEMUA item khusus unit ini.
  const [orders, setOrders] = useState({})
  useEffect(() => { setOrders(unit?.display_orders || {}) }, [unit])
  const saveOrder = (type) => async (ids) => {
    setOrders((o) => ({ ...o, [type]: ids }))
    await api.patch(`/bidangs/${bidId}/order`, { type, ids })
  }

  // Guard akses (hooks sudah dipanggil di atas).
  const blocked = user?.role === 'koordinator_subbidang' || user?.role === 'staff'
    || (user?.role === 'koordinator_bidang' && user.bidang_id !== bidId)
  if (blocked) return <Navigate to="/aktivitas" replace />

  if (loading) return <DetailSkeleton />

  if (!unit) return <div className="card p-6 text-slate-500">Unit tidak ditemukan.</div>

  const catOptions = categories.map((c) => ({ value: c.id, label: c.name }))

  return (
    <div className="space-y-5">
      <div>
        {admin && <Link to="/bidangs" className="text-brand-600 text-sm">← Daftar Unit</Link>}
        <h1 className="page-title mt-1">{unit.name}</h1>
        <p className="page-sub">{unit.description || 'Kelola sub bidang & jenis layanan unit ini.'}</p>
      </div>

      <RelationManager
        title="Sub Bidang"
        description="Unit pelayanan di bawah unit ini (cth. Klinik Investasi, SPP)."
        endpoint="/sub-bidangs"
        scope={{ bidang_id: bidId }}
        canManage={canManage}
        columns={[
          { key: 'name', label: 'Nama', render: (r) => <span className="font-medium text-slate-800">{r.name}</span> },
          { key: 'lokets', label: 'Loket', muted: true, render: (r) => (r.lokets || []).length ? `${r.lokets.length} loket` : '-' },
          { key: 'is_active', label: 'Aktif', align: 'center', render: (r) => pillAktif(r.is_active) },
        ]}
        fields={[
          { name: 'name', label: 'Nama', type: 'text', required: true },
          { name: 'description', label: 'Deskripsi', type: 'text', colSpan: 2 },
          { name: 'is_active', label: 'Aktif', type: 'checkbox', default: true },
        ]}
        rowActions={(r) => <Link to={`/sub-bidangs/${r.id}`} className="font-medium text-brand-600 hover:text-brand-700">Kelola →</Link>}
      />

      <RelationManager
        title="Kategori (Unit)"
        description="Kategori unit ini + kategori global (warisan, terkunci)."
        endpoint="/categories"
        scope={{ bidang_id: bidId }}
        loadParams={{}}
        clientFilter={(r) => (!r.bidang_id && !r.sub_bidang_id) || (r.bidang_id === bidId && !r.sub_bidang_id)}
        sortRows={orderComparator(orders.category)}
        onReorder={saveOrder('category')}
        rowLock={(r) => scopeLock(user, r)}
        canManage={canManage}
        createLabel="Kategori"
        columns={[
          { key: 'name', label: 'Nama', render: catName },
          { key: 'level', label: 'Level', render: levelBadge },
          { key: 'sifat', label: 'Sifat', render: catSifat },
          { key: 'is_active', label: 'Aktif', align: 'center', render: (r) => pillAktif(r.is_active) },
        ]}
        fields={categoryFields}
      />

      <RelationManager
        title="Jenis Layanan (Unit)"
        description="Layanan tingkat unit + layanan global (warisan, terkunci)."
        endpoint="/jenis-layanans"
        scope={{ bidang_id: bidId }}
        loadParams={{}}
        clientFilter={(r) => (!r.bidang_id && !r.sub_bidang_id) || (r.bidang_id === bidId && !r.sub_bidang_id)}
        sortRows={orderComparator(orders.jenis_layanan)}
        onReorder={saveOrder('jenis_layanan')}
        rowLock={(r) => scopeLock(user, r)}
        canManage={canManage}
        createLabel="Jenis Layanan"
        columns={[
          { key: 'name', label: 'Nama', render: (r) => <span className="font-medium text-slate-800">{r.parent ? <span className="text-slate-400">{r.parent.name} › </span> : null}{r.name}</span> },
          { key: 'level', label: 'Level', render: levelBadge },
          { key: 'category', label: 'Kategori', render: catPill },
          { key: 'is_active', label: 'Aktif', align: 'center', render: (r) => pillAktif(r.is_active) },
        ]}
        fields={[
          { name: 'name', label: 'Nama', type: 'text', required: true },
          { name: 'parent_id', label: 'Induk (opsional)', type: 'parent' },
          { name: 'category_id', label: 'Kategori', type: 'select', options: catOptions },
          { name: 'description', label: 'Deskripsi', type: 'text', colSpan: 2 },
          { name: 'is_active', label: 'Aktif', type: 'checkbox', default: true },
        ]}
      />
    </div>
  )
}
