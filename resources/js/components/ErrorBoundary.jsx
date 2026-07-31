import { Component } from 'react'

// Penjaga terakhir: tanpa ini, error render apa pun (mis. komponen undefined
// karena lupa di-import) meng-unmount seluruh SPA → layar putih total tanpa
// petunjuk. Error boundary WAJIB class component — hook belum bisa menangkap
// error render. Jangan hapus demi "modernisasi".
export default class ErrorBoundary extends Component {
  state = { error: null }

  static getDerivedStateFromError(error) {
    return { error }
  }

  componentDidCatch(error, info) {
    // Biar tetap terlihat di console produksi saat menelusuri layar putih.
    console.error('[ErrorBoundary]', error, info?.componentStack)
  }

  handleReload = () => {
    // reset dulu, lalu reload penuh — chunk lazy yang gagal butuh muat ulang.
    this.setState({ error: null })
    window.location.reload()
  }

  render() {
    if (!this.state.error) return this.props.children
    return (
      <div className="grid place-items-center py-20 px-4">
        <div className="max-w-md text-center">
          <div className="text-4xl mb-3">⚠️</div>
          <h1 className="text-lg font-semibold text-slate-800">Terjadi kesalahan saat menampilkan halaman</h1>
          <p className="mt-2 text-sm text-slate-500">
            Halaman ini gagal dimuat. Coba muat ulang; jika masih bermasalah, hubungi admin.
          </p>
          <pre className="mt-3 max-h-40 overflow-auto rounded bg-slate-50 p-2 text-left text-xs text-slate-400">
            {String(this.state.error?.message || this.state.error)}
          </pre>
          <button
            onClick={this.handleReload}
            className="mt-4 rounded-md bg-brand-600 px-4 py-2 text-sm font-medium text-white hover:bg-brand-700"
          >
            Muat ulang
          </button>
        </div>
      </div>
    )
  }
}
