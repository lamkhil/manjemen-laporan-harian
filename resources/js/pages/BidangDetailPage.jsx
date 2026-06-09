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

export default function BidangDetailPage() {
  const { id } = useParams()
  const bidId = +id
  const user = getStoredUser()
  const admin = isAdmin(user)
  const canManage = canManageMaster(user)

  const [unit, setUnit] = useState(null)
  const [categories, setCategories] = useState([])
  const [loading, setLoading] = useState(true)

  useEffect(() => {
    let alive = true
    Promise.all([
      api.get('/bidangs', { params: { active_only: 0 } }),
      api.get('/categories', { params: { active_only: 1 } }),
    ]).then(([b, c]) => {
      if (!alive) return
      setUnit(b.data.find((x) => x.id === bidId) || null)
      setCategories(c.data)
    }).finally(() => alive && setLoading(false))
    return () => { alive = false }
  }, [bidId])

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
        title="Jenis Layanan (Unit)"
        description="Layanan tingkat unit (berlaku untuk seluruh sub bidang)."
        endpoint="/jenis-layanans"
        scope={{ bidang_id: bidId }}
        clientFilter={(r) => !r.sub_bidang_id}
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
