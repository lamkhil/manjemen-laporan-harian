import { useState, useEffect } from 'react'
import Select from './Select'
import { isoWeekToRange, monthToRange, currentWeekString, oneYearAgo, isoWeeksInYear } from '../lib/period'

const today = new Date().toISOString().slice(0, 10)
const MONTHS = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember']

/**
 * Filter periode reusable: Harian / Mingguan / Bulanan / Rentang Tanggal.
 * Mingguan & Bulanan pakai dropdown (Tahun + Minggu/Bulan), bukan input manual.
 * Memanggil onChange({ qDate, qFrom, qTo, rekapFrom, rekapTo }) tiap periode berubah.
 *
 * Props:
 *  - onChange(period)
 *  - extra: node tambahan yang diletakkan di grid (mis. Kategori & Cari)
 */
export default function PeriodFilter({ onChange, extra }) {
  const curYear = new Date().getFullYear()
  const years = [curYear, curYear - 1, curYear - 2]
  const [w0y, w0w] = currentWeekString().split('-W')

  const [mode, setMode] = useState('harian')
  const [date, setDate] = useState(today)
  const [weekYear, setWeekYear] = useState(+w0y)
  const [weekNo, setWeekNo] = useState(+w0w)
  const [monthYear, setMonthYear] = useState(curYear)
  const [monthNo, setMonthNo] = useState(new Date().getMonth() + 1)
  const [rangeFrom, setRangeFrom] = useState(today.slice(0, 8) + '01')
  const [rangeTo, setRangeTo] = useState(today)
  const minDate = oneYearAgo()

  const week = `${weekYear}-W${String(weekNo).padStart(2, '0')}`
  const month = `${monthYear}-${String(monthNo).padStart(2, '0')}`

  let qDate = null, qFrom = null, qTo = null
  if (mode === 'harian') { qDate = date }
  else if (mode === 'mingguan') { const r = isoWeekToRange(week); qFrom = r.from; qTo = r.to }
  else if (mode === 'bulanan') { const r = monthToRange(month); qFrom = r.from; qTo = r.to }
  else { qFrom = rangeFrom; qTo = rangeTo }
  const rekapFrom = qFrom || qDate || today
  const rekapTo = qTo || qDate || today

  useEffect(() => {
    onChange?.({ qDate, qFrom, qTo, rekapFrom, rekapTo })
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [mode, date, week, month, rangeFrom, rangeTo])

  const yearOpts = years.map((y) => ({ value: y, label: String(y) }))
  const weekCount = isoWeeksInYear(weekYear)
  const weekOpts = Array.from({ length: weekCount }, (_, i) => ({ value: i + 1, label: `Minggu ${i + 1}` }))
  const wr = isoWeekToRange(week)

  return (
    <div className="card p-3 space-y-3">
      <div className="flex flex-wrap gap-1">
        {[['harian', 'Harian'], ['mingguan', 'Mingguan'], ['bulanan', 'Bulanan'], ['rentang', 'Rentang Tanggal']].map(([m, lbl]) => (
          <button key={m} type="button" onClick={() => setMode(m)}
            className={`btn-sm rounded-lg ${mode === m ? 'btn-primary' : 'btn-ghost'}`}>{lbl}</button>
        ))}
      </div>
      <div className="grid grid-cols-1 md:grid-cols-4 gap-3 items-start">
        {mode === 'harian' && (
          <div>
            <label className="label">Tanggal</label>
            <input type="date" className="input" max={today} value={date} onChange={(e) => setDate(e.target.value)} />
          </div>
        )}
        {mode === 'mingguan' && (
          <>
            <div>
              <label className="label">Tahun</label>
              <Select value={weekYear} options={yearOpts}
                onChange={(v) => { const y = +v; setWeekYear(y); setWeekNo((n) => Math.min(n, isoWeeksInYear(y))) }} />
            </div>
            <div>
              <label className="label">Minggu</label>
              <Select value={weekNo} options={weekOpts} onChange={(v) => setWeekNo(+v)} />
              <p className="text-[11px] text-slate-400 mt-0.5">{wr.from} – {wr.to}</p>
            </div>
          </>
        )}
        {mode === 'bulanan' && (
          <>
            <div>
              <label className="label">Tahun</label>
              <Select value={monthYear} options={yearOpts} onChange={(v) => setMonthYear(+v)} />
            </div>
            <div>
              <label className="label">Bulan</label>
              <Select value={monthNo} options={MONTHS.map((m, i) => ({ value: i + 1, label: m }))} onChange={(v) => setMonthNo(+v)} />
            </div>
          </>
        )}
        {mode === 'rentang' && (
          <>
            <div>
              <label className="label">Dari</label>
              <input type="date" className="input" min={minDate} max={today} value={rangeFrom}
                onChange={(e) => { const v = e.target.value; setRangeFrom(v); if (rangeTo < v) setRangeTo(v) }} />
            </div>
            <div>
              <label className="label">Sampai</label>
              <input type="date" className="input" min={rangeFrom} max={today} value={rangeTo}
                onChange={(e) => { const v = e.target.value; setRangeTo(v); if (v < rangeFrom) setRangeFrom(v) }} />
            </div>
          </>
        )}
        {extra}
      </div>
    </div>
  )
}
