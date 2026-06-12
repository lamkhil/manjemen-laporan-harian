import { useEffect, useState } from 'react'

let depth = 0
let currentCancel = null

/**
 * Tampilkan overlay loading global (mis. saat menyiapkan unduhan/pratinjau).
 * @param {string} message
 * @param {Function|null} onCancel  bila diisi, tombol "Batal" muncul & memanggil fungsi ini.
 */
export function showLoading(message = 'Memproses…', onCancel = null) {
  depth += 1
  if (onCancel) currentCancel = onCancel
  window.dispatchEvent(new CustomEvent('app:loading', { detail: { active: true, message, cancelable: !!currentCancel } }))
}

/** Sembunyikan overlay; aman dipanggil berpasangan (mendukung beberapa proses sekaligus). */
export function hideLoading() {
  depth = Math.max(0, depth - 1)
  if (depth === 0) {
    currentCancel = null
    window.dispatchEvent(new CustomEvent('app:loading', { detail: { active: false } }))
  }
}

/** Jalankan handler batal yang sedang aktif (dipakai tombol "Batal"). */
export function cancelLoading() {
  const fn = currentCancel
  if (fn) {
    currentCancel = null
    fn()
  }
}

/** Bungkus sebuah promise dengan overlay loading: otomatis tampil lalu sembunyi. */
export async function withLoading(promise, message) {
  showLoading(message)
  try {
    return await promise
  } finally {
    hideLoading()
  }
}

export function LoadingHost() {
  const [state, setState] = useState({ active: false, message: '', cancelable: false })

  useEffect(() => {
    function onLoading(e) {
      const d = e.detail || {}
      setState((cur) => (d.active
        ? { active: true, message: d.message || 'Memproses…', cancelable: !!d.cancelable }
        : { ...cur, active: false }))
    }
    window.addEventListener('app:loading', onLoading)
    return () => window.removeEventListener('app:loading', onLoading)
  }, [])

  if (!state.active) return null

  return (
    <div className="fixed inset-0 z-[120] grid place-items-center bg-slate-900/40 backdrop-blur-[1px] animate-overlay-in">
      <div className="card shadow-xl px-6 py-5 flex flex-col items-center gap-3 min-w-[200px]">
        <div className="w-9 h-9 rounded-full border-[3px] border-slate-200 border-t-brand-600 animate-spin" />
        <div className="text-sm font-medium text-slate-700 text-center">{state.message}</div>
        {state.cancelable && (
          <button onClick={cancelLoading} className="btn-sm btn-ghost mt-1">Batal</button>
        )}
      </div>
    </div>
  )
}
