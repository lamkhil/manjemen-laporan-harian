import { useCallback, useEffect, useRef, useState } from 'react'
import { Link, useNavigate } from 'react-router-dom'
import { Bell, BellRing, Package, Wrench, Info, CheckCheck } from 'lucide-react'
import { api } from '../api/client'
import { getStoredUser } from '../api/auth'
import { toast } from '@/ui/sonner'
import { enablePush, pushSupported, syncPush } from '../lib/push'
import Skeleton from './Skeleton'

const today = () => new Date().toISOString().slice(0, 10)
const POLL_MS = 30_000

export const CATEGORY_ICON = { stock_request: Package, maintenance: Wrench, system: Info }

export function ago(iso) {
  if (!iso) return ''
  const s = Math.max(0, (Date.now() - new Date(iso).getTime()) / 1000)
  if (s < 60) return 'baru saja'
  if (s < 3600) return `${Math.floor(s / 60)} menit lalu`
  if (s < 86400) return `${Math.floor(s / 3600)} jam lalu`
  if (s < 7 * 86400) return `${Math.floor(s / 86400)} hari lalu`
  return new Date(iso).toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' })
}

export function NotifRow({ n, onOpen }) {
  const Icon = CATEGORY_ICON[n.category] || Info
  return (
    <button type="button" onClick={() => onOpen(n)}
      className={`flex w-full gap-3 px-4 py-3 text-left hover:bg-slate-50 ${n.read ? '' : 'bg-orange-50/60'}`}>
      <span className={`grid h-9 w-9 shrink-0 place-items-center rounded-full ${n.read ? 'bg-slate-100 text-slate-500' : 'bg-brand-50 text-brand-600'}`}>
        <Icon className="h-[18px] w-[18px]" />
      </span>
      <span className="min-w-0 flex-1">
        <span className="flex items-start gap-2">
          <span className={`flex-1 text-sm leading-snug ${n.read ? 'text-slate-700' : 'font-semibold text-slate-900'}`}>{n.title}</span>
          {!n.read && <span className="mt-1.5 h-2 w-2 shrink-0 rounded-full bg-red-500" aria-label="belum dibaca" />}
        </span>
        {n.body && <span className="mt-0.5 block text-sm leading-snug text-slate-500 line-clamp-3">{n.body}</span>}
        <span className="mt-1 block text-xs text-slate-400">{ago(n.created_at)}</span>
      </span>
    </button>
  )
}

/** Jumlah belum dibaca: polling ringan + seketika saat push masuk. */
function useNotifSummary() {
  const [summary, setSummary] = useState({ unread: 0, latest: null, push_available: false, public_key: null })
  const latestId = useRef(undefined)
  const navigate = useNavigate()

  const refresh = useCallback(async (announce = true) => {
    try {
      const { data } = await api.get('/notifikasi/summary')
      setSummary(data)
      const latest = data.latest
      if (announce && latestId.current !== undefined && latest && latest.id !== latestId.current && !latest.read
        && document.visibilityState === 'visible') {
        toast(latest.title, {
          description: latest.body,
          duration: 8000,
          action: latest.url ? { label: 'Buka', onClick: () => navigate(latest.url) } : undefined,
        })
      }
      latestId.current = latest?.id ?? null
      try { if ('setAppBadge' in navigator) (data.unread > 0 ? navigator.setAppBadge(data.unread) : navigator.clearAppBadge()) } catch { /* abaikan */ }
    } catch { /* coba lagi di putaran berikutnya */ }
  }, [navigate])

  useEffect(() => {
    refresh(false)
    syncPush().catch(() => {})
    const timer = setInterval(() => document.visibilityState === 'visible' && refresh(), POLL_MS)
    const onVisible = () => document.visibilityState === 'visible' && refresh()
    document.addEventListener('visibilitychange', onVisible)
    window.addEventListener('focus', onVisible)
    const onSw = (e) => {
      if (e.data?.type === 'laporan:push') refresh(false)
      if (e.data?.type === 'laporan:navigate' && e.data.url) {
        const u = new URL(e.data.url)
        navigate(u.pathname + u.search)
        refresh(false)
      }
    }
    if (pushSupported()) navigator.serviceWorker.addEventListener('message', onSw)
    return () => {
      clearInterval(timer)
      document.removeEventListener('visibilitychange', onVisible)
      window.removeEventListener('focus', onVisible)
      if (pushSupported()) navigator.serviceWorker.removeEventListener('message', onSw)
    }
  }, [refresh, navigate])

  return [summary, refresh]
}

export default function NotificationBell() {
  const user = getStoredUser()
  const navigate = useNavigate()
  const [open, setOpen] = useState(false)
  const [notifs, setNotifs] = useState(null)
  const [items, setItems] = useState([])
  const [loading, setLoading] = useState(false)
  const [pushState, setPushState] = useState({ busy: false, error: '', on: false })
  const [summary, refresh] = useNotifSummary()
  const ref = useRef(null)

  async function load() {
    setLoading(true)
    try {
      const params = { per_page: 6, from: today(), to: today() }
      if (user?.role === 'admin') params.all = 1
      const [n, a] = await Promise.allSettled([
        api.get('/notifikasi', { params: { per_page: 10 } }),
        api.get('/aktivitas', { params }),
      ])
      setNotifs(n.status === 'fulfilled' ? n.value.data?.data || [] : [])
      setItems(a.status === 'fulfilled' ? a.value.data?.data || [] : [])
    } finally { setLoading(false) }
  }

  useEffect(() => {
    function onClick(e) { if (ref.current && !ref.current.contains(e.target)) setOpen(false) }
    document.addEventListener('mousedown', onClick)
    return () => document.removeEventListener('mousedown', onClick)
  }, [])

  useEffect(() => {
    if (!pushSupported()) return
    navigator.serviceWorker.getRegistration('/').then((r) => r?.pushManager.getSubscription())
      .then((s) => setPushState((p) => ({ ...p, on: !!s }))).catch(() => {})
  }, [])

  const unread = summary.unread
  const showPushPrompt = summary.push_available && pushSupported() && !pushState.on
    && typeof Notification !== 'undefined' && Notification.permission !== 'denied'

  async function openNotif(n) {
    setOpen(false)
    if (!n.read) api.post(`/notifikasi/${n.id}/read`).then(() => refresh(false)).catch(() => {})
    navigate(n.url || '/notifikasi')
  }

  async function readAll() {
    await api.post('/notifikasi/read-all')
    setNotifs((list) => (list || []).map((n) => ({ ...n, read: true })))
    refresh(false)
  }

  async function turnOnPush() {
    setPushState((p) => ({ ...p, busy: true, error: '' }))
    try {
      await enablePush(summary.public_key)
      setPushState({ busy: false, error: '', on: true })
      toast.success('Notifikasi aktif di perangkat ini.')
    } catch (e) {
      setPushState((p) => ({ ...p, busy: false, error: e.message }))
    }
  }

  return (
    <div className="relative" ref={ref}>
      <button
        onClick={() => { setOpen((v) => !v); if (!open) load() }}
        className="relative grid place-items-center w-9 h-9 rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-700"
        aria-label={unread > 0 ? `Notifikasi, ${unread} belum dibaca` : 'Notifikasi'}
      >
        <Bell className="w-5 h-5" />
        {unread > 0 && (
          <span className="absolute top-1 right-1 min-w-[16px] h-4 px-1 grid place-items-center rounded-full bg-red-500 text-white text-[10px] font-semibold leading-none">
            {unread > 9 ? '9+' : unread}
          </span>
        )}
      </button>

      {open && (
        <div className="absolute right-0 mt-2 w-[22rem] max-w-[calc(100vw-1.5rem)] card shadow-lg overflow-hidden z-50 animate-scale-in origin-top-right">
          <div className="px-4 py-3 border-b border-slate-100 flex items-center justify-between">
            <div className="font-semibold text-sm text-slate-800">Notifikasi</div>
            {unread > 0 && (
              <button type="button" onClick={readAll} className="inline-flex items-center gap-1 text-xs font-medium text-brand-600 hover:underline">
                <CheckCheck className="h-3.5 w-3.5" /> Tandai semua dibaca
              </button>
            )}
          </div>
          <div className="max-h-[70vh] overflow-y-auto">
            {showPushPrompt && (
              <div className="flex gap-3 border-b border-slate-100 bg-amber-50 px-4 py-3">
                <BellRing className="mt-0.5 h-5 w-5 shrink-0 text-amber-600" />
                <div className="min-w-0">
                  <div className="text-sm font-semibold text-slate-800">Dapat kabar walau Laporan ditutup</div>
                  <div className="text-xs text-slate-600">Nyalakan supaya kabar permintaan barang & perbaikan langsung sampai ke HP ini.</div>
                  {pushState.error && <div className="mt-1 text-xs text-red-600">{pushState.error}</div>}
                  <button type="button" onClick={turnOnPush} disabled={pushState.busy} className="btn-primary mt-2 h-8 px-3 text-xs">
                    {pushState.busy ? 'Menyalakan…' : 'Nyalakan notifikasi'}
                  </button>
                </div>
              </div>
            )}

            <div className="px-4 pt-3 pb-1 text-[11px] font-semibold uppercase tracking-wide text-slate-400">Kabar untuk Anda</div>
            {notifs === null && loading && (
              <div className="px-4 py-3 space-y-2"><Skeleton className="h-4 w-3/4" /><Skeleton className="h-3 w-1/2" /></div>
            )}
            {notifs?.length === 0 && (
              <div className="px-4 pb-3 text-sm text-slate-500">Belum ada kabar. Status permintaan barang & perbaikan akan muncul di sini.</div>
            )}
            <div className="divide-y divide-slate-100">
              {notifs?.map((n) => <NotifRow key={n.id} n={n} onOpen={openNotif} />)}
            </div>
            {notifs?.length > 0 && (
              <Link to="/notifikasi" onClick={() => setOpen(false)} className="block px-4 py-2 text-xs font-medium text-brand-600 hover:bg-slate-50">
                Lihat semua kabar →
              </Link>
            )}

            <div className="mt-1 border-t border-slate-100 px-4 pt-3 pb-1 text-[11px] font-semibold uppercase tracking-wide text-slate-400">
              Aktivitas hari ini ({items.length})
            </div>
            <div className="divide-y divide-slate-100">
              {loading && Array.from({ length: 2 }).map((_, i) => (
                <div key={i} className="px-4 py-3 space-y-2">
                  <Skeleton className="h-3 w-24" />
                  <Skeleton className="h-4 w-3/4" />
                </div>
              ))}
              {!loading && items.length === 0 && (
                <div className="px-4 py-3 text-sm text-slate-500">Belum ada aktivitas hari ini.</div>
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
          </div>
          <Link to="/aktivitas" onClick={() => setOpen(false)} className="block px-4 py-2.5 text-center text-xs font-medium text-brand-600 hover:bg-slate-50 border-t border-slate-100">
            Lihat semua aktivitas →
          </Link>
        </div>
      )}
    </div>
  )
}
