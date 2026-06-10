import { useCallback, useEffect, useRef, useState } from 'react'
import { getCache, setCache } from './cache'

/**
 * Hook stale-while-revalidate.
 *
 * - Jika `key` sudah ada di cache: data lama langsung tampil (TANPA skeleton),
 *   lalu data baru diambil di latar belakang dan menggantikannya saat siap.
 * - Jika belum ada: tampilkan loading (skeleton) seperti biasa.
 * - Saat `key` berubah (mis. filter tanggal berganti), efek dijalankan ulang.
 *
 * @param {string|null} key      Kunci cache unik; sertakan parameter filter di dalamnya
 *                               (mis. `dashboard:${from}:${to}`). null = tidak di-cache.
 * @param {() => Promise<any>} fetcher  Fungsi pengambil data (mengembalikan payload).
 * @returns {{ data, loading, refreshing, error, refetch, mutate }}
 */
export function useCachedData(key, fetcher) {
  const initial = key ? getCache(key) : undefined
  const [data, setData] = useState(initial)
  const [loading, setLoading] = useState(initial === undefined)
  const [refreshing, setRefreshing] = useState(false)
  const [error, setError] = useState(null)

  const fetcherRef = useRef(fetcher)
  fetcherRef.current = fetcher
  const aliveRef = useRef(true)

  const run = useCallback(() => {
    const cached = key ? getCache(key) : undefined
    if (cached !== undefined) setRefreshing(true)
    else setLoading(true)

    return Promise.resolve(fetcherRef.current())
      .then((res) => {
        if (!aliveRef.current) return res
        if (key) setCache(key, res)
        setData(res)
        setError(null)
        return res
      })
      .catch((e) => {
        if (aliveRef.current) setError(e)
        throw e
      })
      .finally(() => {
        if (!aliveRef.current) return
        setLoading(false)
        setRefreshing(false)
      })
  }, [key])

  useEffect(() => {
    aliveRef.current = true
    const cached = key ? getCache(key) : undefined
    if (cached !== undefined) {
      setData(cached)
      setLoading(false)
    } else {
      setLoading(true)
    }
    run().catch(() => {})
    return () => { aliveRef.current = false }
  }, [run])

  // Perbarui cache & state secara manual (mis. setelah create/update lokal).
  const mutate = useCallback((value) => {
    if (key) setCache(key, value)
    setData(value)
  }, [key])

  return { data, loading, refreshing, error, refetch: run, mutate }
}
