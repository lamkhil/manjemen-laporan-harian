import { useCallback, useEffect, useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { Bell, BellOff, BellRing, CheckCheck, Send, Share } from 'lucide-react'
import { api } from '../api/client'
import { toast } from '@/ui/sonner'
import { NotifRow } from '../components/NotificationBell'
import { EmptyState } from '../components/barang/shared'
import { currentSubscription, disablePush, enablePush, isIos, isStandalone, pushSupported } from '../lib/push'

function PushCard() {
  const [summary, setSummary] = useState(null)
  const [on, setOn] = useState(false)
  const [busy, setBusy] = useState(false)
  const [error, setError] = useState('')

  const reload = useCallback(async () => {
    const { data } = await api.get('/notifikasi/summary')
    setSummary(data)
    setOn(!!(await currentSubscription().catch(() => null)))
  }, [])
  useEffect(() => { reload().catch(() => setSummary(false)) }, [reload])

  const run = async (fn, ok) => {
    setBusy(true); setError('')
    try { await fn(); toast.success(ok); await reload() } catch (e) { setError(e?.response?.data?.message || e.message) } finally { setBusy(false) }
  }

  if (!summary) return null
  const denied = typeof Notification !== 'undefined' && Notification.permission === 'denied'

  let body
  if (!summary.push_available) body = <p className="text-sm text-slate-600">Notifikasi ke HP belum diaktifkan di server. Kabar tetap muncul di lonceng.</p>
  else if (isIos() && !isStandalone()) {
    body = (
      <p className="flex gap-2 text-sm text-slate-700"><Share className="mt-0.5 h-4 w-4 shrink-0 text-amber-600" />
        <span>Di iPhone/iPad: ketuk <b>Bagikan</b> di Safari → <b>Tambah ke Layar Utama</b>, buka Laporan dari ikon itu, lalu nyalakan notifikasi di sini.</span></p>
    )
  } else if (!pushSupported()) body = <p className="text-sm text-slate-600">Browser ini belum mendukung notifikasi push. Coba Chrome atau Edge terbaru.</p>
  else if (denied) {
    body = (
      <p className="flex gap-2 text-sm text-red-700"><BellOff className="mt-0.5 h-4 w-4 shrink-0" />
        <span>Izin notifikasi diblokir. Buka pengaturan situs (ikon gembok di samping alamat), izinkan <b>Notifikasi</b>, lalu muat ulang.</span></p>
    )
  } else if (on) {
    body = (
      <div className="flex flex-wrap items-center gap-2">
        <span className="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700"><BellRing className="h-3.5 w-3.5" /> Aktif di perangkat ini</span>
        <div className="ml-auto flex gap-2">
          <button type="button" className="btn-ghost h-9 px-3 text-sm" disabled={busy}
            onClick={() => run(() => api.post('/notifikasi/test'), 'Notifikasi uji dikirim.')}><Send className="h-4 w-4" /> Kirim uji</button>
          <button type="button" className="btn-ghost h-9 px-3 text-sm" disabled={busy} onClick={() => run(disablePush, 'Notifikasi di perangkat ini dimatikan.')}>Matikan</button>
        </div>
      </div>
    )
  } else {
    body = (
      <div className="flex flex-wrap items-center gap-3">
        <p className="flex-1 text-sm text-slate-600">Belum aktif di perangkat ini.</p>
        <button type="button" className="btn-primary h-10 px-4" disabled={busy}
          onClick={() => run(() => enablePush(summary.public_key), 'Notifikasi aktif di perangkat ini.')}>
          <BellRing className="h-4 w-4" /> {busy ? 'Menyalakan…' : 'Nyalakan notifikasi'}
        </button>
      </div>
    )
  }

  return (
    <div className="card p-4">
      <div className="mb-2 font-semibold text-slate-800">Notifikasi di HP / komputer ini</div>
      {body}
      {error && <p className="mt-2 text-sm text-red-600">{error}</p>}
    </div>
  )
}

export default function NotifikasiPage() {
  const navigate = useNavigate()
  const [rows, setRows] = useState(null)
  const [meta, setMeta] = useState(null)
  const [unreadOnly, setUnreadOnly] = useState(false)

  const load = useCallback(async (page = 1) => {
    const { data } = await api.get('/notifikasi', { params: { page, per_page: 20, unread: unreadOnly ? 1 : undefined } })
    setRows((r) => (page === 1 ? data.data : [...(r || []), ...data.data]))
    setMeta(data.meta)
  }, [unreadOnly])
  useEffect(() => { load(1).catch(() => setRows([])) }, [load])

  const open = (n) => {
    if (!n.read) api.post(`/notifikasi/${n.id}/read`).catch(() => {})
    setRows((list) => list.map((x) => (x.id === n.id ? { ...x, read: true } : x)))
    if (n.url) navigate(n.url)
  }

  const readAll = async () => {
    await api.post('/notifikasi/read-all')
    setRows((list) => (list || []).map((n) => ({ ...n, read: true })))
    setMeta((m) => (m ? { ...m, unread: 0 } : m))
  }

  return (
    <div className="mx-auto max-w-3xl space-y-4 pb-24">
      <div>
        <h1 className="text-xl font-bold text-slate-900">Notifikasi</h1>
        <p className="text-sm text-slate-500">Kabar soal permintaan barang, perbaikan, dan barang yang Anda tanggung jawabi.</p>
      </div>
      <PushCard />
      <div className="card overflow-hidden">
        <div className="flex flex-wrap items-center gap-2 border-b border-slate-100 p-3">
          {[[false, 'Semua'], [true, `Belum dibaca${meta?.unread ? ` (${meta.unread})` : ''}`]].map(([v, label]) => (
            <button key={label} type="button" onClick={() => setUnreadOnly(v)}
              className={`h-9 rounded-lg px-3 text-sm font-medium ${unreadOnly === v ? 'bg-brand-50 text-brand-700' : 'text-slate-600 hover:bg-slate-50'}`}>{label}</button>
          ))}
          <button type="button" onClick={readAll} disabled={!meta?.unread}
            className="ml-auto inline-flex h-9 items-center gap-1 rounded-lg px-3 text-sm font-medium text-brand-600 hover:bg-slate-50 disabled:opacity-40">
            <CheckCheck className="h-4 w-4" /> Tandai semua dibaca
          </button>
        </div>
        {rows === null && <div className="p-6 text-center text-sm text-slate-500">Memuat…</div>}
        {rows?.length === 0 && (
          <div className="p-4"><EmptyState icon={Bell} title={unreadOnly ? 'Semua sudah dibaca' : 'Belum ada kabar'}>
            Status permintaan barang dan perbaikan dari Sipeba akan muncul di sini.
          </EmptyState></div>
        )}
        <div className="divide-y divide-slate-100">{rows?.map((n) => <NotifRow key={n.id} n={n} onOpen={open} />)}</div>
        {meta && meta.current_page < meta.last_page && (
          <div className="p-3 text-center"><button type="button" className="btn-ghost h-10 px-4" onClick={() => load(meta.current_page + 1)}>Muat lebih banyak</button></div>
        )}
      </div>
    </div>
  )
}
