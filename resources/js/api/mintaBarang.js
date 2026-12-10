import { api } from './client'

// "Minta Barang" — permintaan barang persediaan (ATK dll.) lewat proksi Laporan
// (/api/minta-barang/*) yang meneruskan ke Sipeba. Pola sama dengan barang.js:
// 503 = Sipeba tidak terjangkau, halaman menampilkan banner sendiri.
const opts = { skipServerErrorToast: true }

const one = (r) => (r.data && typeof r.data === 'object' && 'data' in r.data ? r.data.data : r.data)
const list = (r) => (Array.isArray(r.data) ? r.data : Array.isArray(r.data?.data) ? r.data.data : [])

export const mintaBarangApi = {
  categories: () => api.get('/minta-barang/categories', opts).then(list),
  // → {data: StockItem[], meta: {current_page, last_page, total}}
  items: (params) => api.get('/minta-barang/items', { ...opts, params }).then((r) => r.data),
  requests: () => api.get('/minta-barang/requests', opts).then(list),
  request: (id) => api.get(`/minta-barang/requests/${id}`, opts).then(one),
  create: (body) => api.post('/minta-barang/requests', body, opts).then(one),
  cancel: (id) => api.post(`/minta-barang/requests/${id}/cancel`, {}, opts).then(one),
}

export { isUnavailable, errorMessage, fieldErrors } from './barang'
