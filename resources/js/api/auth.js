import { api } from './client'

export function getStoredUser() {
  try { return JSON.parse(localStorage.getItem('user') || 'null') } catch { return null }
}

export function getToken() { return localStorage.getItem('token') }

const MANAGE_ROLES = ['admin', 'koordinator_bidang', 'koordinator_subbidang']

export function isAdmin(user) { return user?.role === 'admin' }
export function canManageMaster(user) { return MANAGE_ROLES.includes(user?.role) }

/**
 * Tentukan apakah `row` (punya bidang_id/sub_bidang_id) boleh diedit user.
 * Mengembalikan null bila boleh, atau pesan alasan bila terkunci (data warisan).
 * Mencerminkan otorisasi backend (assertCanManageRecord).
 */
export function scopeLock(user, row) {
  if (isAdmin(user)) return null
  const isGlobal = !row?.bidang_id && !row?.sub_bidang_id
  if (user?.role === 'koordinator_bidang') {
    if (row?.bidang_id === user?.bidang_id) return null
    return isGlobal
      ? 'Kategori/layanan global — hubungi koordinator aplikasi (admin) untuk mengubah.'
      : 'Di luar bidang Anda — hubungi koordinator aplikasi (admin).'
  }
  if (user?.role === 'koordinator_subbidang') {
    if (row?.sub_bidang_id === user?.default_sub_bidang_id) return null
    return isGlobal
      ? 'Data global — hubungi koordinator aplikasi (admin) untuk mengubah.'
      : 'Data tingkat bidang — hubungi koordinator bidang untuk mengubah.'
  }
  return 'Anda tidak memiliki akses mengubah data ini.'
}

/**
 * scopeLock versi KATEGORI (model baru: scope_level + pivot bidangs/sub_bidangs).
 * null = boleh diedit; string = alasan terkunci (warisan).
 */
export function catScopeLock(user, row) {
  if (isAdmin(user)) return null
  const lvl = row?.scope_level || 'global'
  if (user?.role === 'koordinator_bidang') {
    if (lvl === 'bidang' && (row?.bidangs || []).some((b) => b.id === user?.bidang_id)) return null
    return lvl === 'global'
      ? 'Kategori global — hubungi koordinator aplikasi (admin) untuk mengubah.'
      : 'Di luar bidang Anda — hubungi koordinator aplikasi (admin).'
  }
  if (user?.role === 'koordinator_subbidang') {
    if (lvl === 'sub_bidang' && (row?.sub_bidangs || []).some((s) => s.id === user?.default_sub_bidang_id)) return null
    return lvl === 'global'
      ? 'Data global — hubungi koordinator aplikasi (admin) untuk mengubah.'
      : 'Data tingkat bidang — hubungi koordinator bidang untuk mengubah.'
  }
  return 'Anda tidak memiliki akses mengubah data ini.'
}

export function roleLabel(role) {
  return {
    admin: 'Administrator',
    koordinator_bidang: 'Koordinator Bidang',
    koordinator_subbidang: 'Koordinator Sub Bidang',
    staff: 'Staff',
    user: 'Staff',
  }[role] || 'Staff'
}

export async function login(nip, password, extra = {}) {
  const { data } = await api.post('/login', { nip, password, ...extra })
  localStorage.setItem('token', data.token)
  localStorage.setItem('user', JSON.stringify(data.user))
  return data.user
}

export async function logout() {
  try { await api.post('/logout') } catch {}
  localStorage.removeItem('token')
  localStorage.removeItem('user')
}

export async function fetchMe() {
  const { data } = await api.get('/me')
  localStorage.setItem('user', JSON.stringify(data))
  return data
}

export async function updateProfile(payload) {
  const { data } = await api.patch('/profile', payload)
  localStorage.setItem('user', JSON.stringify(data))
  return data
}
