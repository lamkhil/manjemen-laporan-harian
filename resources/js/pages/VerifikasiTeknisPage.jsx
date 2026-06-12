import { useState } from 'react'
import PeriodFilter from '../components/PeriodFilter'
import VerifikasiTeknisSection from '../components/reports/VerifikasiTeknisSection'

export default function VerifikasiTeknisPage() {
  const today = new Date().toISOString().slice(0, 10)
  const [period, setPeriod] = useState({ rekapFrom: today, rekapTo: today })
  return (
    <div className="space-y-5">
      <PeriodFilter onChange={setPeriod} storageKey="verifikasi-teknis" />
      <VerifikasiTeknisSection from={period.rekapFrom} to={period.rekapTo} />
    </div>
  )
}
