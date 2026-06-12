import { useState } from 'react'
import PeriodFilter from '../components/PeriodFilter'
import KehadiranSection from '../components/reports/KehadiranSection'

export default function KehadiranPemohonPage() {
  const today = new Date().toISOString().slice(0, 10)
  const [period, setPeriod] = useState({ rekapFrom: today, rekapTo: today })
  return (
    <div className="space-y-5">
      <PeriodFilter onChange={setPeriod} storageKey="kehadiran-pemohon" />
      <KehadiranSection from={period.rekapFrom} to={period.rekapTo} />
    </div>
  )
}
