import { useState } from 'react'
import { Routes, Route, Navigate } from 'react-router-dom'
import SplashScreen from './components/SplashScreen'
import LoginPage from './pages/LoginPage'
import DashboardPage from './pages/DashboardPage'
import CategoriesPage from './pages/CategoriesPage'
import BidangPage from './pages/BidangPage'
import BidangDetailPage from './pages/BidangDetailPage'
import SubBidangDetailPage from './pages/SubBidangDetailPage'
import UsersPage from './pages/UsersPage'
import AktivitasPage from './pages/AktivitasPage'
import AktivitasEditPage from './pages/AktivitasEditPage'
import ReportPrintPage from './pages/ReportPrintPage'
import Layout from './components/Layout'
import { getToken, getStoredUser, isAdmin, canManageMaster } from './api/auth'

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
  // Splash hanya saat buka aplikasi dalam kondisi belum login.
  const [showSplash, setShowSplash] = useState(() => !getToken())

  return (
    <>
      {showSplash && <SplashScreen onDone={() => setShowSplash(false)} />}
      <Routes>
      <Route path="/login" element={<LoginPage />} />
      <Route path="/print/:id" element={<Protected><ReportPrintPage /></Protected>} />
      <Route element={<Protected><Layout /></Protected>}>
        <Route path="/" element={<Navigate to="/aktivitas" replace />} />
        <Route path="/dashboard" element={<DashboardPage />} />
        <Route path="/categories" element={<AdminRoute><CategoriesPage /></AdminRoute>} />
        <Route path="/bidangs" element={<AdminRoute><BidangPage /></AdminRoute>} />
        <Route path="/users" element={<AdminRoute><UsersPage /></AdminRoute>} />
        <Route path="/bidangs/:id" element={<ManageRoute><BidangDetailPage /></ManageRoute>} />
        <Route path="/sub-bidangs/:id" element={<ManageRoute><SubBidangDetailPage /></ManageRoute>} />
        <Route path="/aktivitas" element={<AktivitasPage />} />
        <Route path="/aktivitas/new" element={<AktivitasEditPage />} />
        <Route path="/aktivitas/:id" element={<AktivitasEditPage />} />
        <Route path="/reports" element={<Navigate to="/aktivitas" replace />} />
        <Route path="/reports/new" element={<Navigate to="/aktivitas/new" replace />} />
      </Route>
      <Route path="*" element={<Navigate to="/" replace />} />
      </Routes>
    </>
  )
}
