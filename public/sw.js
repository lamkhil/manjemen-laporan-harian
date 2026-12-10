/* Service worker Laporan — hanya untuk notifikasi push (tidak meng-cache
 * halaman; aplikasi selalu dimuat dari server supaya data tidak basi). */

self.addEventListener('install', () => self.skipWaiting())
self.addEventListener('activate', (event) => event.waitUntil(self.clients.claim()))

self.addEventListener('push', (event) => {
  let data = {}
  try { data = event.data ? event.data.json() : {} } catch { data = { title: 'Laporan', body: event.data && event.data.text() } }

  const title = data.title || 'Laporan'
  const options = {
    body: data.body || '',
    icon: '/icons/icon-192.png',
    badge: '/icons/badge-96.png',
    tag: data.tag || undefined,
    renotify: !!data.tag,
    requireInteraction: !!data.urgent,
    timestamp: Date.now(),
    data: { url: data.url || '/notifikasi' },
    lang: 'id',
  }

  event.waitUntil((async () => {
    await self.registration.showNotification(title, options)
    if (typeof data.unread === 'number' && self.navigator && 'setAppBadge' in self.navigator) {
      try { data.unread > 0 ? await self.navigator.setAppBadge(data.unread) : await self.navigator.clearAppBadge() } catch { /* tidak didukung */ }
    }
    // Kabari tab yang sedang terbuka supaya lonceng langsung diperbarui.
    const tabs = await self.clients.matchAll({ type: 'window', includeUncontrolled: true })
    tabs.forEach((c) => c.postMessage({ type: 'laporan:push', payload: data }))
  })())
})

self.addEventListener('notificationclick', (event) => {
  event.notification.close()
  const target = new URL(event.notification.data?.url || '/notifikasi', self.location.origin).href

  event.waitUntil((async () => {
    const tabs = await self.clients.matchAll({ type: 'window', includeUncontrolled: true })
    const same = tabs.find((c) => new URL(c.url).origin === self.location.origin)
    if (same) {
      await same.focus()
      same.postMessage({ type: 'laporan:navigate', url: target })
      return
    }
    await self.clients.openWindow(target)
  })())
})

// Browser mengganti langganan (mis. kunci kedaluwarsa): daftarkan ulang.
self.addEventListener('pushsubscriptionchange', (event) => {
  event.waitUntil((async () => {
    const tabs = await self.clients.matchAll({ type: 'window', includeUncontrolled: true })
    tabs.forEach((c) => c.postMessage({ type: 'laporan:resubscribe' }))
  })())
})
