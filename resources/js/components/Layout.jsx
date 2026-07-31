import { useState, useEffect, useRef } from 'react'
import { NavLink, Outlet, useNavigate, useLocation, Link } from 'react-router-dom'
import { logout, getStoredUser, isAdmin, canManageMaster, roleLabel } from '../api/auth'
import { ToastHost } from '../lib/toast'
import { ConfirmHost } from '../lib/confirm'
import { LoadingHost } from '../lib/loading'
import NotificationBell from './NotificationBell'
import GratifikasiReminderModal from './GratifikasiReminderModal'

const I = {
  home: 'M3 11l9-7 9 7M5 10v10h14V10',
  activity: 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4',
  tag: 'M20.6 13.4l-7.2 7.2a2 2 0 01-2.8 0l-7.2-7.2A2 2 0 013 12V5a2 2 0 012-2h7a2 2 0 011.4.6l7.2 7.2a2 2 0 010 2.6zM7.5 7.5h.01',
  building: 'M3 21h18M5 21V5a2 2 0 012-2h10a2 2 0 012 2v16M9 7h.01M9 11h.01M9 15h.01M15 7h.01M15 11h.01M15 15h.01',
  service: 'M4 21h16M5 21V11l7-5 7 5v10M9 21v-5a3 3 0 016 0v5',
  pin: 'M12 21s7-5.5 7-11a7 7 0 10-14 0c0 5.5 7 11 7 11z M12 10a1.5 1.5 0 100-3 1.5 1.5 0 000 3z',
  window: 'M4 5h16a1 1 0 011 1v12a1 1 0 01-1 1H4a1 1 0 01-1-1V6a1 1 0 011-1zM3 9h18',
  users: 'M17 21v-2a4 4 0 00-4-4H7a4 4 0 00-4 4v2M11 7a4 4 0 11-8 0 4 4 0 018 0zM21 21v-2a4 4 0 00-3-3.9M16 3.1a4 4 0 010 7.8',
  book: 'M4 19.5A2.5 2.5 0 016.5 17H20M4 19.5A2.5 2.5 0 006.5 22H20V2H6.5A2.5 2.5 0 004 4.5v15z',
  chart: 'M4 19V5M4 19h16M8 17v-6M12 17V8M16 17v-9',
  shield: 'M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z M9 12l2 2 4-4',
  chat: 'M21 11.5a8.38 8.38 0 01-.9 3.8 8.5 8.5 0 01-7.6 4.7 8.38 8.38 0 01-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 01-.9-3.8 8.5 8.5 0 014.7-7.6 8.38 8.38 0 013.8-.9h.5a8.48 8.48 0 018 8v.5z',
}

function NavIcon({ d }) {
  return <svg className="w-[18px] h-[18px] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.7" strokeLinecap="round" strokeLinejoin="round"><path d={d} /></svg>
}

export default function Layout() {
  const navigate = useNavigate()
  const location = useLocation()
  const user = getStoredUser()
  const [drawerOpen, setDrawerOpen] = useState(false)
  const [menuOpen, setMenuOpen] = useState(false)
  const menuRef = useRef(null)

  const admin = isAdmin(user)
  const canManage = canManageMaster(user)

  const sections = [
    {
      title: null,
      items: [
        { to: '/dashboard', label: 'Beranda', icon: I.home },
        { to: '/aktivitas', label: 'Aktivitas', icon: I.activity },
        { to: '/gratifikasi', label: 'Pengendalian Gratifikasi', icon: I.shield },
        { to: '/rekap', label: 'Rekap (Semua)', icon: I.chart },
        { to: '/kehadiran-pemohon', label: 'Kehadiran Pemohon di MPP', icon: I.users },
        { to: '/pengunjung-spp', label: 'Pengunjung SPP', icon: I.window },
        { to: '/pengunjung-online', label: 'Pengunjung Online MPP', icon: I.chart },
        { to: '/klinik-investasi', label: 'Pengunjung Klinik Investasi', icon: I.tag },
        { to: '/penanaman-modal', label: 'Penanaman Modal', icon: I.building },
        { to: '/verifikasi-teknis', label: 'Verifikasi Teknis', icon: I.service },
      ],
    },
    {
      title: 'Master Data',
      show: admin || canManage,
      items: [
        admin && { to: '/categories', label: 'Kategori', icon: I.tag },
        admin && { to: '/jenis-layanans', label: 'Jenis Layanan', icon: I.service },
        admin && { to: '/bidangs', label: 'Unit', icon: I.building },
        !admin && user?.role === 'koordinator_bidang' && user?.bidang_id && { to: `/bidangs/${user.bidang_id}`, label: 'Bidang Saya', icon: I.building },
        !admin && user?.role === 'koordinator_subbidang' && user?.default_sub_bidang_id && { to: `/sub-bidangs/${user.default_sub_bidang_id}`, label: 'Sub Bidang Saya', icon: I.pin },
      ].filter(Boolean),
    },
    {
      title: 'Sistem',
      show: admin || canManage,
      items: [
        (admin || canManage) && { to: '/users', label: 'Pegawai', icon: I.users },
        admin && { to: '/whatsapp', label: 'WhatsApp', icon: I.chat },
      ].filter(Boolean),
    },
    {
      title: null,
      items: [{ to: '/docs', label: 'Panduan', icon: I.book }],
    },
  ]

  const flatItems = sections.flatMap((s) => s.items)
  const current = flatItems.find((it) => location.pathname === it.to || location.pathname.startsWith(it.to + '/'))
  const pageTitle = current?.label
    || (location.pathname.startsWith('/sub-bidangs') ? 'Sub Bidang'
      : location.pathname.startsWith('/bidangs') ? 'Unit'
        : 'Beranda')

  useEffect(() => { setDrawerOpen(false); setMenuOpen(false) }, [location.pathname])
  useEffect(() => {
    document.body.style.overflow = drawerOpen ? 'hidden' : ''
    return () => { document.body.style.overflow = '' }
  }, [drawerOpen])
  useEffect(() => {
    function onClick(e) { if (menuRef.current && !menuRef.current.contains(e.target)) setMenuOpen(false) }
    document.addEventListener('mousedown', onClick)
    return () => document.removeEventListener('mousedown', onClick)
  }, [])

  async function handleLogout() {
    await logout()
    navigate('/login', { replace: true })
  }

  // Panji Merdeka: sidebar marun. Aktif = pelat emas kecil di kiri + sorot putih;
  // nonaktif = teks krem, hover sorot putih tipis.
  const navCls = ({ isActive }) =>
    `flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition-colors ${
      isActive
        ? 'bg-white/[0.13] text-white shadow-[inset_3px_0_0_0_#e0a526]'
        : 'text-[#f1ddc4]/80 hover:bg-white/10 hover:text-white'
    }`

  const initials = (user?.name || '?').split(' ').map((w) => w[0]).slice(0, 2).join('').toUpperCase()

  const Brand = (
    <div className="flex items-center gap-3">
      <div className="grid place-items-center w-10 h-10 rounded-xl bg-white ring-1 ring-gold-400/40 shadow-sm p-1">
        <img src="/logo.png" alt="Logo" className="w-full h-full object-contain" />
      </div>
      <div>
        <div className="font-extrabold text-white leading-none tracking-tight">LaporCak</div>
        <div className="text-[11px] text-gold-200/80 mt-0.5">DPMPTSP Surabaya</div>
      </div>
    </div>
  )

  const SidebarBody = (
    <>
      <div className="px-4 py-4 border-b border-white/10 space-y-3">
        {Brand}
        {/* Penanda HUT RI ke-81 — pelat emas Garuda di panji marun. */}
        <div className="flex items-center gap-2 rounded-lg border border-gold-400/40 bg-white/[0.06] px-2.5 py-1.5">
          <svg className="w-4 h-4 shrink-0 text-gold-400" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
            <path d="M12 2l2.4 5 5.6.8-4 4 .9 5.5L12 19.8 7.1 22.3 8 16.8l-4-4 5.6-.8z" />
          </svg>
          <span className="text-[11px] font-bold leading-tight text-gold-100">
            Dirgahayu RI ke-81
            <span className="block font-medium text-gold-300/80">17 Agustus 2026</span>
          </span>
        </div>
      </div>
      <nav className="p-3 space-y-4 flex-1 overflow-y-auto">
        {sections.map((s, i) => (
          (s.show === undefined || s.show) && s.items.length > 0 && (
            <div key={i} className="space-y-1">
              {s.title && <div className="px-3 pt-1 pb-1 text-[10px] font-bold uppercase tracking-[0.14em] text-gold-300">{s.title}</div>}
              {s.items.map((it) => (
                <NavLink key={it.to} to={it.to} className={navCls}>
                  <NavIcon d={it.icon} /> {it.label}
                </NavLink>
              ))}
            </div>
          )
        ))}
      </nav>
      <div className="p-3 border-t border-white/10">
        <div className="flex items-center gap-3 px-1 py-1">
          <div className="grid place-items-center w-9 h-9 rounded-full bg-gold-400/20 text-gold-100 text-xs font-bold ring-1 ring-gold-400/30">{initials}</div>
          <div className="min-w-0">
            <div className="text-sm font-medium text-white truncate">{user?.name}</div>
            <div className="text-xs text-gold-200/80 truncate">{roleLabel(user?.role)}</div>
          </div>
        </div>
      </div>
    </>
  )

  // Panel upacara: marun pekat + motif kawung emas samar + tepi kanan emas tipis.
  // text-[#f1ddc4] = warna dasar krem: jaga teks tanpa warna eksplisit tetap terbaca
  // di atas marun (jangan sampai mewarisi tinta gelap dari body).
  const sidebarSkin = 'bg-[#6e1023] batik-kawung border-r border-gold-500/25 text-[#f1ddc4]'

  return (
    <div className="min-h-screen flex flex-col bg-[#f4efe4]">
      {/* Pita HUT RI ke-81 — gradasi merah → oranye → emas Garuda, sepanjang layar. */}
      <div className="h-2 w-full bg-merah-emas" />

      <div className="flex flex-1 min-h-0">
      {/* Desktop sidebar — panji upacara marun */}
      <aside className={`w-64 ${sidebarSkin} hidden md:flex md:flex-col md:sticky md:top-0 md:h-[calc(100vh-8px)]`}>
        {SidebarBody}
      </aside>

      {/* Mobile drawer */}
      {drawerOpen && <div className="fixed inset-0 bg-black/40 z-40 md:hidden animate-overlay-in" onClick={() => setDrawerOpen(false)} aria-hidden="true" />}
      <aside className={`fixed inset-y-0 left-0 z-50 w-64 ${sidebarSkin} flex flex-col transform transition-transform duration-200 md:hidden ${drawerOpen ? 'translate-x-0' : '-translate-x-full'}`}>
        {SidebarBody}
      </aside>

      <div className="flex-1 min-w-0 flex flex-col">
        {/* Top bar */}
        <header className="sticky top-0 z-30 bg-white/90 backdrop-blur border-b border-slate-200">
          <div className="h-14 px-4 md:px-6 flex items-center gap-3">
            <button onClick={() => setDrawerOpen(true)} className="md:hidden p-2 -ml-2 rounded-lg text-slate-600 hover:bg-slate-100" aria-label="Buka menu">
              <svg className="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round"><path d="M3 6h18M3 12h18M3 18h18" /></svg>
            </button>
            <h1 className="text-base font-semibold text-slate-800 truncate">{pageTitle}</h1>

            <div className="ml-auto flex items-center gap-1.5">
              <NotificationBell />
              <div className="relative" ref={menuRef}>
                <button onClick={() => setMenuOpen((v) => !v)} className="flex items-center gap-2 pl-1.5 pr-2 py-1 rounded-lg hover:bg-slate-100">
                  <span className="grid place-items-center w-8 h-8 rounded-full bg-brand-100 text-brand-700 text-xs font-bold">{initials}</span>
                  <span className="hidden sm:block text-sm font-medium text-slate-700 max-w-[140px] truncate">{user?.name}</span>
                  <svg className="hidden sm:block w-4 h-4 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2"><path d="M6 9l6 6 6-6" strokeLinecap="round" strokeLinejoin="round" /></svg>
                </button>
                {menuOpen && (
                  <div className="absolute right-0 mt-2 w-56 card shadow-lg overflow-hidden z-50 animate-scale-in origin-top-right">
                    <div className="px-4 py-3 border-b border-slate-100">
                      <div className="text-sm font-medium text-slate-800 truncate">{user?.name}</div>
                      <div className="text-xs text-slate-400 truncate">{user?.email || user?.nip}</div>
                      <span className="pill bg-brand-50 text-brand-700 mt-2">{roleLabel(user?.role)}</span>
                    </div>
                    <Link to="/profile" className="w-full flex items-center gap-2 px-4 py-2.5 text-sm text-slate-700 hover:bg-slate-50">
                      <svg className="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8"><path d="M12 12a4 4 0 100-8 4 4 0 000 8zM4 20c0-3.3 3.6-6 8-6s8 2.7 8 6" strokeLinecap="round" strokeLinejoin="round" /></svg>
                      Pengaturan Profil
                    </Link>
                    <button onClick={handleLogout} className="w-full flex items-center gap-2 px-4 py-2.5 text-sm text-red-600 hover:bg-red-50 border-t border-slate-100">
                      <svg className="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8"><path d="M16 17l5-5-5-5M21 12H9M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4" strokeLinecap="round" strokeLinejoin="round" /></svg>
                      Keluar
                    </button>
                  </div>
                )}
              </div>
            </div>
          </div>
        </header>

        <main className="flex-1 p-4 md:p-6">
          <div key={location.pathname} className="max-w-7xl mx-auto animate-fade-in-up">
            <Outlet />
          </div>
        </main>
      </div>
      </div>

      {/* FAB global: Aktivitas Baru (disembunyikan saat sudah di form aktivitas) */}
      {!location.pathname.startsWith('/aktivitas/') && (
        <Link to="/aktivitas/new" aria-label="Aktivitas Baru"
          className="fixed bottom-5 right-5 z-40 flex items-center gap-2 rounded-full bg-merah-emas text-white shadow-lg shadow-brand-600/30 ring-2 ring-gold-400/60 hover:brightness-95 active:scale-95 transition pl-4 pr-5 h-14">
          <svg className="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.2" strokeLinecap="round" strokeLinejoin="round"><path d="M12 5v14M5 12h14" /></svg>
          <span className="font-semibold text-sm hidden sm:block">Aktivitas Baru</span>
        </Link>
      )}

      <GratifikasiReminderModal />
      <ToastHost />
      <ConfirmHost />
      <LoadingHost />
    </div>
  )
}
