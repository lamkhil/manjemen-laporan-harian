import { useEffect, useState } from 'react'

let counter = 0

/** Tampilkan toast dari mana saja: notify('Tersimpan', 'success'|'error'|'info') */
export function notify(message, type = 'success') {
  if (!message) return
  window.dispatchEvent(new CustomEvent('app:toast', { detail: { id: ++counter, message, type } }))
}

const STYLES = {
  success: { ring: 'border-emerald-200', icon: 'text-emerald-600', bar: 'bg-emerald-500' },
  error: { ring: 'border-red-200', icon: 'text-red-600', bar: 'bg-red-500' },
  info: { ring: 'border-brand-200', icon: 'text-brand-600', bar: 'bg-brand-500' },
}

function Icon({ type }) {
  const cls = 'w-5 h-5'
  if (type === 'error') return <svg className={cls} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2"><circle cx="12" cy="12" r="9" /><path d="M12 8v5M12 16h.01" strokeLinecap="round" /></svg>
  if (type === 'info') return <svg className={cls} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2"><circle cx="12" cy="12" r="9" /><path d="M12 11v5M12 8h.01" strokeLinecap="round" /></svg>
  return <svg className={cls} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2"><circle cx="12" cy="12" r="9" /><path d="M8.5 12.5l2.5 2.5 4.5-5" strokeLinecap="round" strokeLinejoin="round" /></svg>
}

export function ToastHost() {
  const [toasts, setToasts] = useState([])

  useEffect(() => {
    function onToast(e) {
      const t = e.detail
      setToasts((cur) => [...cur, t])
      setTimeout(() => setToasts((cur) => cur.filter((x) => x.id !== t.id)), 4200)
    }
    window.addEventListener('app:toast', onToast)
    return () => window.removeEventListener('app:toast', onToast)
  }, [])

  function close(id) { setToasts((cur) => cur.filter((x) => x.id !== id)) }

  return (
    <div className="fixed z-[100] top-4 right-4 space-y-2 w-80 max-w-[calc(100vw-2rem)]">
      {toasts.map((t) => {
        const s = STYLES[t.type] || STYLES.success
        return (
          <div key={t.id} className={`relative overflow-hidden card border ${s.ring} shadow-lg p-3 pl-4 flex items-start gap-3 animate-slide-in-right`}>
            <span className={`absolute left-0 inset-y-0 w-1 ${s.bar}`} />
            <span className={`shrink-0 ${s.icon}`}><Icon type={t.type} /></span>
            <div className="text-sm text-slate-700 flex-1 break-words">{t.message}</div>
            <button onClick={() => close(t.id)} className="shrink-0 text-slate-400 hover:text-slate-600" aria-label="Tutup">
              <svg className="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2"><path d="M6 6l12 12M18 6L6 18" strokeLinecap="round" /></svg>
            </button>
          </div>
        )
      })}
    </div>
  )
}
