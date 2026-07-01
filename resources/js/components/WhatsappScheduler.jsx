import { useState, useEffect, useCallback } from 'react'
import { api } from '../api/client'
import { notify } from '../lib/toast'

const btn = 'px-3 py-2 rounded-lg text-sm font-medium transition disabled:opacity-50 disabled:cursor-not-allowed'
const btnPrimary = `${btn} bg-brand-600 text-white hover:bg-brand-700`
const btnGhost = `${btn} border border-slate-300 text-slate-700 hover:bg-slate-50`
const btnDanger = `${btn} border border-red-300 text-red-700 hover:bg-red-50`

// Urutan tampil Sen..Min → nilai Carbon dayOfWeek (0=Min).
const DOW = [
  { v: 1, l: 'Sen' }, { v: 2, l: 'Sel' }, { v: 3, l: 'Rab' }, { v: 4, l: 'Kam' },
  { v: 5, l: 'Jum' }, { v: 6, l: 'Sab' }, { v: 0, l: 'Min' },
]

const emptyForm = () => ({
  id: null,
  title: '',
  text: '',
  target_group_id: '',
  schedule_type: 'once',
  run_at: '',
  days: [],
  time: '',
  enabled: true,
})

export default function WhatsappScheduler({ groups = [], contacts = [], defaultGroups = [] }) {
  const [items, setItems] = useState([])
  const [loading, setLoading] = useState(false)
  const [form, setForm] = useState(emptyForm())
  const [imageFile, setImageFile] = useState(null)
  const [removeImage, setRemoveImage] = useState(false)
  const [saving, setSaving] = useState(false)
  const [open, setOpen] = useState(false)

  const load = useCallback(async () => {
    setLoading(true)
    try {
      const { data } = await api.get('/whatsapp/messages')
      setItems(Array.isArray(data) ? data : [])
    } catch (e) {
      notify(e?.response?.data?.message || 'Gagal memuat pesan terjadwal.', 'error')
    } finally {
      setLoading(false)
    }
  }, [])

  useEffect(() => { load() }, [load])

  // Opsi grup (grup terbaca + tujuan tersimpan) & kontak, untuk semua sumber nama.
  const groupOptions = (() => {
    const map = new Map()
    ;[...groups, ...defaultGroups].forEach((g) => { if (g?.id) map.set(g.id, g.name) })
    return Array.from(map, ([id, name]) => ({ id, name }))
  })()
  const contactOptions = contacts.filter((c) => c?.id)
  const nameOf = (id) => groupOptions.find((g) => g.id === id)?.name || contactOptions.find((c) => c.id === id)?.name

  const set = (patch) => setForm((f) => ({ ...f, ...patch }))
  const toggleDay = (v) => set({ days: form.days.includes(v) ? form.days.filter((x) => x !== v) : [...form.days, v] })

  const startNew = () => { setForm(emptyForm()); setImageFile(null); setRemoveImage(false); setOpen(true) }
  const startEdit = (m) => {
    setForm({
      id: m.id, title: m.title || '', text: m.text || '',
      target_group_id: m.target_group_id || '', schedule_type: m.schedule_type,
      run_at: m.run_at || '', days: m.days || [], time: m.time || '', enabled: m.enabled,
    })
    setImageFile(null); setRemoveImage(false); setOpen(true)
  }
  const cancel = () => { setOpen(false); setForm(emptyForm()); setImageFile(null); setRemoveImage(false) }

  const submit = async () => {
    // Validasi ringan.
    if (!form.text && !imageFile && !(form.id && !removeImage)) return notify('Isi teks atau lampirkan gambar.', 'error')
    if (form.schedule_type === 'once' && !form.run_at) return notify('Tentukan tanggal & waktu.', 'error')
    if (form.schedule_type === 'recurring' && (form.days.length === 0 || !form.time)) return notify('Pilih hari & waktu.', 'error')

    const fd = new FormData()
    fd.append('schedule_type', form.schedule_type)
    if (form.title) fd.append('title', form.title)
    if (form.text) fd.append('text', form.text)
    if (form.target_group_id) {
      fd.append('target_group_id', form.target_group_id)
      const gn = nameOf(form.target_group_id)
      if (gn) fd.append('target_group_name', gn)
    }
    fd.append('enabled', form.enabled ? '1' : '0')
    if (form.schedule_type === 'once') {
      fd.append('run_at', form.run_at.replace('T', ' '))
    } else {
      form.days.forEach((d) => fd.append('days[]', d))
      fd.append('time', form.time)
    }
    if (imageFile) fd.append('image', imageFile)
    if (removeImage) fd.append('remove_image', '1')

    setSaving(true)
    try {
      const url = form.id ? `/whatsapp/messages/${form.id}` : '/whatsapp/messages'
      await api.post(url, fd)
      notify('Pesan terjadwal disimpan.', 'success')
      cancel()
      load()
    } catch (e) {
      notify(e?.response?.data?.message || 'Gagal menyimpan.', 'error')
    } finally {
      setSaving(false)
    }
  }

  const act = async (fn, okMsg) => {
    try { await fn(); if (okMsg) notify(okMsg, 'success'); load() }
    catch (e) { notify(e?.response?.data?.message || 'Gagal.', 'error') }
  }
  const toggle = (m) => act(() => api.post(`/whatsapp/messages/${m.id}/toggle`))
  const sendNow = (m) => window.confirm('Kirim pesan ini sekarang?') && act(() => api.post(`/whatsapp/messages/${m.id}/send-now`), 'Pesan terkirim.')
  const remove = (m) => window.confirm('Hapus pesan terjadwal ini?') && act(() => api.delete(`/whatsapp/messages/${m.id}`), 'Dihapus.')

  return (
    <div className="card p-4 space-y-3">
      <div className="flex items-center justify-between">
        <div>
          <div className="font-semibold text-sm">Pesan Terjadwal</div>
          <div className="text-xs text-slate-400">Kirim pesan (teks/gambar) sekali atau berulang ke grup pilihan.</div>
        </div>
        {!open && <button className={btnPrimary} onClick={startNew}>+ Tambah</button>}
      </div>

      {/* Form */}
      {open && (
        <div className="border border-slate-200 rounded-lg p-3 space-y-3 bg-slate-50/50">
          <div className="text-sm font-medium">{form.id ? 'Edit Pesan' : 'Pesan Baru'}</div>

          <input className="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm" placeholder="Judul (opsional, untuk catatan sendiri)"
            value={form.title} onChange={(e) => set({ title: e.target.value })} />

          <textarea className="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm" rows={3} placeholder="Isi pesan… (mendukung *tebal* _miring_)"
            value={form.text} onChange={(e) => set({ text: e.target.value })} />

          <div>
            <label className="text-xs text-slate-500">Gambar (opsional)</label>
            <input type="file" accept="image/*" className="block w-full text-sm mt-1"
              onChange={(e) => { setImageFile(e.target.files?.[0] || null); setRemoveImage(false) }} />
            {imageFile && <div className="mt-1 text-xs text-slate-500">Terpilih: {imageFile.name}</div>}
            {form.id && !imageFile && (
              <label className="mt-1 flex items-center gap-2 text-xs text-slate-500">
                <input type="checkbox" checked={removeImage} onChange={(e) => setRemoveImage(e.target.checked)} /> Hapus gambar tersimpan
              </label>
            )}
            <div className="text-[11px] text-slate-400 mt-1">Catatan: gateway WhatsApp tidak mendukung stiker; gambar dikirim sebagai foto.</div>
          </div>

          <div>
            <label className="text-xs text-slate-500">Tujuan (grup / kontak)</label>
            <select className="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm mt-1"
              value={form.target_group_id} onChange={(e) => set({ target_group_id: e.target.value })}>
              <option value="">Default (tujuan laporan pertama)</option>
              {groupOptions.length > 0 && (
                <optgroup label="Grup">
                  {groupOptions.map((g) => <option key={g.id} value={g.id}>{g.name}</option>)}
                </optgroup>
              )}
              {contactOptions.length > 0 && (
                <optgroup label="Kontak">
                  {contactOptions.map((c) => <option key={c.id} value={c.id}>{c.name}</option>)}
                </optgroup>
              )}
            </select>
          </div>

          <div>
            <label className="text-xs text-slate-500">Jadwal</label>
            <div className="flex gap-3 mt-1 text-sm">
              <label className="flex items-center gap-1.5"><input type="radio" checked={form.schedule_type === 'once'} onChange={() => set({ schedule_type: 'once' })} /> Sekali</label>
              <label className="flex items-center gap-1.5"><input type="radio" checked={form.schedule_type === 'recurring'} onChange={() => set({ schedule_type: 'recurring' })} /> Berulang</label>
            </div>
          </div>

          {form.schedule_type === 'once' ? (
            <div>
              <label className="text-xs text-slate-500">Tanggal & Waktu (WIB)</label>
              <input type="datetime-local" className="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm mt-1"
                value={form.run_at} onChange={(e) => set({ run_at: e.target.value })} />
            </div>
          ) : (
            <div className="space-y-2">
              <div>
                <label className="text-xs text-slate-500">Hari</label>
                <div className="flex flex-wrap gap-1.5 mt-1">
                  {DOW.map((d) => (
                    <button key={d.v} type="button" onClick={() => toggleDay(d.v)}
                      className={`px-2.5 py-1 rounded-lg text-xs border ${form.days.includes(d.v) ? 'bg-brand-600 text-white border-brand-600' : 'border-slate-300 text-slate-600'}`}>{d.l}</button>
                  ))}
                </div>
              </div>
              <div>
                <label className="text-xs text-slate-500">Waktu (WIB)</label>
                <input type="time" className="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm mt-1"
                  value={form.time} onChange={(e) => set({ time: e.target.value })} />
              </div>
            </div>
          )}

          <label className="flex items-center gap-2 text-sm"><input type="checkbox" checked={form.enabled} onChange={(e) => set({ enabled: e.target.checked })} /> Aktif</label>

          <div className="flex gap-2">
            <button className={btnPrimary} disabled={saving} onClick={submit}>{saving ? 'Menyimpan…' : 'Simpan'}</button>
            <button className={btnGhost} disabled={saving} onClick={cancel}>Batal</button>
          </div>
        </div>
      )}

      {/* Daftar */}
      <div className="divide-y divide-slate-100">
        {loading && <div className="py-3 text-xs text-slate-400">Memuat…</div>}
        {!loading && items.length === 0 && <div className="py-3 text-xs text-slate-400">Belum ada pesan terjadwal.</div>}
        {items.map((m) => (
          <div key={m.id} className="py-2.5 flex items-start justify-between gap-3">
            <div className="min-w-0">
              <div className="flex items-center gap-2">
                <span className={`w-2 h-2 rounded-full ${m.enabled ? 'bg-emerald-500' : 'bg-slate-300'}`} />
                <span className="text-sm font-medium truncate">{m.title || (m.text ? m.text.slice(0, 40) : '(gambar)')}</span>
                {m.has_image && <span className="text-[10px] px-1.5 py-0.5 rounded bg-slate-100 text-slate-500">🖼️</span>}
              </div>
              <div className="text-xs text-slate-500 mt-0.5">{m.schedule_label}</div>
              <div className="text-[11px] text-slate-400">→ {m.target_group_name || 'Grup laporan default'}{m.last_sent_at ? ` · terakhir ${m.last_sent_at}` : ''}</div>
            </div>
            <div className="flex items-center gap-1 shrink-0">
              <button className="text-xs px-2 py-1 rounded hover:bg-slate-100" title="Kirim sekarang" onClick={() => sendNow(m)}>Kirim</button>
              <button className="text-xs px-2 py-1 rounded hover:bg-slate-100" onClick={() => toggle(m)}>{m.enabled ? 'Nonaktif' : 'Aktif'}</button>
              <button className="text-xs px-2 py-1 rounded hover:bg-slate-100" onClick={() => startEdit(m)}>Edit</button>
              <button className="text-xs px-2 py-1 rounded text-red-600 hover:bg-red-50" onClick={() => remove(m)}>Hapus</button>
            </div>
          </div>
        ))}
      </div>
    </div>
  )
}
