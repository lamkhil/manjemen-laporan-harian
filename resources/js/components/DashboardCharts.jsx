import {
  ResponsiveContainer, AreaChart, Area, BarChart, Bar, PieChart, Pie, Cell,
  XAxis, YAxis, CartesianGrid, Tooltip, Legend,
} from 'recharts'

const PALETTE = ['#0ea5e9', '#6366f1', '#f97316', '#10b981', '#f59e0b', '#ec4899', '#8b5cf6', '#06b6d4']

function ChartCard({ title, children, empty }) {
  return (
    <div className="card p-4">
      <div className="font-semibold mb-3 text-sm">{title}</div>
      {empty
        ? <div className="text-sm text-slate-500 h-[220px] grid place-items-center">Belum ada data.</div>
        : <div style={{ width: '100%', height: 220 }}>{children}</div>}
    </div>
  )
}

const fmtDate = (s) => {
  const [, m, d] = (s || '').split('-')
  return m && d ? `${d}/${m}` : s
}

export default function DashboardCharts({ data }) {
  const byDate = (data?.by_date || []).map(r => ({ tanggal: fmtDate(r.report_date), total: Number(r.total) }))
  const byCategory = (data?.by_category || []).map(r => ({ name: r.category?.name || '-', total: Number(r.total), color: r.category?.color || '#64748b' }))
  const byBidang = (data?.by_bidang || []).map(r => ({ name: r.name, total: Number(r.total) }))
  const bySub = (data?.by_sub_bidang || []).map(r => ({ name: r.name, total: Number(r.total) }))
  const byJL = (data?.by_jenis_layanan || []).map(r => ({ name: r.name, total: Number(r.total) }))
  const byGender = (data?.by_gender || []).map(r => ({
    name: r.gender === 'L' ? 'Laki-laki' : r.gender === 'P' ? 'Perempuan' : r.gender, total: Number(r.total),
  }))
  const genderColors = { 'Laki-laki': '#0ea5e9', 'Perempuan': '#ec4899' }

  return (
    <div className="grid grid-cols-1 lg:grid-cols-2 gap-4">
      <ChartCard title="Tren Aktivitas per Tanggal" empty={byDate.length === 0}>
        <ResponsiveContainer>
          <AreaChart data={byDate} margin={{ top: 5, right: 10, left: -20, bottom: 0 }}>
            <defs>
              <linearGradient id="gArea" x1="0" y1="0" x2="0" y2="1">
                <stop offset="5%" stopColor="#0ea5e9" stopOpacity={0.5} />
                <stop offset="95%" stopColor="#0ea5e9" stopOpacity={0} />
              </linearGradient>
            </defs>
            <CartesianGrid strokeDasharray="3 3" stroke="#eef2f7" />
            <XAxis dataKey="tanggal" tick={{ fontSize: 11 }} />
            <YAxis allowDecimals={false} tick={{ fontSize: 11 }} />
            <Tooltip />
            <Area type="monotone" dataKey="total" stroke="#0ea5e9" fill="url(#gArea)" strokeWidth={2} />
          </AreaChart>
        </ResponsiveContainer>
      </ChartCard>

      <ChartCard title="Distribusi per Kategori" empty={byCategory.length === 0}>
        <ResponsiveContainer>
          <PieChart>
            <Pie data={byCategory} dataKey="total" nameKey="name" cx="50%" cy="50%" innerRadius={45} outerRadius={80} paddingAngle={2}>
              {byCategory.map((e, i) => <Cell key={i} fill={e.color || PALETTE[i % PALETTE.length]} />)}
            </Pie>
            <Tooltip />
            <Legend wrapperStyle={{ fontSize: 12 }} />
          </PieChart>
        </ResponsiveContainer>
      </ChartCard>

      <ChartCard title="Aktivitas per Unit" empty={byBidang.length === 0}>
        <ResponsiveContainer>
          <BarChart data={byBidang} margin={{ top: 5, right: 10, left: -20, bottom: 0 }}>
            <CartesianGrid strokeDasharray="3 3" stroke="#eef2f7" />
            <XAxis dataKey="name" tick={{ fontSize: 11 }} />
            <YAxis allowDecimals={false} tick={{ fontSize: 11 }} />
            <Tooltip />
            <Bar dataKey="total" radius={[4, 4, 0, 0]}>
              {byBidang.map((e, i) => <Cell key={i} fill={PALETTE[i % PALETTE.length]} />)}
            </Bar>
          </BarChart>
        </ResponsiveContainer>
      </ChartCard>

      <ChartCard title="Top Jenis Layanan" empty={byJL.length === 0}>
        <ResponsiveContainer>
          <BarChart data={byJL} layout="vertical" margin={{ top: 5, right: 10, left: 10, bottom: 0 }}>
            <CartesianGrid strokeDasharray="3 3" stroke="#eef2f7" />
            <XAxis type="number" allowDecimals={false} tick={{ fontSize: 11 }} />
            <YAxis type="category" dataKey="name" width={130} tick={{ fontSize: 10 }} />
            <Tooltip />
            <Bar dataKey="total" fill="#6366f1" radius={[0, 4, 4, 0]} />
          </BarChart>
        </ResponsiveContainer>
      </ChartCard>

      <ChartCard title="Aktivitas per Sub Bidang" empty={bySub.length === 0}>
        <ResponsiveContainer>
          <BarChart data={bySub} margin={{ top: 5, right: 10, left: -20, bottom: 0 }}>
            <CartesianGrid strokeDasharray="3 3" stroke="#eef2f7" />
            <XAxis dataKey="name" tick={{ fontSize: 10 }} />
            <YAxis allowDecimals={false} tick={{ fontSize: 11 }} />
            <Tooltip />
            <Bar dataKey="total" fill="#10b981" radius={[4, 4, 0, 0]} />
          </BarChart>
        </ResponsiveContainer>
      </ChartCard>

      <ChartCard title="Gender Pemohon" empty={byGender.length === 0}>
        <ResponsiveContainer>
          <PieChart>
            <Pie data={byGender} dataKey="total" nameKey="name" cx="50%" cy="50%" outerRadius={80} label>
              {byGender.map((e, i) => <Cell key={i} fill={genderColors[e.name] || PALETTE[i % PALETTE.length]} />)}
            </Pie>
            <Tooltip />
            <Legend wrapperStyle={{ fontSize: 12 }} />
          </PieChart>
        </ResponsiveContainer>
      </ChartCard>
    </div>
  )
}
