import { useEffect, useState } from 'react'

export default function SplashScreen({ onDone, duration = 2200 }) {
  const [leaving, setLeaving] = useState(false)

  useEffect(() => {
    const t1 = setTimeout(() => setLeaving(true), duration)
    const t2 = setTimeout(() => onDone?.(), duration + 550)
    return () => { clearTimeout(t1); clearTimeout(t2) }
  }, [duration, onDone])

  return (
    <div
      className={`fixed inset-0 z-[200] grid place-items-center overflow-hidden bg-gradient-to-br from-brand-700 via-brand-800 to-slate-900 transition-all duration-500 ${leaving ? 'opacity-0 scale-110 pointer-events-none' : 'opacity-100'}`}
    >
      {/* dekorasi */}
      <div className="absolute -top-24 -right-24 w-96 h-96 rounded-full bg-brand-500/30 blur-3xl animate-pulse" />
      <div className="absolute -bottom-32 -left-20 w-96 h-96 rounded-full bg-amber-400/10 blur-3xl animate-pulse" />
      <div className="pointer-events-none absolute inset-0 opacity-[0.06]" style={{ backgroundImage: 'radial-gradient(circle, #fff 1px, transparent 1px)', backgroundSize: '22px 22px' }} />

      <div className="relative flex flex-col items-center text-center px-6">
        {/* logo + glow ring */}
        <div className="relative mb-7">
          <span className="absolute inset-0 rounded-3xl ring-2 ring-white/40 animate-ring-pulse" />
          <span className="absolute -inset-3 rounded-[2rem] bg-white/10 blur-xl animate-pulse" />
          <div className="relative grid place-items-center w-24 h-24 rounded-3xl bg-white shadow-2xl ring-1 ring-white/30 animate-pop">
            <img src="/logo.png" alt="Logo" className="w-16 h-16 object-contain animate-floaty" />
          </div>
        </div>

        <h1 className="text-3xl font-bold tracking-tight text-white animate-fade-in-up">LaporCak</h1>
        <p className="mt-1.5 text-sm text-blue-100/90 animate-fade-in-up" style={{ animationDelay: '.12s', animationFillMode: 'both' }}>
          Sistem Laporan Harian DPMPTSP
        </p>

        {/* loading bar */}
        <div className="mt-9 h-1.5 w-48 rounded-full bg-white/15 overflow-hidden">
          <div className="h-full rounded-full bg-gradient-to-r from-amber-300 via-white to-amber-200 animate-loadbar" />
        </div>
        <div className="mt-3 text-[11px] tracking-widest uppercase text-blue-100/60 animate-fade-in-up" style={{ animationDelay: '.2s', animationFillMode: 'both' }}>
          Memuat…
        </div>
      </div>

      <div className="absolute bottom-6 text-xs text-blue-100/60">© {new Date().getFullYear()} DPMPTSP Kota Surabaya</div>
    </div>
  )
}
