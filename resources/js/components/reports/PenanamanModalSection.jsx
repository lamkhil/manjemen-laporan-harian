import { api } from '../../api/client'
import { getStoredUser } from '../../api/auth'
import { downloadFile, openPdfPreview } from '../../api/download'
import { useCachedData } from '../../lib/useCachedData'
import { notify } from '../../lib/toast'
import Skeleton from '../Skeleton'
import ActionGroup from '../ActionGroup'
import { SectionHeader, nf } from './sectionUtils'
import { Table, TableHeader, TableBody, TableRow, TableHead, TableCell } from '@/ui/table'

const BASE = '/reports-rekap/penanaman-modal'

function Photos({ photos }) {
  const list = photos || []
  if (list.length === 0) return <span className="text-slate-300">-</span>
  return (
    <div className="flex flex-wrap gap-1">
      {list.map((p) => (
        p.is_image
          ? <a key={p.id} href={p.url} target="_blank" rel="noopener noreferrer">
              <img src={p.url} alt="" className="w-12 h-12 object-cover rounded border border-slate-200" />
            </a>
          : <a key={p.id} href={p.url} target="_blank" rel="noopener noreferrer" className="text-xs text-brand-600 underline break-all max-w-[120px] truncate">
              🔗 {p.original_name || 'Lampiran'}
            </a>
      ))}
    </div>
  )
}

export default function PenanamanModalSection({ from, to }) {
  const user = getStoredUser()
  const suffix = from === to ? from : `${from}-sd-${to}`
  const { data, loading, refreshing } = useCachedData(
    `penanaman-modal:${from}:${to}:${user?.role || ''}`,
    () => api.get(`${BASE}/data`, { params: { from, to, per_page: 500 } }).then((r) => r.data),
  )
  const items = data?.data || []
  const total = data?.total ?? items.length

  const exportXlsx = () => downloadFile(`${BASE}/export?from=${from}&to=${to}`, `penanaman-modal-${suffix}.xlsx`).catch((e) => notify(e.message || 'Gagal mengunduh.', 'error'))
  const previewPdf = () => openPdfPreview(`${BASE}/preview?from=${from}&to=${to}`).catch((e) => notify(e.message || 'Gagal memuat pratinjau.', 'error'))
  const exportPdf = () => downloadFile(`${BASE}/pdf?from=${from}&to=${to}`, `penanaman-modal-${suffix}.pdf`).catch((e) => notify(e.message || 'Gagal mengunduh.', 'error'))

  const actions = (
    <ActionGroup label="Export" icon="⬇️" items={[
      { label: 'Pratinjau PDF', icon: '👁️', onClick: previewPdf },
      { label: 'Unduh PDF', icon: '📄', onClick: exportPdf },
      { label: 'Excel (.xlsx)', icon: '🧾', onClick: exportXlsx },
    ]} />
  )

  return (
    <section className="space-y-3">
      <SectionHeader title="Penanaman Modal" subtitle="Daftar semua aktivitas sub bidang Penanaman Modal." from={from} to={to} refreshing={refreshing} extra={actions} />
      <div className="card overflow-hidden">
        {loading ? (
          <div className="p-4 space-y-3">
            {Array.from({ length: 5 }).map((_, i) => (
              <div key={i} className="flex items-center gap-3">
                <Skeleton className="h-4 w-20" /><Skeleton className="h-4 w-14" /><Skeleton className="h-4 flex-1 max-w-[360px]" />
              </div>
            ))}
          </div>
        ) : items.length === 0 ? (
          <div className="p-6 text-center text-sm text-slate-500">Tidak ada aktivitas Penanaman Modal pada periode ini.</div>
        ) : (
          <>
            <div className="overflow-x-auto">
              <Table className="min-w-[900px]">
                <TableHeader>
                  <TableRow>
                    <TableHead className="w-24">Tanggal</TableHead>
                    <TableHead className="w-14">Waktu</TableHead>
                    <TableHead>Kategori / Jenis Layanan</TableHead>
                    <TableHead>Pemohon / Lokasi</TableHead>
                    <TableHead>Detail</TableHead>
                    <TableHead className="w-32">Foto</TableHead>
                  </TableRow>
                </TableHeader>
                <TableBody>
                  {items.map((it) => {
                    const isServ = !!it.category?.is_service
                    const d = (it.report?.report_date || '').slice(0, 10)
                    return (
                      <TableRow key={it.id} className="align-top">
                        <TableCell className="p-2 text-slate-600 whitespace-nowrap">{d}</TableCell>
                        <TableCell className="p-2 text-slate-600 whitespace-nowrap">{(it.time || '').slice(0, 5) || '-'}</TableCell>
                        <TableCell className="p-2">
                          <span className="pill" style={{ background: (it.category?.color || '#e2e8f0') + '22', color: it.category?.color || '#475569' }}>{it.category?.name}</span>
                          {it.jenis_layanan?.name && <div className="text-xs text-slate-500 mt-1">{it.jenis_layanan.name}</div>}
                        </TableCell>
                        <TableCell className="p-2 text-xs text-slate-600">
                          {(it.applicant_name || (!isServ && it.location)) ? (
                            <>
                              {it.applicant_name && <div className="font-medium text-slate-700">{it.applicant_name}{it.gender ? ` (${it.gender})` : ''}</div>}
                              {it.location && <div className="text-slate-500">📍 {it.location}</div>}
                            </>
                          ) : <span className="text-slate-300">-</span>}
                          {it.company && <div className="text-slate-500">{it.company}</div>}
                        </TableCell>
                        <TableCell className="p-2 text-xs text-slate-600">
                          {it.purpose && <div><b>Keperluan:</b> {it.purpose}</div>}
                          {it.complaint && <div><b>Aduan:</b> {it.complaint}</div>}
                          {it.solution && <div><b>Solusi:</b> {it.solution}</div>}
                          {it.notes && <div className="whitespace-pre-line text-slate-500">{it.notes}</div>}
                          {!(it.purpose || it.complaint || it.solution || it.notes) && <span className="text-slate-300">-</span>}
                        </TableCell>
                        <TableCell className="p-2"><Photos photos={it.photos} /></TableCell>
                      </TableRow>
                    )
                  })}
                </TableBody>
              </Table>
            </div>
            {total > items.length && (
              <div className="px-3 py-2 border-t border-slate-100 text-xs text-slate-500">Menampilkan {nf(items.length)} dari {nf(total)} aktivitas.</div>
            )}
          </>
        )}
      </div>
    </section>
  )
}
