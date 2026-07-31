import { useState } from 'react'
import { getStoredUser, isAdmin as isAdminFn } from '../api/auth'
import { useCachedData } from '../lib/useCachedData'
import { notify } from '../lib/toast'
import { confirmDialog } from '../lib/confirm'
import { downloadFile } from '../api/download'
import { TableSkeleton, StatCardSkeleton } from '../components/Skeleton'
import Modal from '../components/Modal'
import PeriodFilter from '../components/PeriodFilter'
import GratifikasiForm from '../components/GratifikasiForm'
import { Button } from '@/ui/button'
import { Input } from '@/ui/input'
import { fetchSurveys, deleteSurvey, fetchSurveyRekap, LAINNYA } from '../api/gratifikasi'

const nf = (v) => Number(v || 0).toLocaleString('id-ID')

function fmtDate(d) {
  if (!d) return '-'
  try { return new Date(d).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }) }
  catch { return d }
}
function bentukLabel(s) {
  if (!s.ada_gratifikasi) return '—'
  return s.bentuk === LAINNYA ? (s.bentuk_lain || LAINNYA) : (s.bentuk || '-')
}

function StatCard({ label, value, tone = 'blue' }) {
  const tones = {
    blue: 'bg-blue-100 text-blue-700', amber: 'bg-amber-100 text-amber-700',
    green: 'bg-emerald-100 text-emerald-700', violet: 'bg-violet-100 text-violet-700',
  }
  return (
    <div className="card p-4">
      <div className="text-xs text-slate-500">{label}</div>
      <div className={`text-2xl font-bold mt-1 inline-block px-0`}>{value}</div>
      <div className={`mt-2 h-1 w-10 rounded-full ${tones[tone]}`} />
    </div>
  )
}

function CountTable({ title, label, rows }) {
  const list = rows || []
  const total = list.reduce((a, r) => a + (Number(r.total) || 0), 0)
  return (
    <div className="card overflow-hidden">
      <div className="px-3 py-2 bg-slate-50 border-b border-slate-200 font-semibold text-sm">{title}</div>
      {list.length === 0 ? (
        <div className="p-4 text-center text-sm text-slate-400">Tidak ada data.</div>
      ) : (
        <div className="overflow-x-auto">
          <table className="w-full text-sm">
            <thead className="bg-slate-50 text-slate-600 text-xs">
              <tr><th className="p-2 text-left">{label}</th><th className="p-2 text-right w-24">Jumlah</th></tr>
            </thead>
            <tbody>
              {list.map((r, i) => (
                <tr key={i} className="border-t border-slate-100">
                  <td className="p-2 text-slate-700">{r.name || '—'}</td>
                  <td className="p-2 text-right font-medium tabular-nums">{nf(r.total)}</td>
                </tr>
              ))}
            </tbody>
            <tfoot>
              <tr className="border-t-2 border-slate-200 bg-slate-50 font-semibold">
                <td className="p-2">Total</td><td className="p-2 text-right tabular-nums">{nf(total)}</td>
              </tr>
            </tfoot>
          </table>
        </div>
      )}
    </div>
  )
}

/* ---------------- Tab: Rekap ---------------- */
function RekapTab({ user }) {
  const today = new Date().toISOString().slice(0, 10)
  const [period, setPeriod] = useState({ rekapFrom: today, rekapTo: today })
  const from = period.rekapFrom
  const to = period.rekapTo

  const { data, loading } = useCachedData(
    `gratifikasi:rekap:${from}:${to}:${user?.role || ''}`,
    () => fetchSurveyRekap({ from, to }),
  )
  const c = data?.compliance

  async function downloadPdf() {
    const suffix = from === to ? from : `${from}-sd-${to}`
    try { await downloadFile(`/gratifikasi-surveys/rekap/pdf?from=${from}&to=${to}`, `rekap-gratifikasi-${suffix}.pdf`) }
    catch (e) { notify(e.message || 'Gagal mengunduh PDF.', 'error') }
  }

  return (
    <div className="space-y-5">
      <div className="flex justify-end">
        <Button variant="outline" onClick={downloadPdf}>⬇️ Unduh PDF</Button>
      </div>
      <PeriodFilter onChange={setPeriod} storageKey="gratifikasi-rekap" />

      <div className="grid grid-cols-2 lg:grid-cols-4 gap-3">
        {loading ? Array.from({ length: 4 }).map((_, i) => <StatCardSkeleton key={i} />) : (
          <>
            <StatCard label="Total Survei" value={nf(data?.total_surveys)} tone="blue" />
            <StatCard label="Ada Gratifikasi" value={nf(data?.total_ada)} tone="amber" />
            <StatCard label="Tidak Ada" value={nf(data?.total_tidak)} tone="green" />
            <StatCard label="% Ada Gratifikasi" value={`${data?.pct_ada || 0}%`} tone="violet" />
          </>
        )}
      </div>

      {/* Kepatuhan pengisian pekan ini */}
      {c && (
        <div className="card p-4">
          <div className="flex items-center justify-between flex-wrap gap-2">
            <div>
              <div className="font-semibold text-slate-800">Kepatuhan Pengisian Pekan Ini</div>
              <div className="text-xs text-slate-500">{fmtDate(c.week_start)} – {fmtDate(c.week_end)}</div>
            </div>
            <div className="text-right">
              <div className="text-2xl font-bold text-slate-800">{c.pct_patuh}%</div>
              <div className="text-xs text-slate-500">{nf(c.sudah_isi)} dari {nf(c.eligible)} pegawai</div>
            </div>
          </div>
          <div className="mt-3 h-2 w-full rounded-full bg-slate-100 overflow-hidden">
            <div className="h-full bg-emerald-500" style={{ width: `${c.pct_patuh}%` }} />
          </div>
          <div className="mt-1 text-xs text-slate-500">Belum mengisi: <b className="text-amber-700">{nf(c.belum_isi)}</b></div>
        </div>
      )}

      <div className="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <CountTable title="Per Jenis Pemberian" label="Jenis" rows={data?.by_bentuk} />
        <CountTable title="Per Pemberi" label="Pemberi" rows={data?.by_pemberi} />
        <CountTable title="Per Tujuan Pemberian" label="Tujuan" rows={data?.by_tujuan} />
        <CountTable title="Per Perkiraan Nilai" label="Nilai" rows={data?.by_nilai} />
        <CountTable title="Status Pelaporan" label="Status" rows={data?.by_pelaporan} />
        <CountTable title="Per Unit (Bidang)" label="Bidang" rows={data?.by_bidang} />
      </div>
      {data?.by_sub_bidang?.length > 0 && (
        <CountTable title="Per Sub Bidang" label="Sub Bidang" rows={data.by_sub_bidang} />
      )}
    </div>
  )
}

/* ---------------- Tab: Riwayat ---------------- */
function RiwayatTab({ me, isAdmin }) {
  const isKoordinator = me?.role === 'koordinator_bidang' || me?.role === 'koordinator_subbidang'
  const showPegawai = isAdmin || isKoordinator
  const [search, setSearch] = useState('')
  const [filter, setFilter] = useState('')
  const [editing, setEditing] = useState(null)

  const { data, loading, refreshing, refetch } = useCachedData(
    `gratifikasi:list:${search}:${filter}`,
    () => fetchSurveys({ search, per_page: 100, ...(filter !== '' ? { ada_gratifikasi: filter } : {}) }).then((r) => r?.data || []),
  )
  const items = data || []

  function onSaved() { setEditing(null); refetch() }
  async function remove(s) {
    if (!(await confirmDialog({ title: 'Hapus survei', message: 'Hapus data survei ini?' }))) return
    try { await deleteSurvey(s.id); refetch(); notify('Survei dihapus.') }
    catch (err) { notify(err?.response?.data?.message || 'Gagal hapus.', 'error') }
  }
  const canManage = (s) => isAdmin || s.user_id === me?.id
  const cols = showPegawai ? 7 : 6

  return (
    <div className="space-y-4">
      <div className="flex items-center justify-between gap-2 flex-wrap">
        {refreshing && <span className="text-xs text-slate-400 animate-pulse">memperbarui…</span>}
        {/* Admin dikecualikan dari proses pengisian survei. */}
        {!isAdmin && <Button className="ml-auto" onClick={() => setEditing('new')}>+ Isi Survei</Button>}
      </div>

      <div className="card p-3 flex flex-col sm:flex-row gap-2 sm:items-end">
        <div className="flex-1">
          <label className="label">Cari</label>
          <Input value={search} onChange={(e) => setSearch(e.target.value)} placeholder="Pemberi, jenis, uraian, atau nama…" />
        </div>
        <div className="sm:w-56">
          <label className="label">Status</label>
          <select className="input" value={filter} onChange={(e) => setFilter(e.target.value)}>
            <option value="">Semua</option>
            <option value="1">Ada gratifikasi</option>
            <option value="0">Tidak ada</option>
          </select>
        </div>
      </div>

      <Modal open={!!editing} onClose={() => setEditing(null)} size="lg"
        title={editing === 'new' ? 'Isi Survei Gratifikasi' : 'Edit Survei Gratifikasi'}
        description="Survei Pengendalian Gratifikasi DPMPTSP Surabaya.">
        {editing && <GratifikasiForm initial={editing === 'new' ? null : editing} onSuccess={onSaved} onCancel={() => setEditing(null)} />}
      </Modal>

      <div className="card overflow-x-auto">
        <table className="w-full text-sm min-w-[820px]">
          <thead className="bg-slate-50 text-slate-500 text-xs uppercase tracking-wide">
            <tr>
              <th className="text-left font-medium px-4 py-3">Tanggal</th>
              {showPegawai && <th className="text-left font-medium px-4 py-3">Pegawai</th>}
              <th className="text-left font-medium px-4 py-3">Status</th>
              <th className="text-left font-medium px-4 py-3">Jenis</th>
              <th className="text-left font-medium px-4 py-3">Nilai</th>
              <th className="text-left font-medium px-4 py-3">Pelaporan</th>
              <th className="px-4 py-3 w-24"></th>
            </tr>
          </thead>
          <tbody className="divide-y divide-slate-100">
            {loading && <TableSkeleton rows={5} cols={cols} />}
            {!loading && items.length === 0 && <tr><td colSpan={cols} className="px-4 py-8 text-center text-slate-500">Belum ada survei.</td></tr>}
            {items.map((s) => (
              <tr key={s.id} className="align-middle hover:bg-slate-50/70">
                <td className="px-4 py-3 align-middle whitespace-nowrap text-slate-700">{fmtDate(s.survey_date)}</td>
                {showPegawai && (
                  <td className="px-4 py-3 align-middle">
                    <div className="font-medium text-slate-800">{s.user?.name || '-'}</div>
                    <div className="text-xs text-slate-400">{s.sub_bidang?.name || s.bidang?.name || '-'}</div>
                  </td>
                )}
                <td className="px-4 py-3 align-middle">
                  {s.ada_gratifikasi
                    ? <span className="pill bg-amber-100 text-amber-700 whitespace-nowrap">Ada gratifikasi</span>
                    : <span className="pill bg-emerald-100 text-emerald-700 whitespace-nowrap">Tidak ada</span>}
                </td>
                <td className="px-4 py-3 align-middle text-slate-600">{bentukLabel(s)}</td>
                <td className="px-4 py-3 align-middle text-slate-600">{s.ada_gratifikasi ? (s.nilai_perkiraan || '-') : <span className="text-slate-300">—</span>}</td>
                <td className="px-4 py-3 align-middle">
                  {!s.ada_gratifikasi ? <span className="text-slate-300">—</span>
                    : s.sudah_dilaporkan
                      ? <span className="pill bg-emerald-100 text-emerald-700 whitespace-nowrap">Dilaporkan</span>
                      : <span className="pill bg-red-100 text-red-700 whitespace-nowrap">Belum</span>}
                </td>
                <td className="px-4 py-3 align-middle text-right whitespace-nowrap">
                  {canManage(s) && (
                    <>
                      <button className="font-medium text-brand-600 hover:text-brand-700" onClick={() => setEditing(s)}>Edit</button>
                      <button className="ml-3 font-medium text-red-600 hover:text-red-700" onClick={() => remove(s)}>Hapus</button>
                    </>
                  )}
                </td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </div>
  )
}

export default function GratifikasiPage() {
  const me = getStoredUser()
  const isAdmin = isAdminFn(me)
  const [tab, setTab] = useState('riwayat')

  const scopeNote = isAdmin
    ? 'Anda melihat survei seluruh pegawai.'
    : me?.role === 'koordinator_bidang' ? 'Anda melihat survei seluruh bidang Anda.'
      : me?.role === 'koordinator_subbidang' ? 'Anda melihat survei sub bidang Anda.'
        : 'Anda melihat riwayat survei Anda sendiri.'

  const tabCls = (t) => `px-4 py-2 text-sm font-medium rounded-lg transition-colors ${tab === t ? 'bg-brand-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100'}`

  return (
    <div className="space-y-4">
      <div>
        <h1 className="page-title">Pengendalian Gratifikasi</h1>
        <p className="page-sub mt-0.5">{scopeNote}</p>
      </div>

      <div className="flex gap-1 p-1 bg-slate-100 rounded-xl w-fit">
        <button className={tabCls('riwayat')} onClick={() => setTab('riwayat')}>Riwayat</button>
        <button className={tabCls('rekap')} onClick={() => setTab('rekap')}>Rekap</button>
      </div>

      {tab === 'riwayat' ? <RiwayatTab me={me} isAdmin={isAdmin} /> : <RekapTab user={me} />}
    </div>
  )
}
