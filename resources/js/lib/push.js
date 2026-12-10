import { api } from '../api/client'

/**
 * Web Push untuk Laporan: daftar service worker, minta izin, simpan langganan.
 * Di iPhone/iPad push hanya jalan bila Laporan dipasang ke Layar Utama.
 */
export const pushSupported = () =>
  typeof window !== 'undefined' && 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window
export const isIos = () => /iPhone|iPad|iPod/.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1)
export const isStandalone = () => window.matchMedia?.('(display-mode: standalone)').matches || navigator.standalone === true

function keyBytes(base64) {
  const padding = '='.repeat((4 - (base64.length % 4)) % 4)
  const raw = atob((base64 + padding).replace(/-/g, '+').replace(/_/g, '/'))
  return Uint8Array.from([...raw].map((c) => c.charCodeAt(0)))
}

function encoding() {
  const enc = window.PushManager?.supportedContentEncodings
  return enc && !enc.includes('aes128gcm') ? 'aesgcm' : 'aes128gcm'
}

export async function registration() {
  if (!pushSupported()) return null
  return (await navigator.serviceWorker.getRegistration('/')) || navigator.serviceWorker.register('/sw.js', { scope: '/' })
}

export async function currentSubscription() {
  const reg = await registration()
  return reg ? reg.pushManager.getSubscription() : null
}

/** @returns {Promise<void>} melempar Error berpesan ramah bila gagal. */
export async function enablePush(publicKey) {
  if (!pushSupported()) {
    throw new Error(isIos() && !isStandalone()
      ? 'Di iPhone/iPad: ketuk Bagikan → Tambah ke Layar Utama, buka Laporan dari ikon itu, lalu nyalakan notifikasi.'
      : 'Browser ini belum mendukung notifikasi push.')
  }
  if (!publicKey) throw new Error('Notifikasi push belum diaktifkan di server.')
  const perm = await Notification.requestPermission()
  if (perm !== 'granted') {
    throw new Error(perm === 'denied'
      ? 'Izin notifikasi diblokir. Buka pengaturan situs (ikon gembok), izinkan Notifikasi, lalu coba lagi.'
      : 'Izin notifikasi belum diberikan.')
  }
  const reg = await registration()
  await navigator.serviceWorker.ready
  let sub = await reg.pushManager.getSubscription()
  const key = keyBytes(publicKey)
  if (sub) {
    const cur = sub.options?.applicationServerKey && new Uint8Array(sub.options.applicationServerKey)
    if (cur && (cur.length !== key.length || cur.some((v, i) => v !== key[i]))) { await sub.unsubscribe(); sub = null }
  }
  sub ||= await reg.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: key })
  await api.post('/notifikasi/push', { ...sub.toJSON(), content_encoding: encoding() })
}

/** Perbarui langganan di server bila izin sudah ada (mis. ganti akun di HP yang sama). */
export async function syncPush() {
  if (!pushSupported() || Notification.permission !== 'granted') return false
  const sub = await currentSubscription()
  if (!sub) return false
  await api.post('/notifikasi/push', { ...sub.toJSON(), content_encoding: encoding() }).catch(() => {})
  return true
}

export async function disablePush() {
  const sub = await currentSubscription()
  if (!sub) return
  await api.delete('/notifikasi/push', { data: { endpoint: sub.endpoint } }).catch(() => {})
  await sub.unsubscribe()
}
