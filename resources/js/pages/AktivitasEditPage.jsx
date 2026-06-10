import { useEffect, useMemo, useState } from 'react'
import { Link, useNavigate, useParams } from 'react-router-dom'
import { api } from '../api/client'
import { getStoredUser } from '../api/auth'
import { notify } from '../lib/toast'
import Skeleton from '../components/Skeleton'
import Select from '../components/Select'

function emptyForm(me) {
  return {
    report_date: new Date().toISOString().slice(0, 10),
    category_id: '',
    time: '',
    location: '',
    notes: '',
    bidang_id: me?.bidang_id || '',
    sub_bidang_id: me?.default_sub_bidang_id || '',
    loket_id: me?.default_loket_id || '',
    jenis_layanan_id: '',
    jumlah: 1,
    berkas_masuk: '',
    perlu_perbaikan: '',
    proses: '',
    selesai: '',
    nib: '',
    applicant_name: '',
    gender: '',
    company: '',
    company_address: '',
    phone: '',
    email: '',
    purpose: '',
    complaint: '',
    solution: '',
    violations_count: 0,
  }
}

const Req = () => <span className="text-red-500"> *</span>
const Opt = () => <span className="text-slate-400 font-normal"> (opsional)</span>

export default function AktivitasEditPage() {
  const me = getStoredUser()
  const { id } = useParams()
  const navigate = useNavigate()
  const isNew = !id
  const [form, setForm] = useState(emptyForm(me))
  const [item, setItem] = useState(null)
  const [categories, setCategories] = useState([])
  const [bidangs, setBidangs] = useState([])
  const [subBidangs, setSubBidangs] = useState([])
  const [lokets, setLokets] = useState([])
  const [jenisLayanans, setJenisLayanans] = useState([])
  const [saving, setSaving] = useState(false)
  const [loading, setLoading] = useState(false)
  const [error, setError] = useState('')
  const [linkUrl, setLinkUrl] = useState('')
  const [linkName, setLinkName] = useState('')

  async function loadMaster() {
    const [a, b, c, d, e] = await Promise.all([
      api.get('/categories', { params: { active_only: 1 } }),
      api.get('/sub-bidangs', { params: { active_only: 1 } }),
      api.get('/lokets', { params: { active_only: 1 } }),
      api.get('/jenis-layanans', { params: { active_only: 1 } }),
      api.get('/bidangs', { params: { active_only: 1 } }),
    ])
    setCategories(a.data); setSubBidangs(b.data); setLokets(c.data); setJenisLayanans(d.data); setBidangs(e.data)
    // Kategori default ke kategori GLOBAL pertama (selalu valid lintas unit).
    if (isNew) {
      const firstGlobal = a.data.find((c) => !c.bidang_id && !c.sub_bidang_id) || a.data[0]
      setForm((f) => ({ ...f, category_id: f.category_id || firstGlobal?.id || '' }))
    }
    // Sub-bidang user yang belum punya bidang: turunkan bidang dari sub-bidangnya.
    if (isNew && me?.default_sub_bidang_id && !me?.bidang_id) {
      const sub = b.data.find((s) => s.id === me.default_sub_bidang_id)
      if (sub?.bidang_id) setForm((f) => ({ ...f, bidang_id: f.bidang_id || sub.bidang_id }))
    }
  }

  async function loadItem() {
    if (isNew) return
    setLoading(true)
    try {
      const { data } = await api.get(`/aktivitas/${id}`)
      setItem(data)
      setForm({
        report_date: (data.report?.report_date || '').slice(0, 10),
        category_id: data.category_id || '',
        time: (data.time || '').slice(0, 5),
        location: data.location || '',
        notes: data.notes || '',
        bidang_id: data.report?.bidang_id || me?.bidang_id || '',
        sub_bidang_id: data.sub_bidang_id || '',
        loket_id: data.loket_id || '',
        jenis_layanan_id: data.jenis_layanan_id || '',
        jumlah: data.jumlah ?? 1,
        berkas_masuk: data.berkas_masuk ?? '',
        perlu_perbaikan: data.perlu_perbaikan ?? '',
        proses: data.proses ?? '',
        selesai: data.selesai ?? '',
        nib: data.nib || '',
        applicant_name: data.applicant_name || '',
        gender: data.gender || '',
        company: data.company || '',
        company_address: data.company_address || '',
        phone: data.phone || '',
        email: data.email || '',
        purpose: data.purpose || '',
        complaint: data.complaint || '',
        solution: data.solution || '',
        violations_count: data.report?.violations_count ?? 0,
      })
    } finally { setLoading(false) }
  }

  useEffect(() => { loadMaster() }, [])
  useEffect(() => { loadItem() }, [id])

  const catById = useMemo(() => Object.fromEntries(categories.map(c => [c.id, c])), [categories])
  const selectedCat = catById[form.category_id]
  // Kategori rekap jumlah (mis. Kehadiran Pemohon MPP): cukup pilih Jenis Layanan + isi jumlah.
  const isCountOnly = !!selectedCat?.is_count_only
  const isPerizinan = !!selectedCat?.is_perizinan && !isCountOnly
  const isService = !!selectedCat?.is_service && !isPerizinan && !isCountOnly
  const isViolation = !!selectedCat?.is_violation

  const formBidangId = form.bidang_id ? +form.bidang_id : null
  const subId = form.sub_bidang_id ? +form.sub_bidang_id : null

  // Urutan tampilan per-unit (jika diatur koordinator): sub diutamakan, lalu bidang.
  const selSub = subBidangs.find(s => s.id === subId)
  const selBidang = bidangs.find(b => b.id === formBidangId)
  const unitOrders = (subId && selSub?.display_orders) || selBidang?.display_orders || {}
  const sortByOrder = (arr, ids) => {
    if (!ids || !ids.length) return arr
    const pos = (r) => { const i = ids.indexOf(r.id); return i === -1 ? Number.MAX_SAFE_INTEGER : i }
    return [...arr].sort((a, b) => pos(a) - pos(b))
  }

  const selCatId = form.category_id ? +form.category_id : null
  // JENIS LAYANAN — filter berdasarkan UNIT + KATEGORI terpilih.
  // Unit (KUMULATIF): GLOBAL + layanan level bidang + layanan spesifik sub terpilih.
  const jlInUnit = (j) => {
    if (!j.bidang_id && !j.sub_bidang_id) return true
    if (subId && j.sub_bidang_id === subId) return true
    if (formBidangId && j.bidang_id === formBidangId && !j.sub_bidang_id) return true
    return false
  }
  // Kategori: hanya layanan dengan kategori yang dipilih (layanan tanpa kategori tetap tampil).
  const jenisLayananOptions = sortByOrder(
    jenisLayanans.filter(j => jlInUnit(j) && (!selCatId || !j.category_id || j.category_id === selCatId)),
    unitOrders.jenis_layanan,
  )

  // KATEGORI — KUMULATIF: global + level bidang + spesifik sub, agar kategori milik
  // bidang (mis. Kehadiran/Perizinan) tetap tersedia walau sub-bidang dipilih.
  const inCategoryScope = (c) => {
    if (!c.bidang_id && !c.sub_bidang_id) return true
    if (subId && c.sub_bidang_id === subId) return true
    if (formBidangId && c.bidang_id === formBidangId && !c.sub_bidang_id) return true
    return false
  }
  const categoryOptions = sortByOrder(categories.filter(inCategoryScope), unitOrders.category)

  // Bila kategori terpilih jadi di luar cakupan unit, kosongkan.
  useEffect(() => {
    if (form.category_id && selectedCat && !inCategoryScope(selectedCat)) {
      setForm(f => ({ ...f, category_id: '' }))
    }
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [form.bidang_id, form.sub_bidang_id])

  // Sub bidang difilter ke bidang terpilih.
  const subBidangOptions = subBidangs.filter(s => !formBidangId || s.bidang_id === formBidangId)
  const lockSubBidang = !!me?.default_sub_bidang_id
  const lockBidang = !!me?.bidang_id || lockSubBidang // sub-bidang terkunci ⇒ bidang ikut terkunci

  // Loket mengikuti unit terpilih:
  // - Sub Bidang dipilih → loket milik sub itu.
  // - Bidang saja dipilih → semua loket di bawah bidang itu.
  const availableLokets = subId
    ? lokets.filter(l => l.sub_bidang_id === subId)
    : (formBidangId ? lokets.filter(l => l.sub_bidang?.bidang_id === formBidangId) : [])
  const subBidangHasLokets = availableLokets.length > 0

  async function save(e) {
    e?.preventDefault()
    setError('')
    if (!form.bidang_id) { setError('Unit / Bidang wajib dipilih.'); return }
    if (!form.category_id) { setError('Kategori wajib dipilih.'); return }
    setSaving(true)
    try {
      const payload = { ...form }
      Object.keys(payload).forEach(k => { if (payload[k] === '') payload[k] = null })
      if (!payload.time) delete payload.time
      payload.jumlah = Math.max(1, +payload.jumlah || 1)
      if (isNew) {
        const { data } = await api.post('/aktivitas', payload)
        notify('Aktivitas tersimpan.')
        navigate(`/aktivitas/${data.id}`, { replace: true })
      } else {
        await api.patch(`/aktivitas/${id}`, payload)
        await loadItem()
        notify('Aktivitas diperbarui.')
      }
    } catch (err) {
      const errs = err?.response?.data?.errors
      if (errs) setError(Object.values(errs).flat().join(', '))
      else setError(err?.response?.data?.message || 'Gagal menyimpan.')
    } finally { setSaving(false) }
  }

  async function uploadPhoto(file) {
    if (isNew) { notify('Simpan dulu sebelum mengunggah lampiran.', 'info'); return }
    const fd = new FormData()
    fd.append('photo', file)
    try {
      await api.post(`/aktivitas/${id}/photos`, fd, { headers: { 'Content-Type': 'multipart/form-data' } })
      loadItem()
    } catch (err) {
      notify(err?.response?.data?.message || 'Gagal mengunggah lampiran.', 'error')
    }
  }

  async function addLink() {
    if (isNew) { notify('Simpan dulu sebelum menambah link.', 'info'); return }
    const url = (linkUrl || '').trim()
    if (!url) return
    try {
      await api.post(`/aktivitas/${id}/photos`, { link: url, link_name: linkName.trim() || undefined })
      setLinkUrl(''); setLinkName('')
      loadItem()
    } catch (err) {
      notify(err?.response?.data?.message || 'Link tidak valid.', 'error')
    }
  }

  async function removePhoto(photoId) {
    if (!confirm('Hapus lampiran ini?')) return
    await api.delete(`/aktivitas/${id}/photos/${photoId}`)
    loadItem()
  }

return (
    <div className="space-y-4">
      <div className="flex items-center gap-3">
        <Link to="/aktivitas" className="text-brand-600">← Kembali</Link>
        <h1 className="text-xl font-bold">{isNew ? 'Aktivitas Baru' : `Edit Aktivitas #${id}`}</h1>
      </div>

      {loading && (
        <div className="card p-4 grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3">
          {Array.from({ length: 8 }).map((_, i) => (
            <div key={i} className="space-y-1.5">
              <Skeleton className="h-3 w-20" />
              <Skeleton className="h-9 w-full" />
            </div>
          ))}
        </div>
      )}

      <form onSubmit={save} className={`card form-compact p-4 space-y-3 ${loading ? 'hidden' : ''}`}>
        <p className="text-[11px] text-slate-400">Tanda <span className="text-red-500">*</span> wajib diisi.</p>

        <div className="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-2">
          <div>
            <label className="label">Unit / Bidang<Req /></label>
            <Select value={form.bidang_id || ''} disabled={lockBidang}
              options={bidangs.map(b => ({ value: b.id, label: b.name }))}
              onChange={(v) => setForm({ ...form, bidang_id: v, sub_bidang_id: '', loket_id: '', location: '', jenis_layanan_id: '' })} />
          </div>
          <div>
            <label className="label">Sub Bidang<Opt /></label>
            <Select value={form.sub_bidang_id || ''} disabled={lockSubBidang || !form.bidang_id}
              placeholder="— Tidak ada —" clearable
              options={subBidangOptions.map(s => ({ value: s.id, label: s.name }))}
              onChange={(v) => setForm({ ...form, sub_bidang_id: v, loket_id: '', location: '', jenis_layanan_id: '' })} />
          </div>
          <div>
            <label className="label">Kategori<Req /></label>
            <Select value={form.category_id} placeholder={categories.length ? '— Pilih —' : 'Memuat…'}
              options={categoryOptions.map(c => ({ value: c.id, label: c.name }))}
              onChange={(v) => setForm({ ...form, category_id: v ? +v : '', jenis_layanan_id: '' })} />
          </div>
          <div>
            <label className="label">Tanggal<Req /></label>
            <input type="date" className="input" required value={form.report_date} onChange={(e) => setForm({ ...form, report_date: e.target.value })} />
          </div>
          <div>
            <label className="label">Waktu<Opt /></label>
            <input type="time" className="input" value={form.time} onChange={(e) => setForm({ ...form, time: e.target.value })} />
          </div>
          {isViolation && (
            <div>
              <label className="label">Jumlah Pelanggaran<Opt /></label>
              <input type="number" min="0" className="input" value={form.violations_count} onChange={(e) => setForm({ ...form, violations_count: Math.max(0, +e.target.value || 0) })} />
            </div>
          )}

          {isCountOnly ? (
            <>
              <div className="sm:col-span-2 lg:col-span-2">
                <label className="label">Jenis Layanan<Req /></label>
                <Select value={form.jenis_layanan_id || ''} placeholder="— Pilih layanan / agensi —" clearable
                  options={jenisLayananOptions.map(j => ({ value: j.id, label: `${j.parent ? j.parent.name + ' › ' : ''}${j.name}` }))}
                  onChange={(v) => {
                    const jl = jenisLayananOptions.find(j => j.id === +v)
                    setForm({ ...form, jenis_layanan_id: v, purpose: jl?.name || form.purpose })
                  }} />
              </div>
              <div>
                <label className="label">Jumlah Pemohon<Opt /></label>
                <input type="number" min="1" className="input" value={form.jumlah}
                  onChange={(e) => setForm({ ...form, jumlah: Math.max(1, +e.target.value || 1) })} />
              </div>
            </>
          ) : isPerizinan ? (
            <>
              <div className="sm:col-span-2 lg:col-span-2">
                <label className="label">Jenis Layanan<Req /></label>
                <Select value={form.jenis_layanan_id || ''} placeholder="— Pilih layanan PTSP —" clearable
                  options={jenisLayananOptions.map(j => ({ value: j.id, label: `${j.parent ? j.parent.name + ' › ' : ''}${j.name}` }))}
                  onChange={(v) => {
                    const jl = jenisLayananOptions.find(j => j.id === +v)
                    setForm({ ...form, jenis_layanan_id: v, purpose: jl?.name || form.purpose })
                  }} />
              </div>
              <div>
                <label className="label">Berkas Masuk<Opt /></label>
                <input type="number" min="0" className="input" value={form.berkas_masuk}
                  onChange={(e) => setForm({ ...form, berkas_masuk: e.target.value })} placeholder="0" />
              </div>
              <div>
                <label className="label">Perlu Perbaikan<Opt /></label>
                <input type="number" min="0" className="input" value={form.perlu_perbaikan}
                  onChange={(e) => setForm({ ...form, perlu_perbaikan: e.target.value })} placeholder="0" />
              </div>
              <div>
                <label className="label">Proses (Verifikasi Teknis)<Opt /></label>
                <input type="number" min="0" className="input" value={form.proses}
                  onChange={(e) => setForm({ ...form, proses: e.target.value })} placeholder="0" />
              </div>
              <div>
                <label className="label">Perizinan Selesai<Opt /></label>
                <input type="number" min="0" className="input" value={form.selesai}
                  onChange={(e) => setForm({ ...form, selesai: e.target.value })} placeholder="0" />
              </div>
            </>
          ) : isService ? (
            <>
            <div>
              <label className="label">Jenis Layanan<Opt /></label>
              <Select value={form.jenis_layanan_id || ''} placeholder="— Pilih —" clearable
                options={jenisLayananOptions.map(j => ({ value: j.id, label: `${j.parent ? j.parent.name + ' › ' : ''}${j.name}${j.category ? ` · ${j.category.name}` : ''}` }))}
                onChange={(v) => {
                  const jl = jenisLayananOptions.find(j => j.id === +v)
                  setForm({ ...form, jenis_layanan_id: v, purpose: jl?.name || form.purpose, category_id: jl?.category_id || form.category_id })
                }} />
            </div>
            {subBidangHasLokets ? (
              <div>
                <label className="label">Loket<Opt /></label>
                <Select value={form.loket_id || ''} placeholder="— Pilih —" clearable
                  options={availableLokets.map(l => ({ value: l.id, label: l.sub_bidang && !subId ? `${l.name} · ${l.sub_bidang.name}` : l.name }))}
                  onChange={(v) => {
                    const lk = availableLokets.find(l => l.id === +v)
                    setForm({ ...form, loket_id: v, sub_bidang_id: form.sub_bidang_id || lk?.sub_bidang_id || '' })
                  }} />
              </div>
            ) : (
              <div>
                <label className="label">Detail Lokasi<Opt /></label>
                <input className="input" value={form.location} onChange={(e) => setForm({ ...form, location: e.target.value })} placeholder="cth. Meeting Hall Siola R.203" />
              </div>
            )}
            <div>
              <label className="label">Keperluan<Opt /></label>
              <input className="input" value={form.purpose} onChange={(e) => setForm({ ...form, purpose: e.target.value })} placeholder="cth. PERIZINAN" />
            </div>
            <div>
              <label className="label">NIB / No Online / SK<Opt /></label>
              <input className="input" value={form.nib} onChange={(e) => setForm({ ...form, nib: e.target.value })} />
            </div>
            <div>
              <label className="label">Nama Pemohon<Opt /></label>
              <input className="input" value={form.applicant_name} onChange={(e) => setForm({ ...form, applicant_name: e.target.value })} />
            </div>
            <div>
              <label className="label">Jenis Kelamin<Opt /></label>
              <Select value={form.gender} placeholder="—" clearable searchable={false}
                options={[{ value: 'L', label: 'Laki-laki' }, { value: 'P', label: 'Perempuan' }]}
                onChange={(v) => setForm({ ...form, gender: v })} />
            </div>
            <div>
              <label className="label">Perusahaan<Opt /></label>
              <input className="input" value={form.company} onChange={(e) => setForm({ ...form, company: e.target.value })} />
            </div>
            <div>
              <label className="label">No. Telp / WhatsApp<Opt /></label>
              <input className="input" value={form.phone} onChange={(e) => setForm({ ...form, phone: e.target.value })} />
            </div>
            <div>
              <label className="label">Email<Opt /></label>
              <input className="input" type="email" value={form.email} onChange={(e) => setForm({ ...form, email: e.target.value })} />
            </div>
            </>
          ) : (
            <>
              <div>
                <label className="label">Lokasi (teks)<Opt /></label>
                <input className="input" value={form.location} onChange={(e) => setForm({ ...form, location: e.target.value })} placeholder="cth. alamat / titik lokasi" />
              </div>
            </>
          )}
        </div>

        {/* Field teks panjang (full-width) dikumpulkan di akhir form */}
        {isService ? (
          <div className="space-y-2">
            <div>
              <label className="label">Alamat Perusahaan<Opt /></label>
              <textarea className="input" rows={2} value={form.company_address} onChange={(e) => setForm({ ...form, company_address: e.target.value })} />
            </div>
            <div className="grid grid-cols-1 sm:grid-cols-2 gap-2">
              <div>
                <label className="label">Pertanyaan / Aduan<Opt /></label>
                <textarea className="input" rows={3} value={form.complaint} onChange={(e) => setForm({ ...form, complaint: e.target.value })} />
              </div>
              <div>
                <label className="label">Solusi<Opt /></label>
                <textarea className="input" rows={3} value={form.solution} onChange={(e) => setForm({ ...form, solution: e.target.value })} />
              </div>
            </div>
          </div>
        ) : (
          <div>
            <label className="label">Catatan<Opt /></label>
            <textarea className="input" rows={5} value={form.notes} onChange={(e) => setForm({ ...form, notes: e.target.value })} placeholder="Tulis uraian kegiatan… (mendukung teks panjang)" />
          </div>
        )}

        {error && <div className="text-xs text-red-600">{error}</div>}
        <div className="flex gap-2">
          <button className="btn-primary" disabled={saving}>{saving ? 'Menyimpan…' : 'Simpan'}</button>
          <Link to="/aktivitas" className="btn-ghost">Batal</Link>
        </div>
      </form>

      {!isNew && item && (
        <div className="card p-4 space-y-4">
          <div className="font-semibold">Lampiran <span className="text-xs font-normal text-slate-400">(foto, file, atau link)</span></div>
          <div>
            <div className="flex flex-wrap gap-2">
              {(item.photos || []).map((p) => (
                <div key={p.id} className="relative group">
                  {p.is_image ? (
                    <a href={p.url} target="_blank" rel="noreferrer">
                      <img src={p.url} alt="" className="w-24 h-24 object-cover rounded-md border border-slate-200" />
                    </a>
                  ) : (
                    <a href={p.url} target="_blank" rel="noreferrer"
                      className="w-24 h-24 grid place-items-center gap-1 rounded-md border border-slate-200 bg-slate-50 text-center px-1 hover:bg-slate-100">
                      <span className="text-2xl">{p.is_link ? '🔗' : '📄'}</span>
                      <span className="text-[10px] text-slate-600 leading-tight line-clamp-2 break-all">{p.original_name || (p.is_link ? 'Link' : 'File')}</span>
                    </a>
                  )}
                  <button type="button" onClick={() => removePhoto(p.id)} className="absolute -top-1 -right-1 bg-red-600 text-white text-xs w-5 h-5 rounded-full opacity-0 group-hover:opacity-100">×</button>
                </div>
              ))}
              <label className="w-24 h-24 grid place-items-center gap-1 border-2 border-dashed border-slate-300 rounded-md text-[11px] text-slate-500 cursor-pointer hover:bg-slate-50 hover:border-brand-300 text-center px-1">
                <svg className="w-6 h-6 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.6"><path d="M3 9a2 2 0 012-2h1.5l1-1.5h7l1 1.5H18a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" strokeLinecap="round" strokeLinejoin="round" /><circle cx="12" cy="13" r="3.2" /></svg>
                Kamera
                <input type="file" accept="image/*" capture="environment" className="hidden" onChange={(e) => e.target.files[0] && uploadPhoto(e.target.files[0])} />
              </label>
              <label className="w-24 h-24 grid place-items-center gap-1 border-2 border-dashed border-slate-300 rounded-md text-[11px] text-slate-500 cursor-pointer hover:bg-slate-50 hover:border-brand-300 text-center px-1">
                <svg className="w-6 h-6 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.6"><path d="M4 5h16a1 1 0 011 1v12a1 1 0 01-1 1H4a1 1 0 01-1-1V6a1 1 0 011-1z" /><path d="M3 16l5-5 4 4 3-3 6 6" strokeLinecap="round" strokeLinejoin="round" /><circle cx="9" cy="9" r="1.5" /></svg>
                Foto / File
                <input type="file" accept="image/*,.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.csv,.txt,.zip,.rar" className="hidden" onChange={(e) => e.target.files[0] && uploadPhoto(e.target.files[0])} />
              </label>
            </div>
          </div>

          <div className="border-t border-slate-100 pt-3">
            <div className="text-sm text-slate-600 mb-2">Tambah Link (mis. Google Drive)</div>
            <div className="flex flex-col sm:flex-row gap-2">
              <input className="input sm:flex-1" type="url" value={linkUrl} placeholder="https://drive.google.com/…"
                onChange={(e) => setLinkUrl(e.target.value)} />
              <input className="input sm:w-48" value={linkName} placeholder="Nama (opsional)"
                onChange={(e) => setLinkName(e.target.value)} />
              <button type="button" className="btn-ghost" onClick={addLink} disabled={!linkUrl.trim()}>+ Link</button>
            </div>
          </div>
        </div>
      )}
    </div>
  )
}
