import { downloadFile, openPdfPreview } from '../../api/download'
import { notify } from '../../lib/toast'
import ActionGroup from '../ActionGroup'

export const nf = (v) => Number(v || 0).toLocaleString('id-ID')
export const n = (v) => Number(v) || 0

/** Header tiap section: judul + tombol Cetak (Pratinjau/Unduh PDF). */
// SectionHeader — tambah cols di parameter dan sertakan di URL
export function SectionHeader({ title, subtitle, base, from, to, fileBase, refreshing, extra, cols, extraParams }) {
  const suffix = from === to ? from : `${from}-sd-${to}`

  const buildParams = () => {
    const params = new URLSearchParams({ from, to })
    if (cols) {
      Object.entries(cols).forEach(([key, val]) => {
        params.set(`cols[${key}]`, val ? '1' : '0')
      })
    }
    // Param tambahan; nilai array dikirim sebagai key[]=… agar dibaca sebagai array di backend.
    if (extraParams) {
      Object.entries(extraParams).forEach(([key, val]) => {
        if (Array.isArray(val)) val.forEach((v) => params.append(`${key}[]`, v))
        else if (val != null && val !== '') params.set(key, val)
      })
    }
    return params.toString()
  }

  const preview = () => openPdfPreview(`${base}/preview?${buildParams()}`)
    .catch((e) => notify(e.message || 'Gagal memuat pratinjau.', 'error'))
  const download = () => downloadFile(`${base}/pdf?${buildParams()}`, `${fileBase}-${suffix}.pdf`)
    .catch((e) => notify(e.message || 'Gagal mengunduh.', 'error'))

  return (
    <div className="flex flex-col sm:flex-row sm:items-center gap-2 sm:justify-between">
      <div>
        <div className="flex items-center gap-2">
          <h2 className="text-lg font-bold text-slate-800">{title}</h2>
          {refreshing && <span className="text-xs text-slate-400 animate-pulse">memperbarui…</span>}
        </div>
        {subtitle && <p className="text-xs text-slate-500">{subtitle}</p>}
      </div>
      {extra || (
        <ActionGroup label="Cetak" icon="🖨️" items={[
          { label: 'Pratinjau PDF', icon: '👁️', onClick: preview },
          { label: 'Unduh PDF', icon: '⬇️', onClick: download },
        ]} />
      )}
    </div>
  )
}
