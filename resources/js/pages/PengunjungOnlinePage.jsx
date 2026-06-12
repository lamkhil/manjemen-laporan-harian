import { useState } from 'react'
import PeriodFilter from '../components/PeriodFilter'
import DailyCountSection from '../components/reports/DailyCountSection'

export default function PengunjungOnlinePage() {
  const today = new Date().toISOString().slice(0, 10)
  const [period, setPeriod] = useState({ rekapFrom: today, rekapTo: today })
  return (
    <div className="space-y-5">
      <PeriodFilter onChange={setPeriod} storageKey="pengunjung-online" />
      <DailyCountSection
        from={period.rekapFrom} to={period.rekapTo}
        title="Pengunjung Online MPP" base="/reports-rekap/pengunjung-online"
        fileBase="pengunjung-online" cacheKey="pengunjung-online"
        caption="Daftar Jumlah Pengunjung Online MPP"
        emptyText="Tidak ada data pengunjung online MPP pada periode ini."
      />
    </div>
  )
}
