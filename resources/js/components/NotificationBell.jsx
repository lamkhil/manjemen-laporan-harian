import { useEffect, useRef, useState } from 'react'
import { Link } from 'react-router-dom'
import { api } from '../api/client'
import { getStoredUser } from '../api/auth'
import Skeleton from './Skeleton'

const today = () => new Date().toISOString().slice(0, 10)

export default function NotificationBell() {
  const user = getStoredUser()
  const [open, setOpen] = useState(false)
  const [items, setItems] = useState([])
  const [loading, setLoading] = useState(false)
  const ref = useRef(null)

  async function load() {
    setLoading(true)
    try {
      const params = { per_page: 6, from: today(), to: today() }
      if (user?.role === 'admin') params.all = 1
      const { data } = await api.get('/aktivitas', { params })
      setItems(data?.data || [])
    } catch { /* abaikan */ } finally { setLoading(false) }
  }

  useEffect(() => { load() }, [])

  useEffect(() => {
    function onClick(e) { if (ref.current && !ref.current.contains(e.target)) setOpen(false) }
    document.addEventListener('mousedown', onClick)
    return () => document.removeEventListener('mousedown', onClick)
  }, [])

  const count = items.length

  return (
    <div className="relative" ref={ref}>
      <button
        onClick={() => { setOpen((v) => !v); if (!open) load() }}
        className="relative grid place-items-center w-9 h-9 rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-700"
        aria-label="Notifikasi"
      >
        <svg className="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8">
          <path d="M18 8a6 6 0 10-12 0c0 7-3 9-3 9h18s-3-2-3-9" strokeLinecap="round" strokeLinejoin="round" />
          <path d="M13.7 21a2 2 0 01-3.4 0" strokeLinecap="round" strokeLinejoin="round" />
        </svg>
        {count > 0 && (
          <span className="absolute top-1 right-1 min-w-[16px] h-4 px-1 grid place-items-center rounded-full bg-red-500 text-white text-[10px] font-semibold leading-none">
            {count > 9 ? '9+' : count}
          </span>
        )}
      </button>

      {open && (
        <div className="absolute right-0 mt-2 w-80 max-w-[calc(100vw-1.5rem)] card shadow-lg overflow-hidden z-50 animate-scale-in origin-top-right">
          <div className="px-4 py-3 border-b border-slate-100 flex items-center justify-between">
            <div className="font-semibold text-sm text-slate-800">Notifikasi</div>
            <span className="text-xs text-slate-400">{count} aktivitas hari ini</span>
          </div>
          <div className="max-h-80 overflow-y-auto divide-y divide-slate-100">
            {loading && Array.from({ length: 3 }).map((_, i) => (
              <div key={i} className="px-4 py-3 space-y-2">
                <Skeleton className="h-3 w-24" />
                <Skeleton className="h-4 w-3/4" />
                <Skeleton className="h-3 w-16" />
              </div>
            ))}
            {!loading && items.length === 0 && (
              <div className="px-4 py-8 text-sm text-slate-500 text-center">Belum ada aktivitas hari ini.</div>
            )}
            {!loading && items.map((it) => (
              <Link key={it.id} to={`/aktivitas/${it.id}`} onClick={() => setOpen(false)} className="block px-4 py-3 hover:bg-slate-50">
                <div className="flex items-center gap-2">
                  <span className="pill" style={{ background: (it.category?.color || '#e2e8f0') + '22', color: it.category?.color || '#475569' }}>
                    {it.category?.name || '-'}
                  </span>
                  <span className="text-xs text-slate-400 ml-auto">{(it.time || '').slice(0, 5)}</span>
                </div>
                <div className="text-sm text-slate-700 mt-1 truncate">
                  {it.applicant_name || it.jenis_layanan?.name || it.notes || it.location || 'Aktivitas'}
                </div>
                <div className="text-xs text-slate-400 truncate">{it.report?.user?.name}</div>
              </Link>
            ))}
          </div>
          <Link to="/aktivitas" onClick={() => setOpen(false)} className="block px-4 py-2.5 text-center text-xs font-medium text-brand-600 hover:bg-slate-50 border-t border-slate-100">
            Lihat semua aktivitas →
          </Link>
        </div>
      )}
    </div>
  )
}
