import { useEffect, useState } from 'react'
import { Link, Navigate, useParams } from 'react-router-dom'
import { api } from '../api/client'
import { getStoredUser, isAdmin, canManageMaster } from '../api/auth'
import RelationManager, { pillAktif } from '../components/RelationManager'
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

  const [sub, setSub] = useState(null)
  const [categories, setCategories] = useState([])
  const [loading, setLoading] = useState(true)

  useEffect(() => {
    let alive = true
    const params = admin ? { active_only: 0 } : { mine: 1 }
    Promise.all([
      api.get('/sub-bidangs', { params }),
      api.get('/categories', { params: { active_only: 1 } }),
    ]).then(([s, c]) => {
      if (!alive) return
      setSub(s.data.find((x) => x.id === subId) || null)
      setCategories(c.data)
    }).finally(() => alive && setLoading(false))
    return () => { alive = false }
  }, [subId, admin])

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
        title="Jenis Layanan Spesifik"
        description="Layanan khusus sub bidang ini (mis. berbeda dari sub bidang lain)."
        endpoint="/jenis-layanans"
        scope={{ sub_bidang_id: subId }}
        canManage={canManage}
        createLabel="Jenis Layanan"
        columns={[
          { key: 'name', label: 'Nama', render: (r) => <span className="font-medium text-slate-800">{r.name}</span> },
          { key: 'category', label: 'Kategori', render: catPill },
          { key: 'is_active', label: 'Aktif', align: 'center', render: (r) => pillAktif(r.is_active) },
        ]}
        fields={[
          { name: 'name', label: 'Nama', type: 'text', required: true },
          { name: 'category_id', label: 'Kategori', type: 'select', options: catOptions },
          { name: 'description', label: 'Deskripsi', type: 'text', colSpan: 2 },
          { name: 'is_active', label: 'Aktif', type: 'checkbox', default: true },
        ]}
      />
    </div>
  )
}
