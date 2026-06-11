import { useEffect, useRef, useState } from 'react'

/**
 * useState yang nilainya bertahan di sessionStorage, sehingga filter/keadaan UI
 * tidak hilang saat komponen unmount lalu remount (mis. buka detail lalu Kembali).
 * Persisten selama tab dibuka; hilang saat tab ditutup.
 */
export function useSessionState(key, initial) {
  const [value, setValue] = useState(() => {
    try {
      const raw = sessionStorage.getItem(key)
      if (raw != null) return JSON.parse(raw)
    } catch { /* abaikan */ }
    return typeof initial === 'function' ? initial() : initial
  })

  // Hindari menulis ulang pada render pertama dengan nilai yang sama.
  const keyRef = useRef(key)
  useEffect(() => {
    try {
      sessionStorage.setItem(keyRef.current, JSON.stringify(value))
    } catch { /* abaikan (mis. storage penuh) */ }
  }, [value])

  return [value, setValue]
}
