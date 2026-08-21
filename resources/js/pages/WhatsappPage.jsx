import { useState, useEffect, useRef, useCallback } from 'react'
import { api } from '../api/client'
import { notify } from '../lib/toast'
import WhatsappScheduler from '../components/WhatsappScheduler'

const STATUS_META = {
  WORKING: { label: 'Terhubung', tone: 'bg-emerald-100 text-emerald-700' },
  SCAN_QR_CODE: { label: 'Menunggu Scan QR', tone: 'bg-amber-100 text-amber-700' },
  STARTING: { label: 'Memulai…', tone: 'bg-sky-100 text-sky-700' },
  STOPPED: { label: 'Berhenti', tone: 'bg-slate-200 text-slate-600' },
  FAILED: { label: 'Gagal', tone: 'bg-red-100 text-red-700' },
  UNREACHABLE: { label: 'Gateway Tidak Terjangkau', tone: 'bg-red-100 text-red-700' },
  UNCONFIGURED: { label: 'Belum Dikonfigurasi', tone: 'bg-slate-200 text-slate-600' },
  UNKNOWN: { label: 'Tidak diketahui', tone: 'bg-slate-200 text-slate-600' },
}

// Hari untuk jadwal laporan (v = dayOfWeek, 0=Min..6=Sab).
const DOW = [
  { v: 1, l: 'Sen' }, { v: 2, l: 'Sel' }, { v: 3, l: 'Rab' }, { v: 4, l: 'Kam' },
  { v: 5, l: 'Jum' }, { v: 6, l: 'Sab' }, { v: 0, l: 'Min' },
]
const dowLabel = (days) => {
  const arr = [...(days || [])].sort((a, b) => a - b)
  if (arr.length === 7) return 'Setiap hari'
  const names = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab']
  return arr.length ? DOW.filter((d) => arr.includes(d.v)).map((d) => names[d.v]).join(', ') : '—'
}

const btn = 'px-3 py-2 rounded-lg text-sm font-medium transition disabled:opacity-50 disabled:cursor-not-allowed'
const btnPrimary = `${btn} bg-brand-600 text-white hover:bg-brand-700`
const btnGhost = `${btn} border border-slate-300 text-slate-700 hover:bg-slate-50`
const btnDanger = `${btn} border border-red-300 text-red-700 hover:bg-red-50`

export default function WhatsappPage() {
  const [st, setSt] = useState(null) // {configured,status,me,group_id,group_name,message}
  const [qrUrl, setQrUrl] = useState('')
  const [groups, setGroups] = useState([])
  const [contacts, setContacts] = useState([])
  const [loadingGroups, setLoadingGroups] = useState(false)
  const [selectedIds, setSelectedIds] = useState([])
  const [schedTime, setSchedTime] = useState('16:30')
  const [schedDays, setSchedDays] = useState([0, 1, 2, 3, 4, 5, 6])
  const [busy, setBusy] = useState('')
  const qrObjRef = useRef('')
  const pollRef = useRef(null)
  const lastRestartRef = useRef(0)

  const status = st?.status || 'UNKNOWN'
  const meta = STATUS_META[status] || STATUS_META.UNKNOWN
  const working = status === 'WORKING'

  const fetchStatus = useCallback(async () => {
    try {
      const { data } = await api.get('/whatsapp/status')
      setSt(data)
      return data
    } catch (e) {
      setSt({ configured: true, status: 'UNREACHABLE', message: e?.response?.data?.message || e.message })
      return null
    }
  }, [])

  const fetchQr = useCallback(async () => {
    try {
      const res = await api.get('/whatsapp/qr', { responseType: 'blob' })
      if (res.data?.type?.startsWith('image')) {
        if (qrObjRef.current) URL.revokeObjectURL(qrObjRef.current)
        const url = URL.createObjectURL(res.data)
        qrObjRef.current = url
        setQrUrl(url)
      }
    } catch {
      /* QR belum siap — biarkan */
    }
  }, [])

  const asArray = (d) => (Array.isArray(d) ? d : (Array.isArray(d?.data) ? d.data : []))
  const loadGroups = useCallback(async () => {
    setLoadingGroups(true)
    try {
      const [g, c] = await Promise.allSettled([api.get('/whatsapp/groups'), api.get('/whatsapp/contacts')])
      if (g.status === 'fulfilled') setGroups(asArray(g.value.data))
      else notify(g.reason?.response?.data?.message || 'Gagal memuat daftar grup.', 'error')
      if (c.status === 'fulfilled') setContacts(asArray(c.value.data))
    } finally {
      setLoadingGroups(false)
    }
  }, [])

  // Polling status + QR selama belum terhubung.
  useEffect(() => {
    let alive = true
    const tick = async () => {
      const data = await fetchStatus()
      if (!alive || !data) return
      if (data.status === 'SCAN_QR_CODE' || data.status === 'STARTING') {
        fetchQr()
      } else if ((data.status === 'FAILED' || data.status === 'STOPPED') && Date.now() - lastRestartRef.current > 10000) {
        // Sesi kedaluwarsa tanpa scan → segarkan otomatis agar QR baru muncul.
        lastRestartRef.current = Date.now()
        api.post('/whatsapp/session/start').catch(() => {})
      }
    }
    tick()
    pollRef.current = setInterval(tick, 4000)
    return () => {
      alive = false
      clearInterval(pollRef.current)
      if (qrObjRef.current) URL.revokeObjectURL(qrObjRef.current)
    }
  }, [fetchStatus, fetchQr])

  // Saat terhubung: hentikan polling ketat & muat grup sekali.
  useEffect(() => {
    if (working) {
      clearInterval(pollRef.current)
      setQrUrl('')
      setSelectedIds((st?.report_groups || []).map((g) => g.id))
      if (st?.report_time) setSchedTime(st.report_time)
      if (Array.isArray(st?.report_days)) setSchedDays(st.report_days)
      loadGroups()
    }
  }, [working]) // eslint-disable-line react-hooks/exhaustive-deps

  const act = async (key, fn, okMsg) => {
    setBusy(key)
    try {
      await fn()
      if (okMsg) notify(okMsg, 'success')
    } catch (e) {
      notify(e?.response?.data?.message || e.message || 'Gagal.', 'error')
    } finally {
      setBusy('')
      fetchStatus()
    }
  }

  const startSession = () => act('start', () => api.post('/whatsapp/session/start'), 'Sesi dimulai. Silakan scan QR.')
  const logout = () => {
    if (!window.confirm('Putuskan tautan WhatsApp? Perlu scan ulang untuk mengaktifkan kembali.')) return
    act('logout', () => api.post('/whatsapp/session/logout'), 'Perangkat diputuskan.')
  }
  const toggleGroup = (id) => setSelectedIds((prev) => (prev.includes(id) ? prev.filter((x) => x !== id) : [...prev, id]))
  const saveGroups = () => {
    // Sumber nama: grup + kontak + tujuan tersimpan (yang mungkin belum terbaca lagi).
    const pool = [...groups, ...contacts, ...(st?.report_groups || [])]
    const seen = new Set()
    const chosen = []
    selectedIds.forEach((id) => {
      if (seen.has(id)) return
      const found = pool.find((x) => x.id === id)
      if (found) { chosen.push({ id: found.id, name: found.name }); seen.add(id) }
    })
    act('group', () => api.post('/whatsapp/group', { groups: chosen }), `Tujuan laporan disimpan (${chosen.length}).`)
  }
  const toggleSchedDay = (v) => setSchedDays((prev) => (prev.includes(v) ? prev.filter((x) => x !== v) : [...prev, v]))
  const saveSchedule = () => {
    if (!/^([01]\d|2[0-3]):[0-5]\d$/.test(schedTime)) return notify('Jam belum valid (HH:MM).', 'error')
    if (!schedDays.length) return notify('Pilih minimal satu hari.', 'error')
    act('schedule', () => api.post('/whatsapp/report-schedule', { time: schedTime, days: schedDays }), 'Jadwal laporan disimpan.')
  }
  const testSend = () => act('test', () => api.post('/whatsapp/send-test'), 'Pesan uji terkirim ke grup.')
  const sendReport = (type, week) => {
    const msg = type === 'weekly'
      ? `Kirim Rekap Semua (mingguan, ${week === 'last' ? 'minggu lalu' : 'minggu ini'}) ke grup WhatsApp?`
      : 'Kirim laporan harian (tanggal hari ini) ke grup WhatsApp?'
    if (!window.confirm(msg)) return
    act(`send-${type}-${week || ''}`, () => api.post('/whatsapp/send-report', { type, week }), 'Laporan dikirim ke WhatsApp.')
  }

  return (
    <div className="space-y-5 max-w-3xl">
      <div>
        <h1 className="text-xl font-bold">WhatsApp</h1>
        <p className="text-sm text-slate-500">Kelola koneksi WhatsApp (WAHA) dan grup tujuan laporan otomatis. Gunakan nomor khusus, bukan nomor pribadi.</p>
      </div>

      {/* Status */}
      <div className="card p-4 flex items-center justify-between gap-3">
        <div>
          <div className="text-xs text-slate-500">Status Koneksi</div>
          <div className="mt-1 flex items-center gap-2">
            <span className={`px-2 py-0.5 rounded-full text-xs font-semibold ${meta.tone}`}>{meta.label}</span>
            {st?.me?.pushName && <span className="text-sm text-slate-600">· {st.me.pushName}</span>}
            {st?.me?.id && <span className="text-xs text-slate-400">({String(st.me.id).replace(/@.+/, '')})</span>}
          </div>
          {st?.message && <div className="text-xs text-red-500 mt-1">{st.message}</div>}
        </div>
        <div className="flex items-center gap-2">
          {!working && <button className={btnPrimary} disabled={busy === 'start'} onClick={startSession}>Mulai / Muat Ulang</button>}
          {working && <button className={btnDanger} disabled={busy === 'logout'} onClick={logout}>Putuskan</button>}
        </div>
      </div>

      {st?.status === 'UNCONFIGURED' && (
        <div className="card p-4 text-sm text-slate-600">
          Gateway WhatsApp belum dikonfigurasi. Set <code className="px-1 bg-slate-100 rounded">WAHA_URL</code> &amp; <code className="px-1 bg-slate-100 rounded">WAHA_API_KEY</code> di <code className="px-1 bg-slate-100 rounded">.env</code>.
        </div>
      )}

      {/* QR untuk scan */}
      {!working && st?.configured && status !== 'UNCONFIGURED' && (
        <div className="card p-4">
          <div className="font-semibold text-sm mb-2">Scan untuk Menghubungkan</div>
          <ol className="text-xs text-slate-500 list-decimal ml-4 space-y-0.5 mb-3">
            <li>Buka WhatsApp di HP (nomor khusus) → <b>Perangkat Tertaut</b>.</li>
            <li>Ketuk <b>Tautkan Perangkat</b>, lalu pindai kode di bawah.</li>
          </ol>
          <div className="grid place-items-center py-4">
            {qrUrl ? (
              <img src={qrUrl} alt="QR WhatsApp" className="w-56 h-56 rounded-lg border border-slate-200 bg-white" />
            ) : (
              <div className="w-56 h-56 rounded-lg border border-dashed border-slate-300 grid place-items-center text-xs text-slate-400 text-center px-4">
                {status === 'STARTING' ? 'Menyiapkan sesi…' : 'Menunggu QR… tekan “Mulai / Muat Ulang”.'}
              </div>
            )}
          </div>
          <div className="text-center text-xs text-slate-400">Kode diperbarui otomatis.</div>
        </div>
      )}

      {/* Konfigurasi grup + kirim (saat terhubung) */}
      {working && (
        <>
          <div className="card p-4 space-y-3">
            <div className="flex items-center justify-between">
              <div className="font-semibold text-sm">Tujuan Laporan <span className="text-xs font-normal text-slate-400">(grup &amp; kontak, bisa pilih banyak)</span></div>
              <button className={btnGhost} disabled={loadingGroups} onClick={loadGroups}>{loadingGroups ? 'Memuat…' : 'Muat Ulang'}</button>
            </div>
            {(st?.report_groups?.length > 0) && (
              <div className="flex flex-wrap gap-1.5">
                {st.report_groups.map((g) => (
                  <span key={g.id} className="px-2 py-0.5 rounded-full text-xs bg-emerald-100 text-emerald-700">{g.name}</span>
                ))}
              </div>
            )}
            <div className="border border-slate-200 rounded-lg divide-y divide-slate-100 max-h-64 overflow-auto">
              {groups.length === 0 && contacts.length === 0 && !loadingGroups && (
                <div className="p-3 text-xs text-slate-400">Belum ada grup/kontak terbaca. Pastikan ada aktivitas chat, lalu Muat Ulang.</div>
              )}
              {groups.length > 0 && <div className="px-3 py-1 text-[11px] font-semibold text-slate-400 bg-slate-50 sticky top-0">GRUP</div>}
              {groups.map((g) => (
                <label key={g.id} className="flex items-center gap-2 px-3 py-2 text-sm cursor-pointer hover:bg-slate-50">
                  <input type="checkbox" checked={selectedIds.includes(g.id)} onChange={() => toggleGroup(g.id)} />
                  <span className="text-slate-700">{g.name}</span>
                </label>
              ))}
              {contacts.length > 0 && <div className="px-3 py-1 text-[11px] font-semibold text-slate-400 bg-slate-50 sticky top-0">KONTAK</div>}
              {contacts.map((c) => (
                <label key={c.id} className="flex items-center gap-2 px-3 py-2 text-sm cursor-pointer hover:bg-slate-50">
                  <input type="checkbox" checked={selectedIds.includes(c.id)} onChange={() => toggleGroup(c.id)} />
                  <span className="text-slate-700">{c.name}</span>
                  <span className="text-[10px] text-slate-400">{c.id.replace(/@c\.us$/, '')}</span>
                </label>
              ))}
            </div>
            <button className={btnPrimary} disabled={busy === 'group'} onClick={saveGroups}>Simpan Tujuan ({selectedIds.length})</button>
          </div>

          <div className="card p-4 space-y-3">
            <div className="font-semibold text-sm">Kirim Laporan</div>
            {!st?.report_groups?.length && <div className="text-xs text-amber-600">Pilih &amp; simpan minimal satu grup tujuan dulu sebelum mengirim.</div>}
            <div className="flex flex-wrap gap-2">
              <button className={btnGhost} disabled={!st?.report_groups?.length || busy.startsWith('test')} onClick={testSend}>Kirim Pesan Uji</button>
              <button className={btnPrimary} disabled={!st?.report_groups?.length || busy.startsWith('send-daily')} onClick={() => sendReport('daily')}>Kirim Harian (hari ini)</button>
              <button className={btnGhost} disabled={!st?.report_groups?.length || busy.startsWith('send-weekly')} onClick={() => sendReport('weekly', 'this')}>Mingguan — Minggu Ini</button>
              <button className={btnGhost} disabled={!st?.report_groups?.length || busy.startsWith('send-weekly')} onClick={() => sendReport('weekly', 'last')}>Mingguan — Minggu Lalu</button>
            </div>
            <div className="text-xs text-slate-400">
              Pengiriman otomatis: <b className="text-slate-500">{dowLabel(schedDays)}</b> pukul <b className="text-slate-500">{schedTime} WIB</b> ke semua grup tujuan di atas.
            </div>
          </div>

          {/* Jadwal pengiriman otomatis (jam + hari) */}
          <div className="card p-4 space-y-3">
            <div className="font-semibold text-sm">Jadwal Otomatis</div>
            <p className="text-xs text-slate-500">Atur jam dan hari pengiriman laporan harian otomatis ke grup tujuan WhatsApp. Jadwal Telegram diatur terpisah di menu <b>Telegram</b>.</p>
            <div className="grid sm:grid-cols-2 gap-4">
              <div>
                <label className="text-xs text-slate-500">Jam (WIB)</label>
                <input type="time" className="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm mt-1"
                  value={schedTime} onChange={(e) => setSchedTime(e.target.value)} />
              </div>
              <div>
                <label className="text-xs text-slate-500">Hari</label>
                <div className="flex flex-wrap gap-1.5 mt-1">
                  {DOW.map((d) => (
                    <button key={d.v} type="button" onClick={() => toggleSchedDay(d.v)}
                      className={`px-2.5 py-1 rounded-lg text-xs border ${schedDays.includes(d.v) ? 'bg-brand-600 text-white border-brand-600' : 'border-slate-300 text-slate-600'}`}>{d.l}</button>
                  ))}
                </div>
              </div>
            </div>
            <button className={btnPrimary} disabled={busy === 'schedule'} onClick={saveSchedule}>Simpan Jadwal</button>
          </div>

          <WhatsappScheduler groups={groups} contacts={contacts} defaultGroups={st?.report_groups || []} working={working} />
        </>
      )}
    </div>
  )
}
