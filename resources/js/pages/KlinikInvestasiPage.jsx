import { useState } from 'react'
import PeriodFilter from '../components/PeriodFilter'
import DailyCountSection from '../components/reports/DailyCountSection'

export default function KlinikInvestasiPage() {
  const today = new Date().toISOString().slice(0, 10)
  const [period, setPeriod] = useState({ rekapFrom: today, rekapTo: today })
  return (
    <div className="space-y-5">
      <PeriodFilter onChange={setPeriod} storageKey="klinik-investasi" />
      <DailyCountSection
        from={period.rekapFrom} to={period.rekapTo}
        title="Pengunjung Klinik Investasi" base="/reports-rekap/klinik-investasi"
        fileBase="pengunjung-klinik-investasi" cacheKey="klinik-investasi"
        caption="Daftar Jumlah Pengunjung Klinik Investasi"
        emptyText="Tidak ada data pengunjung Klinik Investasi pada periode ini."
      />
    </div>
  )
}
