import { useState, useEffect, useRef, useCallback } from 'react'
import { api } from '../api/client'
import { notify } from '../lib/toast'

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

const btn = 'px-3 py-2 rounded-lg text-sm font-medium transition disabled:opacity-50 disabled:cursor-not-allowed'
const btnPrimary = `${btn} bg-brand-600 text-white hover:bg-brand-700`
const btnGhost = `${btn} border border-slate-300 text-slate-700 hover:bg-slate-50`
const btnDanger = `${btn} border border-red-300 text-red-700 hover:bg-red-50`

export default function WhatsappPage() {
  const [st, setSt] = useState(null) // {configured,status,me,group_id,group_name,message}
  const [qrUrl, setQrUrl] = useState('')
  const [groups, setGroups] = useState([])
  const [loadingGroups, setLoadingGroups] = useState(false)
  const [selected, setSelected] = useState('')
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

  const loadGroups = useCallback(async () => {
    setLoadingGroups(true)
    try {
      const { data } = await api.get('/whatsapp/groups')
      // Robust: terima array langsung atau {data:[...]}.
      setGroups(Array.isArray(data) ? data : (Array.isArray(data?.data) ? data.data : []))
    } catch (e) {
      notify(e?.response?.data?.message || 'Gagal memuat daftar grup.', 'error')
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
      setSelected(st?.group_id || '')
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
  const saveGroup = () => {
    const g = groups.find((x) => x.id === selected)
    if (!g) return notify('Pilih grup terlebih dahulu.', 'error')
    act('group', () => api.post('/whatsapp/group', { id: g.id, name: g.name }), `Grup tujuan: ${g.name}`)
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
              <div className="font-semibold text-sm">Grup Tujuan Laporan</div>
              <button className={btnGhost} disabled={loadingGroups} onClick={loadGroups}>{loadingGroups ? 'Memuat…' : 'Muat Ulang Grup'}</button>
            </div>
            {st?.group_name && (
              <div className="text-xs text-slate-500">Tersimpan saat ini: <span className="font-medium text-slate-700">{st.group_name}</span></div>
            )}
            <div className="flex flex-col sm:flex-row gap-2">
              <select className="flex-1 border border-slate-300 rounded-lg px-3 py-2 text-sm" value={selected} onChange={(e) => setSelected(e.target.value)}>
                <option value="">— Pilih grup —</option>
                {groups.map((g) => <option key={g.id} value={g.id}>{g.name}</option>)}
              </select>
              <button className={btnPrimary} disabled={busy === 'group' || !selected} onClick={saveGroup}>Simpan Grup</button>
            </div>
            {groups.length === 0 && !loadingGroups && (
              <div className="text-xs text-slate-400">Belum ada grup terbaca. Pastikan nomor sudah tergabung di grup, lalu Muat Ulang.</div>
            )}
          </div>

          <div className="card p-4 space-y-3">
            <div className="font-semibold text-sm">Kirim Laporan</div>
            {!st?.group_id && <div className="text-xs text-amber-600">Pilih &amp; simpan grup tujuan dulu sebelum mengirim.</div>}
            <div className="flex flex-wrap gap-2">
              <button className={btnGhost} disabled={!st?.group_id || busy.startsWith('test')} onClick={testSend}>Kirim Pesan Uji</button>
              <button className={btnPrimary} disabled={!st?.group_id || busy.startsWith('send-daily')} onClick={() => sendReport('daily')}>Kirim Harian (hari ini)</button>
              <button className={btnGhost} disabled={!st?.group_id || busy.startsWith('send-weekly')} onClick={() => sendReport('weekly', 'this')}>Mingguan — Minggu Ini</button>
              <button className={btnGhost} disabled={!st?.group_id || busy.startsWith('send-weekly')} onClick={() => sendReport('weekly', 'last')}>Mingguan — Minggu Lalu</button>
            </div>
            <div className="text-xs text-slate-400">Pengiriman otomatis harian sudah terjadwal 16:30 WIB ke grup ini (bila terpilih).</div>
          </div>
        </>
      )}
    </div>
  )
}
