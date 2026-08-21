import { useState, useEffect, useCallback } from 'react'
import { api } from '../api/client'
import { notify } from '../lib/toast'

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

export default function TelegramPage() {
  const [st, setSt] = useState(null) // {configured,ready,chat_id,report_time,report_days}
  const [schedTime, setSchedTime] = useState('16:30')
  const [schedDays, setSchedDays] = useState([0, 1, 2, 3, 4, 5, 6])
  const [busy, setBusy] = useState('')

  const ready = !!st?.ready

  const fetchStatus = useCallback(async () => {
    try {
      const { data } = await api.get('/telegram/status')
      setSt(data)
      if (data?.report_time) setSchedTime(data.report_time)
      if (Array.isArray(data?.report_days)) setSchedDays(data.report_days)
    } catch (e) {
      notify(e?.response?.data?.message || 'Gagal memuat status Telegram.', 'error')
    }
  }, [])

  useEffect(() => { fetchStatus() }, [fetchStatus])

  const act = async (key, fn, okMsg) => {
    setBusy(key)
    try {
      await fn()
      if (okMsg) notify(okMsg, 'success')
      await fetchStatus()
    } catch (e) {
      notify(e?.response?.data?.message || e.message, 'error')
    } finally {
      setBusy('')
    }
  }

  const toggleSchedDay = (v) => setSchedDays((prev) => (prev.includes(v) ? prev.filter((x) => x !== v) : [...prev, v]))

  const saveSchedule = () => {
    if (!/^([01]\d|2[0-3]):[0-5]\d$/.test(schedTime)) return notify('Jam belum valid (HH:MM).', 'error')
    if (!schedDays.length) return notify('Pilih minimal satu hari.', 'error')
    act('schedule', () => api.post('/telegram/report-schedule', { time: schedTime, days: schedDays }), 'Jadwal laporan Telegram disimpan.')
  }

  const testSend = () => act('test', () => api.post('/telegram/send-test'), 'Pesan uji terkirim ke Telegram.')

  const sendReport = (type, week) => {
    const msg = type === 'weekly'
      ? `Kirim Rekap Semua (mingguan, ${week === 'last' ? 'minggu lalu' : 'minggu ini'}) ke Telegram?`
      : 'Kirim laporan harian (tanggal hari ini) ke Telegram?'
    if (!window.confirm(msg)) return
    act(`send-${type}-${week || ''}`, () => api.post('/telegram/send-report', { type, week }), 'Laporan dikirim ke Telegram.')
  }

  return (
    <div className="space-y-5 max-w-3xl">
      <div>
        <h1 className="text-xl font-bold">Telegram</h1>
        <p className="text-sm text-slate-500">Jadwal laporan otomatis ke grup Telegram. Jamnya berdiri sendiri — tidak lagi mengikuti jadwal WhatsApp.</p>
      </div>

      {/* Status */}
      <div className="card p-4">
        <div className="text-xs text-slate-500">Status</div>
        <div className="mt-1 flex flex-wrap items-center gap-2">
          <span className={`px-2 py-0.5 rounded-full text-xs font-semibold ${ready ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700'}`}>
            {ready ? 'Siap Kirim' : st?.configured ? 'Chat Tujuan Belum Diisi' : 'Belum Dikonfigurasi'}
          </span>
          {st?.chat_id && <span className="text-xs text-slate-400">chat: {st.chat_id}</span>}
        </div>
        {!ready && (
          <div className="text-xs text-slate-600 mt-2">
            Isi <code className="px-1 bg-slate-100 rounded">TELEGRAM_BOT_TOKEN</code> &amp; <code className="px-1 bg-slate-100 rounded">TELEGRAM_REPORT_CHAT_ID</code> di <code className="px-1 bg-slate-100 rounded">.env</code>, lalu muat ulang halaman.
          </div>
        )}
      </div>

      {/* Jadwal pengiriman otomatis (jam + hari) */}
      <div className="card p-4 space-y-3">
        <div className="font-semibold text-sm">Jadwal Otomatis</div>
        <p className="text-xs text-slate-500">Atur jam dan hari pengiriman laporan harian otomatis ke grup Telegram.</p>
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

      {/* Kirim manual */}
      <div className="card p-4 space-y-3">
        <div className="font-semibold text-sm">Kirim Laporan</div>
        {!ready && <div className="text-xs text-amber-600">Telegram belum siap — lengkapi token &amp; chat tujuan dulu.</div>}
        <div className="flex flex-wrap gap-2">
          <button className={btnGhost} disabled={!ready || busy.startsWith('test')} onClick={testSend}>Kirim Pesan Uji</button>
          <button className={btnPrimary} disabled={!ready || busy.startsWith('send-daily')} onClick={() => sendReport('daily')}>Kirim Harian (hari ini)</button>
          <button className={btnGhost} disabled={!ready || busy.startsWith('send-weekly')} onClick={() => sendReport('weekly', 'this')}>Mingguan — Minggu Ini</button>
          <button className={btnGhost} disabled={!ready || busy.startsWith('send-weekly')} onClick={() => sendReport('weekly', 'last')}>Mingguan — Minggu Lalu</button>
        </div>
        <div className="text-xs text-slate-400">
          Pengiriman otomatis: <b className="text-slate-500">{dowLabel(st?.report_days)}</b> pukul <b className="text-slate-500">{st?.report_time || '—'} WIB</b> ke chat tujuan di atas.
        </div>
      </div>
    </div>
  )
}
