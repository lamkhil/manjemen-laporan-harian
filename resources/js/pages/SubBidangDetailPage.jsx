import { useState, useEffect } from 'react'
import { Link, Navigate, useParams } from 'react-router-dom'
import { api } from '../api/client'
import { getStoredUser, isAdmin, canManageMaster, catScopeLock } from '../api/auth'
import { useCachedData } from '../lib/useCachedData'
import RelationManager, { pillAktif } from '../components/RelationManager'
import { catName, catSifat, categoryFields, orderComparator, catLevelBadge, catOrderComparator } from './BidangDetailPage'
import { DetailSkeleton } from '../components/Skeleton'

function catPill(row) {
  return row.category
    ? <span className="pill" style={{ background: (row.category.color || '#e2e8f0') + '22', color: row.category.color || '#475569' }}>{row.category.name}</span>
    : <span className="text-slate-300">—</span>
}

export default function SubBidangDetailPage() {
  const { id } = useParams()
  const subId = +id
  const user = getStoredUser()
  const admin = isAdmin(user)
  const canManage = canManageMaster(user)

  const { data, loading } = useCachedData(`sub-bidang-detail:${subId}:${admin ? 'admin' : 'mine'}`, async () => {
    const params = admin ? { active_only: 0 } : { mine: 1 }
    const [s, c] = await Promise.all([
      api.get('/sub-bidangs', { params }).then((r) => r.data),
      api.get('/categories', { params: { active_only: 1 } }).then((r) => r.data),
    ])
    return { sub: s.find((x) => x.id === subId) || null, categories: c }
  })
  const sub = data?.sub || null
  const categories = data?.categories || []

  // Urutan tampilan per sub-bidang (override). Tombol ↑↓ menata SEMUA item khusus sub ini.
  const [orders, setOrders] = useState({})
  useEffect(() => { setOrders(sub?.display_orders || {}) }, [sub])
  const saveOrder = (type) => async (ids) => {
    setOrders((o) => ({ ...o, [type]: ids }))
    await api.patch(`/sub-bidangs/${subId}/order`, { type, ids })
  }

  if (user?.role === 'staff') return <Navigate to="/aktivitas" replace />
  if (loading) return <DetailSkeleton />

  if (!sub) return <div className="card p-6 text-slate-500">Sub bidang tidak ditemukan atau di luar akses Anda.</div>

  // Guard scope koordinator (data sudah dimuat).
  const allowed = admin
    || (user?.role === 'koordinator_bidang' && sub.bidang_id === user.bidang_id)
    || (user?.role === 'koordinator_subbidang' && sub.id === user.default_sub_bidang_id)
  if (!allowed) return <Navigate to="/aktivitas" replace />

  const catOptions = categories.map((c) => ({ value: c.id, label: c.name }))

  return (
    <div className="space-y-5">
      <div>
        {(admin || user?.role === 'koordinator_bidang') && (
          <Link to={`/bidangs/${sub.bidang_id}`} className="text-brand-600 text-sm">← {sub.bidang?.name || 'Unit'}</Link>
        )}
        <h1 className="page-title mt-1">{sub.name}</h1>
        <p className="page-sub">{sub.bidang?.name ? `Sub bidang dari ${sub.bidang.name}.` : 'Kelola loket & jenis layanan sub bidang.'}</p>
      </div>

      <RelationManager
        title="Loket"
        description="Loket pelayanan pada sub bidang ini."
        endpoint="/lokets"
        scope={{ sub_bidang_id: subId }}
        sortRows={orderComparator(orders.loket)}
        onReorder={saveOrder('loket')}
        canManage={canManage}
        columns={[
          { key: 'name', label: 'Nama', render: (r) => <span className="font-medium text-slate-800">{r.name}</span> },
          { key: 'description', label: 'Deskripsi', muted: true, render: (r) => r.description || '-' },
          { key: 'is_active', label: 'Aktif', align: 'center', render: (r) => pillAktif(r.is_active) },
        ]}
        fields={[
          { name: 'name', label: 'Nama', type: 'text', required: true },
          { name: 'description', label: 'Deskripsi', type: 'text', colSpan: 2 },
          { name: 'is_active', label: 'Aktif', type: 'checkbox', default: true },
        ]}
      />

      <RelationManager
        title="Kategori (Sub Bidang)"
        description="Kategori sub ini + warisan dari bidang & global (terkunci)."
        endpoint="/categories"
        scope={{ scope_level: 'sub_bidang', sub_bidang_ids: [subId] }}
        loadParams={{}}
        clientFilter={(r) => {
          const lvl = r.scope_level || 'global'
          return lvl === 'global'
            || (lvl === 'bidang' && (r.bidangs || []).some((b) => b.id === sub.bidang_id))
            || (lvl === 'sub_bidang' && (r.sub_bidangs || []).some((s) => s.id === subId))
        }}
        sortRows={catOrderComparator(orders.category)}
        onReorder={saveOrder('category')}
        rowLock={(r) => catScopeLock(user, r)}
        canManage={canManage}
        createLabel="Kategori"
        columns={[
          { key: 'name', label: 'Nama', render: catName },
          { key: 'level', label: 'Level', render: catLevelBadge },
          { key: 'sifat', label: 'Sifat', render: catSifat },
          { key: 'is_active', label: 'Aktif', align: 'center', render: (r) => pillAktif(r.is_active) },
        ]}
        fields={categoryFields}
      />

      <RelationManager
        title="Jenis Layanan Spesifik"
        description="Layanan sub ini + warisan dari bidang & global (terkunci). Atur cakupan lebih rinci di menu Jenis Layanan."
        endpoint="/jenis-layanans"
        scope={{ sub_bidang_ids: [subId] }}
        loadParams={{}}
        clientFilter={(r) => {
          const l = r.scope_level || 'inherit'
          return l === 'global' || l === 'inherit'
            || (l === 'bidang' && (r.bidangs || []).some((b) => b.id === sub.bidang_id))
            || (l === 'sub_bidang' && (r.sub_bidangs || []).some((s) => s.id === subId))
        }}
        sortRows={catOrderComparator(orders.jenis_layanan)}
        onReorder={saveOrder('jenis_layanan')}
        rowLock={(r) => catScopeLock(user, r)}
        canManage={canManage}
        createLabel="Jenis Layanan"
        columns={[
          { key: 'name', label: 'Nama', render: (r) => <span className="font-medium text-slate-800">{r.parent ? <span className="text-slate-400">{r.parent.name} › </span> : null}{r.name}</span> },
          { key: 'level', label: 'Tampil', render: catLevelBadge },
          { key: 'category', label: 'Kategori', render: catPill },
          { key: 'is_active', label: 'Aktif', align: 'center', render: (r) => pillAktif(r.is_active) },
        ]}
        fields={[
          { name: 'name', label: 'Nama', type: 'text', required: true },
          { name: 'scope_level', label: 'Tingkat Tampil', type: 'select', default: 'sub_bidang', options: [
            { value: 'inherit', label: 'Ikut Kategori' },
            { value: 'global', label: 'Global (semua unit)' },
            { value: 'sub_bidang', label: 'Khusus sub ini' },
          ] },
          { name: 'parent_id', label: 'Induk (opsional)', type: 'parent' },
          { name: 'category_id', label: 'Kategori', type: 'select', options: catOptions },
          { name: 'description', label: 'Deskripsi', type: 'text', colSpan: 2 },
          { name: 'is_active', label: 'Aktif', type: 'checkbox', default: true },
        ]}
      />
    </div>
  )
}
