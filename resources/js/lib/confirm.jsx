import { useEffect, useState } from 'react'
import { createPortal } from 'react-dom'

let counter = 0
const resolvers = new Map()

/**
 * Dialog konfirmasi reusable pengganti window.confirm().
 * Pakai: `if (!(await confirmDialog({ title, message })) ) return`
 *
 * Opsi: title, message, confirmText, cancelText, tone ('danger'|'brand').
 * Mengembalikan Promise<boolean> — true bila pengguna menekan tombol konfirmasi.
 */
export function confirmDialog(opts = {}) {
  const id = ++counter
  return new Promise((resolve) => {
    resolvers.set(id, resolve)
    window.dispatchEvent(new CustomEvent('app:confirm', { detail: { id, ...opts } }))
  })
}

function settle(id, value) {
  const resolve = resolvers.get(id)
  if (resolve) {
    resolvers.delete(id)
    resolve(value)
  }
}

const TONES = {
  danger: {
    btn: 'bg-red-600 hover:bg-red-700 focus:ring-red-500',
    iconWrap: 'bg-red-100 text-red-600',
  },
  brand: {
    btn: 'bg-brand-600 hover:bg-brand-700 focus:ring-brand-500',
    iconWrap: 'bg-brand-100 text-brand-600',
  },
}

export function ConfirmHost() {
  const [dialog, setDialog] = useState(null)

  useEffect(() => {
    function onConfirm(e) { setDialog(e.detail) }
    window.addEventListener('app:confirm', onConfirm)
    return () => window.removeEventListener('app:confirm', onConfirm)
  }, [])

  useEffect(() => {
    if (!dialog) return
    function onKey(e) {
      if (e.key === 'Escape') close(false)
      if (e.key === 'Enter') close(true)
    }
    document.addEventListener('keydown', onKey)
    const prevOverflow = document.body.style.overflow
    document.body.style.overflow = 'hidden'
    return () => {
      document.removeEventListener('keydown', onKey)
      document.body.style.overflow = prevOverflow
    }
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [dialog])

  function close(value) {
    if (dialog) settle(dialog.id, value)
    setDialog(null)
  }

  if (!dialog) return null

  const {
    title = 'Konfirmasi',
    message,
    confirmText = 'Hapus',
    cancelText = 'Batal',
    tone = 'danger',
  } = dialog
  const t = TONES[tone] || TONES.danger

  return createPortal(
    <div className="fixed inset-0 z-[110] flex items-start sm:items-center justify-center p-4 sm:p-6">
      <div className="absolute inset-0 bg-slate-900/50 backdrop-blur-sm" onClick={() => close(false)} />

      <div
        role="alertdialog"
        aria-modal="true"
        className="relative w-full max-w-md my-auto card shadow-2xl animate-scale-in"
      >
        <div className="p-5 flex items-start gap-4">
          <span className={`shrink-0 grid place-items-center w-11 h-11 rounded-full ${t.iconWrap}`}>
            <svg className="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
              <path d="M12 9v4M12 17h.01M10.3 3.86l-8.1 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.7-3.14l-8.1-14a2 2 0 0 0-3.4 0z" />
            </svg>
          </span>
          <div className="min-w-0 flex-1">
            <h2 className="font-bold text-slate-800">{title}</h2>
            {message && <p className="text-sm text-slate-600 mt-1 break-words">{message}</p>}
          </div>
        </div>

        <div className="px-5 py-3 border-t border-slate-100 bg-slate-50/60 flex justify-end gap-2">
          <button
            type="button"
            onClick={() => close(false)}
            className="px-4 py-2 rounded-lg text-sm font-semibold text-slate-600 hover:bg-slate-100"
          >
            {cancelText}
          </button>
          <button
            type="button"
            autoFocus
            onClick={() => close(true)}
            className={`px-4 py-2 rounded-lg text-sm font-semibold text-white focus:outline-none focus:ring-2 focus:ring-offset-1 ${t.btn}`}
          >
            {confirmText}
          </button>
        </div>
      </div>
    </div>,
    document.body,
  )
}
