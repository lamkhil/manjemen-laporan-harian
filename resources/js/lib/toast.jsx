import { toast } from '@/ui/sonner'

/**
 * Tampilkan toast dari mana saja: notify('Tersimpan', 'success'|'error'|'info').
 * Kini meneruskan ke sonner (Toaster dipasang di App.jsx). API dipertahankan
 * agar seluruh call-site lama tidak berubah.
 */
export function notify(message, type = 'success') {
  if (!message) return
  if (type === 'error') return toast.error(message)
  if (type === 'info') return toast.info(message)
  return toast.success(message)
}

/**
 * Kompat mundur: dulu host toast dirender di Layout. Toaster sonner sekarang
 * dipasang sekali di root (App.jsx), jadi host ini no-op — dibiarkan agar
 * pemakaian <ToastHost /> yang lama tidak error.
 */
export function ToastHost() {
  return null
}
