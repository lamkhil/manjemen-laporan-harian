import { useState } from 'react'
import PeriodFilter from '../components/PeriodFilter'
import PengunjungSppSection from '../components/reports/PengunjungSppSection'

export default function PengunjungSppPage() {
  const today = new Date().toISOString().slice(0, 10)
  const [period, setPeriod] = useState({ rekapFrom: today, rekapTo: today })
  return (
    <div className="space-y-5">
      <PeriodFilter onChange={setPeriod} storageKey="pengunjung-spp" />
      <PengunjungSppSection from={period.rekapFrom} to={period.rekapTo} />
    </div>
  )
}
