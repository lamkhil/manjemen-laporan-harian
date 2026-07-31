import { useEffect, useRef, useState } from 'react'
import { useNavigate, Navigate } from 'react-router-dom'
import { login, getToken } from '../api/auth'
import { api } from '../api/client'
import { Button } from '@/ui/button'
import { Input } from '@/ui/input'

function loadTurnstileScript() {
  return new Promise((resolve) => {
    if (window.turnstile) return resolve()
    const existing = document.getElementById('cf-turnstile-script')
    if (existing) return existing.addEventListener('load', () => resolve())
    const s = document.createElement('script')
    s.id = 'cf-turnstile-script'
    s.src = 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit'
    s.async = true
    s.defer = true
    s.onload = () => resolve()
    document.head.appendChild(s)
  })
}

function LogoMark({ className = 'w-8 h-8' }) {
  return <img src="/logo.png" alt="Logo DPMPTSP Kota Surabaya" className={`${className} object-contain`} />
}

function FeatureItem({ children }) {
  return (
    <li className="flex items-start gap-3">
      <span className="mt-0.5 grid place-items-center w-5 h-5 rounded-full bg-amber-400/20 text-amber-300 shrink-0">
        <svg className="w-3 h-3" viewBox="0 0 24 24" fill="none"><path d="M5 13l4 4L19 7" stroke="currentColor" strokeWidth="2.5" strokeLinecap="round" strokeLinejoin="round" /></svg>
      </span>
      <span className="text-sm text-red-50">{children}</span>
    </li>
  )
}

export default function LoginPage() {
  const navigate = useNavigate()
  const [nip, setNip] = useState('')
  const [password, setPassword] = useState('')
  const [showPwd, setShowPwd] = useState(false)
  const [loading, setLoading] = useState(false)
  const [error, setError] = useState('')
  const [siteKey, setSiteKey] = useState('')
  const [captchaToken, setCaptchaToken] = useState('')
  const widgetRef = useRef(null)
  const widgetIdRef = useRef(null)

  if (getToken()) return <Navigate to="/dashboard" replace />

  // Ambil site key captcha (kosong = captcha nonaktif).
  useEffect(() => {
    let alive = true
    api.get('/config').then(({ data }) => { if (alive) setSiteKey(data?.turnstile_site_key || '') }).catch(() => {})
    return () => { alive = false }
  }, [])

  // Render widget Turnstile saat site key tersedia.
  useEffect(() => {
    if (!siteKey) return
    let removed = false
    loadTurnstileScript().then(() => {
      if (removed || !window.turnstile || !widgetRef.current || widgetIdRef.current !== null) return
      widgetIdRef.current = window.turnstile.render(widgetRef.current, {
        sitekey: siteKey,
        theme: 'light',
        callback: (t) => setCaptchaToken(t),
        'expired-callback': () => setCaptchaToken(''),
        'error-callback': () => setCaptchaToken(''),
      })
    })
    return () => {
      removed = true
      if (widgetIdRef.current !== null && window.turnstile) {
        try { window.turnstile.remove(widgetIdRef.current) } catch {}
        widgetIdRef.current = null
      }
    }
  }, [siteKey])

  function resetCaptcha() {
    setCaptchaToken('')
    if (widgetIdRef.current !== null && window.turnstile) {
      try { window.turnstile.reset(widgetIdRef.current) } catch {}
    }
  }

  async function onSubmit(e) {
    e.preventDefault()
    setError('')
    if (siteKey && !captchaToken) {
      setError('Selesaikan verifikasi captcha terlebih dahulu.')
      return
    }
    setLoading(true)
    try {
      const extra = siteKey ? { 'cf-turnstile-response': captchaToken } : {}
      await login(nip.trim().replace(/\s+/g, ''), password, extra)
      navigate('/dashboard', { replace: true })
    } catch (err) {
      let msg = err?.response?.data?.message
      if (!msg) {
        if (err?.response?.status === 429) msg = 'Terlalu banyak percobaan. Coba lagi sebentar lagi.'
        else if (err?.response) msg = `HTTP ${err.response.status} dari server.`
        else if (err?.request) msg = 'Tidak bisa menghubungi server. Cek koneksi internet & DNS.'
        else msg = err?.message || 'Gagal login.'
      }
      setError(msg)
      resetCaptcha()
      console.error('Login error:', err)
    } finally {
      setLoading(false)
    }
  }

  return (
    <div className="min-h-screen lg:grid lg:grid-cols-2 bg-slate-50">
      {/* Brand panel */}
      <div className="relative hidden lg:flex flex-col justify-between overflow-hidden bg-gradient-to-br from-brand-800 via-brand-900 to-slate-900 p-12 text-white">
        {/* decorative */}
        <div className="pointer-events-none absolute -top-24 -right-24 w-96 h-96 rounded-full bg-brand-500/20 blur-3xl" />
        <div className="pointer-events-none absolute -bottom-32 -left-16 w-96 h-96 rounded-full bg-amber-400/10 blur-3xl" />
        <div className="pointer-events-none absolute inset-0 opacity-[0.05]"
          style={{ backgroundImage: 'radial-gradient(circle, #fff 1px, transparent 1px)', backgroundSize: '22px 22px' }} />

        <div className="relative">
          <div className="flex items-center gap-3">
            <div className="grid place-items-center w-12 h-12 rounded-xl bg-white ring-1 ring-white/30 shadow-sm p-1.5">
              <LogoMark />
            </div>
            <div>
              <div className="font-bold tracking-tight leading-none">LaporCak</div>
              <div className="text-xs text-red-100">DPMPTSP Kota Surabaya</div>
            </div>
          </div>
        </div>

        <div className="relative max-w-md">
          <h2 className="text-3xl font-bold leading-tight tracking-tight">
            Laporan dan Portal Catatan<br />Aktivitas Kinerja.
          </h2>
          <p className="mt-3 text-sm text-red-100/90 leading-relaxed">
            Catat, pantau, dan rekap aktivitas kinerja pelayanan setiap unit dalam satu platform terpusat.
          </p>
          <ul className="mt-8 space-y-3">
            <FeatureItem>Pencatatan aktivitas per unit & sub bidang</FeatureItem>
            <FeatureItem>Rekap layanan dan statistik real-time</FeatureItem>
            <FeatureItem>Akses berjenjang sesuai peran pegawai</FeatureItem>
          </ul>
        </div>

        <div className="relative text-xs text-red-200/80">
          © {new Date().getFullYear()} Dinas Penanaman Modal & PTSP Kota Surabaya
        </div>
      </div>

      {/* Form panel */}
      <div className="flex items-center justify-center p-6 sm:p-10 min-h-screen lg:min-h-0">
        <div className="w-full max-w-md">
          {/* compact brand for mobile */}
          <div className="lg:hidden flex items-center gap-3 mb-8">
            <div className="grid place-items-center w-12 h-12 rounded-xl bg-white ring-1 ring-slate-200 shadow-sm p-1.5">
              <LogoMark />
            </div>
            <div>
              <div className="font-bold text-slate-800 leading-none">LaporCak</div>
              <div className="text-xs text-slate-500">DPMPTSP Kota Surabaya</div>
            </div>
          </div>

          <div className="mb-7">
            <h1 className="text-2xl font-bold tracking-tight text-slate-900">Masuk ke akun Anda</h1>
            <p className="mt-1 text-sm text-slate-500">Gunakan NIP/NIK dan kata sandi yang terdaftar.</p>
          </div>

          <form onSubmit={onSubmit} className="space-y-4">
            <div>
              <label className="label">NIP / NIK</label>
              <Input
                type="text"
                autoComplete="username"
                value={nip}
                onChange={(e) => setNip(e.target.value)}
                placeholder="cth. 198001012005011001"
                required
                autoFocus
              />
            </div>
            <div>
              <label className="label">Kata Sandi</label>
              <div className="relative">
                <Input
                  className="pr-11"
                  type={showPwd ? 'text' : 'password'}
                  autoComplete="current-password"
                  value={password}
                  onChange={(e) => setPassword(e.target.value)}
                  placeholder="••••••••"
                  required
                />
                <button
                  type="button"
                  onClick={() => setShowPwd((v) => !v)}
                  className="absolute inset-y-0 right-0 px-3 grid place-items-center text-slate-400 hover:text-slate-600"
                  aria-label={showPwd ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'}
                  tabIndex={-1}
                >
                  {showPwd ? (
                    <svg className="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8"><path d="M3 3l18 18M10.6 10.6a2 2 0 002.8 2.8M9.9 5.1A9.5 9.5 0 0112 5c5 0 9 4 9 7a11 11 0 01-2.2 3.1M6.3 6.3A11 11 0 003 12c0 3 4 7 9 7a9.7 9.7 0 003.6-.7" strokeLinecap="round" strokeLinejoin="round" /></svg>
                  ) : (
                    <svg className="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8"><path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7-10-7-10-7z" strokeLinecap="round" strokeLinejoin="round" /><circle cx="12" cy="12" r="3" /></svg>
                  )}
                </button>
              </div>
            </div>

            {siteKey && (
              <div ref={widgetRef} className="min-h-[65px]" />
            )}

            {error && (
              <div className="flex items-start gap-2 text-xs text-red-700 bg-red-50 border border-red-200 rounded-lg p-3">
                <svg className="w-4 h-4 mt-px shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2"><circle cx="12" cy="12" r="9" /><path d="M12 8v5M12 16h.01" strokeLinecap="round" /></svg>
                <span>{error}</span>
              </div>
            )}

            <Button type="submit" className="w-full" disabled={loading || (!!siteKey && !captchaToken)}>
              {loading ? (
                <>
                  <svg className="w-4 h-4 animate-spin" viewBox="0 0 24 24" fill="none"><circle className="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" strokeWidth="4" /><path className="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z" /></svg>
                  Memproses…
                </>
              ) : 'Masuk'}
            </Button>
          </form>

          <p className="mt-8 text-center text-xs text-slate-500">
            Butuh bantuan akses? Hubungi administrator DPMPTSP Kota Surabaya.
          </p>
        </div>
      </div>
    </div>
  )
}
