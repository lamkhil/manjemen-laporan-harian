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

api.interceptors.response.use(
  (r) => r,
  (err) => {
    const status = err?.response?.status
    if (status === 401) {
      localStorage.removeItem('token')
      localStorage.removeItem('user')
      if (location.pathname !== '/login') location.href = '/login'
    } else if (!err?.response) {
      notify('Tidak dapat terhubung ke server.', 'error')
    } else if (status >= 500) {
      notify('Terjadi kesalahan pada server. Coba lagi.', 'error')
    }
    return Promise.reject(err)
  }
)

export const apiBase = baseURL
