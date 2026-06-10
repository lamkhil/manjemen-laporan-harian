// Utilitas filter periode (Harian/Mingguan/Bulanan/Rentang). Pakai UTC agar
// tidak bergeser akibat zona waktu. Dipakai di Aktivitas & Beranda.

export const todayStr = () => new Date().toISOString().slice(0, 10)
const fmtUTC = (d) => d.toISOString().slice(0, 10)

// "YYYY-Www" → rentang Senin–Minggu (ISO week).
export function isoWeekToRange(weekStr) {
  const [y, w] = (weekStr || '').split('-W').map(Number)
  if (!y || !w) return { from: '', to: '' }
  const jan4 = new Date(Date.UTC(y, 0, 4))
  const day = jan4.getUTCDay() || 7
  const week1Mon = new Date(jan4); week1Mon.setUTCDate(jan4.getUTCDate() - day + 1)
  const mon = new Date(week1Mon); mon.setUTCDate(week1Mon.getUTCDate() + (w - 1) * 7)
  const sun = new Date(mon); sun.setUTCDate(mon.getUTCDate() + 6)
  return { from: fmtUTC(mon), to: fmtUTC(sun) }
}

// "YYYY-MM" → tanggal awal & akhir bulan.
export function monthToRange(monthStr) {
  const [y, m] = (monthStr || '').split('-').map(Number)
  if (!y || !m) return { from: '', to: '' }
  const last = new Date(Date.UTC(y, m, 0)).getUTCDate()
  return { from: `${monthStr}-01`, to: `${monthStr}-${String(last).padStart(2, '0')}` }
}

export function currentWeekString() {
  const n = new Date()
  const d = new Date(Date.UTC(n.getFullYear(), n.getMonth(), n.getDate()))
  const day = d.getUTCDay() || 7
  d.setUTCDate(d.getUTCDate() + 4 - day) // Kamis minggu ini
  const yearStart = new Date(Date.UTC(d.getUTCFullYear(), 0, 1))
  const weekNo = Math.ceil(((d - yearStart) / 86400000 + 1) / 7)
  return `${d.getUTCFullYear()}-W${String(weekNo).padStart(2, '0')}`
}

export function currentMonthString() {
  const d = new Date()
  return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}`
}

export function oneYearAgo() {
  const d = new Date(); d.setUTCFullYear(d.getUTCFullYear() - 1)
  return d.toISOString().slice(0, 10)
}

// Jumlah minggu ISO dalam setahun (52 atau 53). 28 Des selalu di minggu ISO terakhir.
export function isoWeeksInYear(year) {
  const d = new Date(Date.UTC(year, 11, 28))
  const day = d.getUTCDay() || 7
  d.setUTCDate(d.getUTCDate() + 4 - day)
  const yearStart = new Date(Date.UTC(d.getUTCFullYear(), 0, 1))
  return Math.ceil(((d - yearStart) / 86400000 + 1) / 7)
}

// Hitung rentang efektif (qDate untuk harian; qFrom/qTo untuk lainnya).
export function effectivePeriod(mode, v) {
  if (mode === 'harian') return { qDate: v.date, qFrom: null, qTo: null }
  if (mode === 'mingguan') { const r = isoWeekToRange(v.week); return { qDate: null, qFrom: r.from, qTo: r.to } }
  if (mode === 'bulanan') { const r = monthToRange(v.month); return { qDate: null, qFrom: r.from, qTo: r.to } }
  return { qDate: null, qFrom: v.rangeFrom, qTo: v.rangeTo }
}
