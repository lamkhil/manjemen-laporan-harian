import { lazy, Suspense } from 'react'
import { Routes, Route, Navigate } from 'react-router-dom'
import Layout from './components/Layout'
import ErrorBoundary from './components/ErrorBoundary'
import { Toaster } from '@/ui/sonner'
import { getToken, getStoredUser, isAdmin, canManageMaster } from './api/auth'

// Code-splitting: tiap halaman jadi chunk terpisah → load awal lebih kecil & cepat.
const LoginPage = lazy(() => import('./pages/LoginPage'))
const DashboardPage = lazy(() => import('./pages/DashboardPage'))
const CategoriesPage = lazy(() => import('./pages/CategoriesPage'))
const JenisLayananPage = lazy(() => import('./pages/JenisLayananPage'))
const BidangPage = lazy(() => import('./pages/BidangPage'))
const BidangDetailPage = lazy(() => import('./pages/BidangDetailPage'))
const SubBidangDetailPage = lazy(() => import('./pages/SubBidangDetailPage'))
const UsersPage = lazy(() => import('./pages/UsersPage'))
const AktivitasPage = lazy(() => import('./pages/AktivitasPage'))
const GratifikasiPage = lazy(() => import('./pages/GratifikasiPage'))
const MintaBarangPage = lazy(() => import('./pages/MintaBarangPage'))
const NotifikasiPage = lazy(() => import('./pages/NotifikasiPage'))
const RekapPage = lazy(() => import('./pages/RekapPage'))
const VerifikasiTeknisPage = lazy(() => import('./pages/VerifikasiTeknisPage'))
const KehadiranPemohonPage = lazy(() => import('./pages/KehadiranPemohonPage'))
const PengunjungSppPage = lazy(() => import('./pages/PengunjungSppPage'))
const PengunjungOnlinePage = lazy(() => import('./pages/PengunjungOnlinePage'))
const KlinikInvestasiPage = lazy(() => import('./pages/KlinikInvestasiPage'))
const PenanamanModalPage = lazy(() => import('./pages/PenanamanModalPage'))
const AktivitasEditPage = lazy(() => import('./pages/AktivitasEditPage'))
const ProfilePage = lazy(() => import('./pages/ProfilePage'))
const DocsPage = lazy(() => import('./pages/DocsPage'))
const ReleaseNotesPage = lazy(() => import('./pages/ReleaseNotesPage'))
const ReportPrintPage = lazy(() => import('./pages/ReportPrintPage'))
const WhatsappPage = lazy(() => import('./pages/WhatsappPage'))
const TelegramPage = lazy(() => import('./pages/TelegramPage'))
const BarangSayaPage = lazy(() => import('./pages/BarangSayaPage'))
const BarangDetailPage = lazy(() => import('./pages/BarangDetailPage'))

function PageLoader() {
  return (
    <div className="grid place-items-center py-20">
      <div className="w-8 h-8 rounded-full border-[3px] border-slate-200 border-t-brand-600 animate-spin" />
    </div>
  )
}

function Protected({ children }) {
  if (!getToken()) return <Navigate to="/login" replace />
  return children
}

// Hanya admin penuh (kategori, unit/bidang, pegawai).
function AdminRoute({ children }) {
  if (!getToken()) return <Navigate to="/login" replace />
  if (!isAdmin(getStoredUser())) return <Navigate to="/aktivitas" replace />
  return children
}

// Admin + koordinator (jenis layanan, sub bidang, loket).
function ManageRoute({ children }) {
  if (!getToken()) return <Navigate to="/login" replace />
  if (!canManageMaster(getStoredUser())) return <Navigate to="/aktivitas" replace />
  return children
}

export default function App() {
  return (
    <>
      <ErrorBoundary>
      <Suspense fallback={<PageLoader />}>
      <Routes>
      <Route path="/login" element={<LoginPage />} />
      <Route path="/docs" element={<DocsPage />} />
      {/* Halaman publik, sengaja tidak ditautkan di menu navigasi. */}
      <Route path="/release-notes" element={<ReleaseNotesPage />} />
      <Route path="/print/:id" element={<Protected><ReportPrintPage /></Protected>} />
      <Route element={<Protected><Layout /></Protected>}>
        <Route path="/" element={<Navigate to="/aktivitas" replace />} />
        <Route path="/dashboard" element={<DashboardPage />} />
        <Route path="/categories" element={<AdminRoute><CategoriesPage /></AdminRoute>} />
        <Route path="/jenis-layanans" element={<AdminRoute><JenisLayananPage /></AdminRoute>} />
        <Route path="/bidangs" element={<AdminRoute><BidangPage /></AdminRoute>} />
        <Route path="/users" element={<ManageRoute><UsersPage /></ManageRoute>} />
        <Route path="/whatsapp" element={<AdminRoute><WhatsappPage /></AdminRoute>} />
        <Route path="/telegram" element={<AdminRoute><TelegramPage /></AdminRoute>} />
        <Route path="/bidangs/:id" element={<ManageRoute><BidangDetailPage /></ManageRoute>} />
        <Route path="/sub-bidangs/:id" element={<ManageRoute><SubBidangDetailPage /></ManageRoute>} />
        <Route path="/aktivitas" element={<AktivitasPage />} />
        <Route path="/gratifikasi" element={<GratifikasiPage />} />
        <Route path="/barang" element={<BarangSayaPage />} />
        <Route path="/barang/:id" element={<BarangDetailPage />} />
        <Route path="/rekap" element={<RekapPage />} />
        <Route path="/verifikasi-teknis" element={<VerifikasiTeknisPage />} />
        <Route path="/kehadiran-pemohon" element={<KehadiranPemohonPage />} />
        <Route path="/pengunjung-spp" element={<PengunjungSppPage />} />
        <Route path="/pengunjung-online" element={<PengunjungOnlinePage />} />
        <Route path="/klinik-investasi" element={<KlinikInvestasiPage />} />
        <Route path="/penanaman-modal" element={<PenanamanModalPage />} />
        <Route path="/aktivitas/new" element={<AktivitasEditPage />} />
        <Route path="/aktivitas/:id" element={<AktivitasEditPage />} />
        <Route path="/minta-barang" element={<MintaBarangPage />} />
        <Route path="/notifikasi" element={<NotifikasiPage />} />
        <Route path="/profile" element={<ProfilePage />} />
        <Route path="/reports" element={<Navigate to="/aktivitas" replace />} />
        <Route path="/reports/new" element={<Navigate to="/aktivitas/new" replace />} />
      </Route>
      <Route path="*" element={<Navigate to="/" replace />} />
      </Routes>
      </Suspense>
      </ErrorBoundary>
      <Toaster />
    </>
  )
}
