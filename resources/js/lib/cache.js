// Cache data antar-halaman (in-memory, hidup selama tab terbuka).
// Dipakai untuk pola stale-while-revalidate: saat kembali ke halaman,
// data lama tampil seketika sementara data baru diambil di latar belakang.

const store = new Map()

export function getCache(key) {
  return store.has(key) ? store.get(key) : undefined
}

export function setCache(key, value) {
  store.set(key, value)
}

export function hasCache(key) {
  return store.has(key)
}

/**
 * Hapus cache. Tanpa argumen: hapus semua.
 * Dengan prefix: hapus semua key yang diawali prefix (mis. 'aktivitas').
 */
export function clearCache(prefix) {
  if (!prefix) {
    store.clear()
    return
  }
  for (const key of Array.from(store.keys())) {
    if (key.startsWith(prefix)) store.delete(key)
  }
}
