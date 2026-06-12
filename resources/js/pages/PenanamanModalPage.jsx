import { useState } from 'react'
import PeriodFilter from '../components/PeriodFilter'
import PenanamanModalSection from '../components/reports/PenanamanModalSection'

export default function PenanamanModalPage() {
  const today = new Date().toISOString().slice(0, 10)
  const [period, setPeriod] = useState({ rekapFrom: today, rekapTo: today })
  return (
    <div className="space-y-5">
      <PeriodFilter onChange={setPeriod} storageKey="penanaman-modal" />
      <PenanamanModalSection from={period.rekapFrom} to={period.rekapTo} />
    </div>
  )
}
