import axios from 'axios'
import { notify } from '../lib/toast'

const baseURL = import.meta.env.VITE_API_URL || '/api'

export const api = axios.create({
  baseURL,
  headers: {
    Accept: 'application/json',
    'X-Requested-With': 'XMLHttpRequest',
  },
})

api.interceptors.request.use((config) => {
  const token = localStorage.getItem('token')
  if (token) config.headers.Authorization = `Bearer ${token}`
  return config
})

// Deteksi amplop standar backend: { status, message, data, ... }.
function isEnvelope(body) {
  return (
    body && typeof body === 'object' && !Array.isArray(body) &&
    'status' in body && 'data' in body && typeof body.status === 'boolean'
  )
}

api.interceptors.response.use(
  (r) => {
    // Buka amplop secara transparan: konsumen tetap menerima payload asli di r.data.
    if (isEnvelope(r.data)) {
      r.meta = { message: r.data.message, status: r.data.status }
      r.data = r.data.data
    }
    return r
  },
  (err) => {
    const status = err?.response?.status
    // Ratakan amplop error agar err.response.data.message & .errors tetap di level atas.
    const body = err?.response?.data
    if (isEnvelope(body)) {
      err.response.data = {
        message: body.message,
        errors: body.errors ?? null,
        ...(body.data && typeof body.data === 'object' ? body.data : {}),
      }
    }
    if (status === 401) {
      localStorage.removeItem('token')
      localStorage.removeItem('user')
      if (location.pathname !== '/login') location.href = '/login'
    } else if (!err?.response) {
      notify('Tidak dapat terhubung ke server.', 'error')
    } else if (status >= 500 && !err?.config?.skipServerErrorToast) {
      notify('Terjadi kesalahan pada server. Coba lagi.', 'error')
    }
    return Promise.reject(err)
  }
)

export const apiBase = baseURL
