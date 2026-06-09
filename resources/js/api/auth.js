import { api } from './client'

export function getStoredUser() {
  try { return JSON.parse(localStorage.getItem('user') || 'null') } catch { return null }
}

export function getToken() { return localStorage.getItem('token') }

const MANAGE_ROLES = ['admin', 'koordinator_bidang', 'koordinator_subbidang']

export function isAdmin(user) { return user?.role === 'admin' }
export function canManageMaster(user) { return MANAGE_ROLES.includes(user?.role) }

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
