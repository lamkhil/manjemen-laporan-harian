import { apiBase } from './client'
import { getToken } from './auth'
import { showLoading, hideLoading } from '../lib/loading'

/**
 * Unduh file biner dari endpoint API yang dilindungi (PDF/Excel/CSV).
 *
 * Memakai fetch mentah (axios kurang pas untuk blob besar), tapi meniru
 * perilaku penting axios client:
 *  - Kirim `Accept: application/json` + `X-Requested-With` agar server membalas
 *    401 JSON saat token kedaluwarsa — BUKAN halaman HTML login. Tanpa ini,
 *    respons HTML ikut terunduh sebagai file ".htm"/".pdf" yang rusak.
 *  - Pada 401: bersihkan token & arahkan ke /login (sama seperti interceptor).
 *  - Tolak unduh bila body ternyata HTML (mis. redirect 200 ke SPA).
 *
 * @param {string} path  Path relatif terhadap apiBase, mis. `/aktivitas/export?...`
 * @param {string} filename  Nama file unduhan.
 */
export async function downloadFile(path, filename, { loadingMessage = 'Menyiapkan unduhan…' } = {}) {
  const url = path.startsWith('http') ? path : `${apiBase}${path}`
  const token = getToken()
  const controller = new AbortController()
  showLoading(loadingMessage, () => controller.abort())
  try {
    const r = await fetch(url, {
      signal: controller.signal,
      headers: {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        ...(token ? { Authorization: `Bearer ${token}` } : {}),
      },
    })

    if (r.status === 401) {
      localStorage.removeItem('token')
      localStorage.removeItem('user')
      if (location.pathname !== '/login') location.href = '/login'
      throw new Error('Sesi berakhir. Silakan masuk kembali.')
    }
    if (!r.ok) throw new Error('Gagal mengunduh.')

    const blob = await r.blob()
    // Jaga-jaga: server membalas 200 tapi isinya HTML (mis. fallback SPA).
    if (blob.type.includes('text/html')) throw new Error('Gagal mengunduh.')

    const a = document.createElement('a')
    a.href = URL.createObjectURL(blob)
    a.download = filename
    a.click()
    URL.revokeObjectURL(a.href)
  } catch (e) {
    if (e?.name === 'AbortError') return // dibatalkan pengguna — diam saja
    throw e
  } finally {
    hideLoading()
  }
}

/**
 * Buka PDF/berkas di tab baru (endpoint dilindungi Bearer → tak bisa pakai <a> biasa).
 * Menampilkan overlay loading selama berkas disiapkan.
 */
export async function openPdfPreview(path, { loadingMessage = 'Menyiapkan pratinjau…' } = {}) {
  const url = path.startsWith('http') ? path : `${apiBase}${path}`
  const token = getToken()
  const controller = new AbortController()
  showLoading(loadingMessage, () => controller.abort())
  try {
    const r = await fetch(url, {
      signal: controller.signal,
      headers: {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        ...(token ? { Authorization: `Bearer ${token}` } : {}),
      },
    })
    if (r.status === 401) {
      localStorage.removeItem('token')
      localStorage.removeItem('user')
      if (location.pathname !== '/login') location.href = '/login'
      throw new Error('Sesi berakhir. Silakan masuk kembali.')
    }
    if (!r.ok) throw new Error('Gagal memuat pratinjau.')
    const blob = await r.blob()
    window.open(URL.createObjectURL(blob), '_blank', 'noopener')
  } catch (e) {
    if (e?.name === 'AbortError') return // dibatalkan pengguna — diam saja
    throw e
  } finally {
    hideLoading()
  }
}
