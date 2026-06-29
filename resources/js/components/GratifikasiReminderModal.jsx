import { useEffect, useState } from 'react'
import { createPortal } from 'react-dom'
import { getToken } from '../api/auth'
import { fetchSurveyStatus } from '../api/gratifikasi'
import GratifikasiForm from './GratifikasiForm'

/**
 * Pop-up WAJIB pengisian survei gratifikasi mingguan.
 * Muncul mulai hari Jumat bila pegawai belum mengisi survei pada pekan berjalan.
 * Sengaja TIDAK bisa ditutup (tanpa tombol X / backdrop / Escape) sebelum diisi.
 */
export default function GratifikasiReminderModal() {
  const [required, setRequired] = useState(false)
  const [weekEnd, setWeekEnd] = useState(null)

  async function check() {
    if (!getToken()) return
    try {
      const s = await fetchSurveyStatus()
      setRequired(!!s?.required)
      setWeekEnd(s?.week_end || null)
    } catch {
      // Diamkan: jangan blok aplikasi bila pengecekan gagal.
    }
  }

  useEffect(() => { check() }, [])

  // Kunci scroll halaman selama pop-up wajib tampil.
  useEffect(() => {
    if (!required) return
    const prev = document.body.style.overflow
    document.body.style.overflow = 'hidden'
    return () => { document.body.style.overflow = prev }
  }, [required])

  if (!required) return null

  function fmt(d) {
    if (!d) return ''
    try { return new Date(d).toLocaleDateString('id-ID', { day: '2-digit', month: 'long', year: 'numeric' }) }
    catch { return d }
  }

  return createPortal(
    <div className="fixed inset-0 z-[60] flex items-start sm:items-center justify-center p-4 sm:p-6">
      <div className="absolute inset-0 bg-slate-900/70 backdrop-blur-sm" />
      <div
        role="dialog"
        aria-modal="true"
        className="relative w-full max-w-xl my-auto card shadow-2xl animate-scale-in flex flex-col max-h-[calc(100vh-2rem)]"
      >
        <div className="px-5 py-4 border-b border-slate-100 shrink-0 bg-amber-50/60 rounded-t-xl">
          <div className="flex items-center gap-2">
            <span className="grid place-items-center w-9 h-9 rounded-full bg-amber-100 text-amber-700 shrink-0">
              <svg className="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round"><path d="M12 9v4m0 4h.01M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z" /></svg>
            </span>
            <div>
              <h2 className="font-bold text-slate-800">Survei Pengendalian Gratifikasi</h2>
              <p className="text-xs text-slate-500 mt-0.5">Wajib diisi untuk pekan ini (s.d. {fmt(weekEnd)}).</p>
            </div>
          </div>
        </div>

        <div className="px-5 py-4 overflow-y-auto">
          <p className="text-sm text-slate-600 mb-4">
            Anda belum mengisi survei pengendalian gratifikasi pekan ini. Mohon lengkapi
            sekarang. Pop-up ini tidak dapat ditutup sebelum survei dikirim.
          </p>
          <GratifikasiForm onSuccess={check} />
        </div>
      </div>
    </div>,
    document.body,
  )
}
