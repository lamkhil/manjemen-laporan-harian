import { api } from './client'

// "Barang Saya" — semua permintaan lewat proksi Laporan (/api/barang/*) yang
// meneruskan ke Sipeba. 503 = Sipeba tidak terjangkau; halaman menampilkan
// banner sendiri, jadi toast "kesalahan server" global dimatikan.
const opts = { skipServerErrorToast: true }

// Sipeba membalas {data: ...}; bila suatu saat ia juga mengirim `message`,
// amplop Laporan sudah membuka lapisan itu — tangani kedua bentuk.
const one = (r) => (r.data && typeof r.data === 'object' && 'data' in r.data ? r.data.data : r.data)
const list = (r) => (Array.isArray(r.data) ? r.data : Array.isArray(r.data?.data) ? r.data.data : [])

export const barangApi = {
  summary: () => api.get('/barang/summary', opts).then(one),
  locations: () => api.get('/barang/locations', opts).then(list),
  myItems: () => api.get('/barang/my-items', opts).then(list),
  search: (params) => api.get('/barang/items', { ...opts, params }).then((r) => r.data),
  item: (id) => api.get(`/barang/items/${id}`, opts).then(one),
  claim: (id, body) => api.post(`/barang/items/${id}/claim`, body, opts).then(one),
  release: (id, body) => api.post(`/barang/items/${id}/release`, body, opts).then(one),
  requests: () => api.get('/barang/maintenance-requests', opts).then(list),
  createRequest: (formData) =>
    api.post('/barang/maintenance-requests', formData, { ...opts, timeout: 60000 }).then(one),
}

export function isUnavailable(err) {
  return err?.response?.status === 503 || !err?.response
}

// Pesan galat ramah dari respons backend (422/403/404/503).
export function errorMessage(err, fallback = 'Terjadi kendala. Silakan coba lagi.') {
  const d = err?.response?.data
  if (d?.message) return d.message
  if (!err?.response) return 'Tidak dapat terhubung. Periksa koneksi internet Anda.'
  return fallback
}

export function fieldErrors(err) {
  const errs = err?.response?.data?.errors
  if (!errs || typeof errs !== 'object') return {}
  return Object.fromEntries(Object.entries(errs).map(([k, v]) => [k, Array.isArray(v) ? v[0] : String(v)]))
}
