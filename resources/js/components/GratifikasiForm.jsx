import { useState } from 'react'
import Select from './Select'
import {
  createSurvey, updateSurvey, LAINNYA,
  FREKUENSI_OPTIONS, BENTUK_OPTIONS, PEMBERI_OPTIONS, TUJUAN_OPTIONS, NILAI_OPTIONS,
  DILAPORKAN_KEPADA_OPTIONS, WAKTU_PELAPORAN_OPTIONS, ALASAN_BELUM_LAPOR_OPTIONS, STATUS_PEMBERIAN_OPTIONS,
} from '../api/gratifikasi'
import { notify } from '../lib/toast'

const empty = {
  ada_gratifikasi: false,
  frekuensi: '', bentuk: '', bentuk_lain: '',
  pemberi: '', pemberi_lain: '', pemberi_nama: '',
  tujuan: '', tujuan_lain: '', nilai_perkiraan: '',
  sudah_dilaporkan: null,
  dilaporkan_kepada: '', dilaporkan_kepada_lain: '', waktu_pelaporan: '',
  alasan_belum_lapor: '', alasan_belum_lapor_lain: '', status_pemberian: '',
  saran: '',
  // detail opsional
  nilai: '', hubungan: '', lokasi: '', tanggal_penerimaan: '', uraian: '',
}

function fromInitial(initial) {
  if (!initial) return { ...empty }
  return {
    ...empty,
    ...initial,
    ada_gratifikasi: !!initial.ada_gratifikasi,
    sudah_dilaporkan: initial.ada_gratifikasi ? !!initial.sudah_dilaporkan : null,
    nilai: initial.nilai ?? '',
    tanggal_penerimaan: initial.tanggal_penerimaan ? String(initial.tanggal_penerimaan).slice(0, 10) : '',
  }
}

/**
 * Sub-field: dropdown enum + input teks "Lainnya" yang muncul bila memilih "Lainnya".
 */
function EnumField({ label, required, value, options, onChange, lainValue, onLainChange, lainPlaceholder }) {
  return (
    <div>
      <label className="label">{label}{required && <span className="text-red-500"> *</span>}</label>
      <Select value={value} placeholder="— Pilih —" clearable searchable={options.length > 7}
        options={options.map((o) => ({ value: o, label: o }))} onChange={onChange} />
      {value === LAINNYA && (
        <input className="input mt-2" value={lainValue} onChange={(e) => onLainChange(e.target.value)}
          placeholder={lainPlaceholder || 'Sebutkan lainnya…'} />
      )}
    </div>
  )
}

/**
 * Form survei pengendalian gratifikasi (skema resmi 10 pertanyaan, bercabang).
 * Dipakai ulang oleh halaman & pop-up wajib. `initial` untuk mode edit.
 */
export default function GratifikasiForm({ initial = null, onSuccess, onCancel }) {
  const [form, setForm] = useState(() => fromInitial(initial))
  const [saving, setSaving] = useState(false)
  const [error, setError] = useState('')

  const ada = !!form.ada_gratifikasi
  const reported = form.sudah_dilaporkan
  const set = (patch) => setForm((f) => ({ ...f, ...patch }))

  function validate() {
    if (!ada) return null
    const need = { frekuensi: 'Frekuensi', bentuk: 'Jenis pemberian', pemberi: 'Pemberi', tujuan: 'Tujuan', nilai_perkiraan: 'Perkiraan nilai' }
    for (const [k, lbl] of Object.entries(need)) if (!form[k]) return `${lbl} wajib dipilih.`
    if (form.bentuk === LAINNYA && !form.bentuk_lain.trim()) return 'Sebutkan jenis pemberian lainnya.'
    if (form.pemberi === LAINNYA && !form.pemberi_lain.trim()) return 'Sebutkan pemberi lainnya.'
    if (form.tujuan === LAINNYA && !form.tujuan_lain.trim()) return 'Sebutkan tujuan lainnya.'
    if (reported === null) return 'Pilih apakah pemberian sudah dilaporkan.'
    if (reported) {
      if (!form.dilaporkan_kepada) return 'Pilih kepada siapa dilaporkan.'
      if (form.dilaporkan_kepada === LAINNYA && !form.dilaporkan_kepada_lain.trim()) return 'Sebutkan pihak pelaporan lainnya.'
      if (!form.waktu_pelaporan) return 'Pilih waktu pelaporan.'
    } else {
      if (!form.alasan_belum_lapor) return 'Pilih alasan belum melapor.'
      if (form.alasan_belum_lapor === LAINNYA && !form.alasan_belum_lapor_lain.trim()) return 'Sebutkan alasan lainnya.'
      if (!form.status_pemberian) return 'Pilih status pemberian.'
    }
    return null
  }

  async function submit(e) {
    e.preventDefault()
    const v = validate()
    if (v) { setError(v); return }
    setError('')
    setSaving(true)
    try {
      const payload = {
        ada_gratifikasi: ada,
        ...(ada ? {
          frekuensi: form.frekuensi,
          bentuk: form.bentuk, bentuk_lain: form.bentuk_lain || null,
          pemberi: form.pemberi, pemberi_lain: form.pemberi_lain || null, pemberi_nama: form.pemberi_nama || null,
          tujuan: form.tujuan, tujuan_lain: form.tujuan_lain || null,
          nilai_perkiraan: form.nilai_perkiraan,
          sudah_dilaporkan: !!reported,
          dilaporkan_kepada: reported ? form.dilaporkan_kepada : null,
          dilaporkan_kepada_lain: reported ? (form.dilaporkan_kepada_lain || null) : null,
          waktu_pelaporan: reported ? form.waktu_pelaporan : null,
          alasan_belum_lapor: reported ? null : form.alasan_belum_lapor,
          alasan_belum_lapor_lain: reported ? null : (form.alasan_belum_lapor_lain || null),
          status_pemberian: reported ? null : form.status_pemberian,
          saran: form.saran || null,
          nilai: form.nilai !== '' ? Number(form.nilai) : null,
          hubungan: form.hubungan || null,
          lokasi: form.lokasi || null,
          tanggal_penerimaan: form.tanggal_penerimaan || null,
          uraian: form.uraian || null,
        } : {}),
      }
      const saved = initial?.id ? await updateSurvey(initial.id, payload) : await createSurvey(payload)
      notify('Survei gratifikasi tersimpan. Terima kasih.')
      onSuccess?.(saved)
    } catch (err) {
      const errs = err?.response?.data?.errors
      setError(errs ? Object.values(errs).flat().join(', ') : err?.response?.data?.message || 'Gagal menyimpan.')
    } finally {
      setSaving(false)
    }
  }

  return (
    <form className="space-y-4" onSubmit={submit}>
      {/* Q1 */}
      <div>
        <label className="label">1. Apakah Saudara menerima pemberian yang berhubungan dengan jabatan dan/atau bertentangan dengan kewajiban/tugas pada periode ini?</label>
        <div className="grid grid-cols-2 gap-2 mt-1">
          <button type="button" onClick={() => set({ ada_gratifikasi: false })}
            className={`px-3 py-2.5 rounded-lg text-sm font-medium border transition-colors ${!ada ? 'bg-emerald-600 text-white border-emerald-600 shadow-sm' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50'}`}>
            Tidak
          </button>
          <button type="button" onClick={() => set({ ada_gratifikasi: true })}
            className={`px-3 py-2.5 rounded-lg text-sm font-medium border transition-colors ${ada ? 'bg-amber-600 text-white border-amber-600 shadow-sm' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50'}`}>
            Ya
          </button>
        </div>
        {!ada && <p className="text-xs text-slate-500 mt-2">Dengan menjawab "Tidak", survei pekan ini dianggap selesai (pernyataan tidak menerima gratifikasi).</p>}
      </div>

      {ada && (
        <div className="space-y-4 animate-fade-in-up">
          <div className="grid grid-cols-1 md:grid-cols-2 gap-3">
            <div>
              <label className="label">2. Frekuensi penerimaan <span className="text-red-500">*</span></label>
              <Select value={form.frekuensi} placeholder="— Pilih —" clearable searchable={false}
                options={FREKUENSI_OPTIONS.map((o) => ({ value: o, label: o }))} onChange={(v) => set({ frekuensi: v })} />
            </div>
            <EnumField label="3. Jenis pemberian" required value={form.bentuk} options={BENTUK_OPTIONS}
              onChange={(v) => set({ bentuk: v })} lainValue={form.bentuk_lain} onLainChange={(v) => set({ bentuk_lain: v })} />
            <EnumField label="4. Pemberi" required value={form.pemberi} options={PEMBERI_OPTIONS}
              onChange={(v) => set({ pemberi: v })} lainValue={form.pemberi_lain} onLainChange={(v) => set({ pemberi_lain: v })} />
            <div>
              <label className="label">Nama/instansi pemberi <span className="text-slate-400">(opsional)</span></label>
              <input className="input" value={form.pemberi_nama} onChange={(e) => set({ pemberi_nama: e.target.value })} placeholder="mis. PT Maju Jaya" />
            </div>
            <EnumField label="5. Tujuan/alasan pemberian" required value={form.tujuan} options={TUJUAN_OPTIONS}
              onChange={(v) => set({ tujuan: v })} lainValue={form.tujuan_lain} onLainChange={(v) => set({ tujuan_lain: v })} />
            <div>
              <label className="label">6. Perkiraan nilai <span className="text-red-500">*</span></label>
              <Select value={form.nilai_perkiraan} placeholder="— Pilih —" clearable searchable={false}
                options={NILAI_OPTIONS.map((o) => ({ value: o, label: o }))} onChange={(v) => set({ nilai_perkiraan: v })} />
            </div>
          </div>

          {/* Q7 */}
          <div>
            <label className="label">7. Apakah pemberian tersebut sudah Saudara laporkan?</label>
            <div className="grid grid-cols-2 gap-2 mt-1">
              <button type="button" onClick={() => set({ sudah_dilaporkan: true })}
                className={`px-3 py-2.5 rounded-lg text-sm font-medium border transition-colors ${reported === true ? 'bg-emerald-600 text-white border-emerald-600 shadow-sm' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50'}`}>
                Sudah dilaporkan
              </button>
              <button type="button" onClick={() => set({ sudah_dilaporkan: false })}
                className={`px-3 py-2.5 rounded-lg text-sm font-medium border transition-colors ${reported === false ? 'bg-amber-600 text-white border-amber-600 shadow-sm' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50'}`}>
                Belum dilaporkan
              </button>
            </div>
          </div>

          {reported === true && (
            <div className="grid grid-cols-1 md:grid-cols-2 gap-3 animate-fade-in-up">
              <EnumField label="8. Dilaporkan kepada" required value={form.dilaporkan_kepada} options={DILAPORKAN_KEPADA_OPTIONS}
                onChange={(v) => set({ dilaporkan_kepada: v })} lainValue={form.dilaporkan_kepada_lain} onLainChange={(v) => set({ dilaporkan_kepada_lain: v })} />
              <div>
                <label className="label">9. Waktu pelaporan <span className="text-red-500">*</span></label>
                <Select value={form.waktu_pelaporan} placeholder="— Pilih —" clearable searchable={false}
                  options={WAKTU_PELAPORAN_OPTIONS.map((o) => ({ value: o, label: o }))} onChange={(v) => set({ waktu_pelaporan: v })} />
              </div>
            </div>
          )}

          {reported === false && (
            <div className="grid grid-cols-1 gap-3 animate-fade-in-up">
              <EnumField label="8. Alasan belum melapor" required value={form.alasan_belum_lapor} options={ALASAN_BELUM_LAPOR_OPTIONS}
                onChange={(v) => set({ alasan_belum_lapor: v })} lainValue={form.alasan_belum_lapor_lain} onLainChange={(v) => set({ alasan_belum_lapor_lain: v })}
                lainPlaceholder="Sebutkan alasan lainnya…" />
              <div>
                <label className="label">9. Status pemberian saat ini <span className="text-red-500">*</span></label>
                <Select value={form.status_pemberian} placeholder="— Pilih —" clearable searchable={false}
                  options={STATUS_PEMBERIAN_OPTIONS.map((o) => ({ value: o, label: o }))} onChange={(v) => set({ status_pemberian: v })} />
              </div>
            </div>
          )}

          {/* Detail tambahan opsional */}
          <details className="rounded-lg border border-slate-200 bg-slate-50/40">
            <summary className="cursor-pointer px-3 py-2 text-sm font-medium text-slate-600">Detail tambahan (opsional)</summary>
            <div className="grid grid-cols-1 md:grid-cols-2 gap-3 p-3 pt-1">
              <div>
                <label className="label">Tanggal penerimaan</label>
                <input className="input" type="date" value={form.tanggal_penerimaan} onChange={(e) => set({ tanggal_penerimaan: e.target.value })} />
              </div>
              <div>
                <label className="label">Estimasi nilai nominal (Rp)</label>
                <input className="input" type="number" min="0" value={form.nilai} onChange={(e) => set({ nilai: e.target.value })} placeholder="mis. 250000" />
              </div>
              <div>
                <label className="label">Lokasi kejadian</label>
                <input className="input" value={form.lokasi} onChange={(e) => set({ lokasi: e.target.value })} placeholder="mis. kantor, MPP" />
              </div>
              <div>
                <label className="label">Hubungan dengan pemberi</label>
                <input className="input" value={form.hubungan} onChange={(e) => set({ hubungan: e.target.value })} placeholder="mis. rekanan, pemohon izin" />
              </div>
              <div className="md:col-span-2">
                <label className="label">Uraian peristiwa</label>
                <textarea className="input min-h-[70px]" value={form.uraian} onChange={(e) => set({ uraian: e.target.value })} placeholder="Kronologi singkat penerimaan…" />
              </div>
            </div>
          </details>

          {/* Q10 */}
          <div>
            <label className="label">10. Saran peningkatan pelaporan gratifikasi <span className="text-slate-400">(opsional)</span></label>
            <textarea className="input min-h-[70px]" value={form.saran} onChange={(e) => set({ saran: e.target.value })} placeholder="Tulis saran Anda…" />
          </div>
        </div>
      )}

      {error && <div className="text-xs text-red-600">{error}</div>}

      <div className="flex justify-end gap-2 pt-1">
        {onCancel && <button type="button" className="btn-ghost" onClick={onCancel} disabled={saving}>Batal</button>}
        <button type="submit" className="btn-primary" disabled={saving}>{saving ? 'Menyimpan…' : 'Simpan Survei'}</button>
      </div>
    </form>
  )
}
