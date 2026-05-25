import { useEffect, useState } from 'react';
import {
  AreaChart, Area, BarChart, Bar, XAxis, YAxis, CartesianGrid,
  Tooltip, ResponsiveContainer, PieChart, Pie, Cell,
} from 'recharts';
import { TrendingUp, Users, Receipt, AlertCircle, BarChart2 } from 'lucide-react';
import { api } from '../../api/client.js';
import LoadingSpinner from '../../components/LoadingSpinner.jsx';

const fmt  = n => '₹' + Number(n || 0).toLocaleString('en-IN');
const fmtK = v => '₹' + (v >= 100000 ? (v / 100000).toFixed(1) + 'L' : v >= 1000 ? (v / 1000).toFixed(0) + 'k' : v);

const BLUE_PALETTE = [
  '#3b82f6', '#6366f1', '#06b6d4', '#0ea5e9',
  '#818cf8', '#38bdf8', '#2dd4bf', '#a78bfa',
];

// ── Custom Tooltips ─────────────────────────────────────────────────────────

function BlueTooltip({ active, payload, label }) {
  if (!active || !payload?.length) return null;
  return (
    <div style={{ background: '#fff', border: '1px solid #dbeafe', borderRadius: 14, padding: '10px 16px', boxShadow: '0 8px 24px rgba(59,130,246,0.18)' }}>
      <p style={{ fontSize: 11, fontWeight: 700, color: '#94a3b8', textTransform: 'uppercase', letterSpacing: '0.05em', marginBottom: 4 }}>{label}</p>
      {payload.map((p, i) => (
        <p key={i} style={{ fontSize: 14, fontWeight: 800, color: p.color, margin: '2px 0' }}>
          {fmt(p.value)}&nbsp;<span style={{ fontSize: 11, fontWeight: 500, opacity: 0.65 }}>{p.name}</span>
        </p>
      ))}
    </div>
  );
}

function PieTooltip({ active, payload }) {
  if (!active || !payload?.length) return null;
  const p = payload[0];
  return (
    <div style={{ background: '#fff', border: '1px solid #dbeafe', borderRadius: 14, padding: '10px 16px', boxShadow: '0 8px 24px rgba(59,130,246,0.18)' }}>
      <p style={{ fontSize: 11, fontWeight: 700, color: '#94a3b8', textTransform: 'uppercase', letterSpacing: '0.05em', marginBottom: 4 }}>{p.name}</p>
      <p style={{ fontSize: 14, fontWeight: 800, color: p.payload.fill, margin: 0 }}>{fmt(p.value)}</p>
    </div>
  );
}

// ── Reusable Chart Card ──────────────────────────────────────────────────────

function ChartCard({ title, subtitle, accent, badge, delay, children }) {
  return (
    <div className={`${delay ? 'chart-enter-delay' : 'chart-enter'} bg-white rounded-2xl border border-blue-50 shadow-soft overflow-hidden`}>
      <div className={`h-1.5 bg-gradient-to-r ${accent}`} />
      <div className="p-6">
        <div className="flex items-start justify-between mb-5">
          <div>
            <h3 className="text-sm font-bold text-slate-800 tracking-tight">{title}</h3>
            {subtitle && <p className="text-xs text-slate-400 mt-0.5">{subtitle}</p>}
          </div>
          {badge}
        </div>
        {children}
      </div>
    </div>
  );
}

function EmptyChart() {
  return (
    <div className="flex flex-col items-center justify-center h-[240px] text-slate-300">
      <BarChart2 size={44} className="mb-3" />
      <p className="text-sm text-slate-400">No data yet</p>
    </div>
  );
}

// ── Main Component ───────────────────────────────────────────────────────────

export default function Reports() {
  const [loading, setLoading]       = useState(true);
  const [byFr, setByFr]             = useState([]);
  const [monthly, setMonthly]       = useState([]);
  const [services, setServices]     = useState([]);
  const [topClients, setTopClients] = useState([]);
  const [year, setYear]             = useState(new Date().getFullYear());

  useEffect(() => {
    setLoading(true);
    Promise.all([
      api.get('/reports/revenue-by-franchise'),
      api.get(`/reports/monthly-revenue?year=${year}`),
      api.get('/reports/service-breakdown'),
      api.get('/reports/top-clients'),
    ]).then(([fr, mo, sv, tc]) => {
      setByFr(fr?.data ?? []);
      setMonthly(mo?.data ?? []);
      setServices(sv?.data ?? []);
      setTopClients(tc?.data ?? []);
    }).catch(() => {}).finally(() => setLoading(false));
  }, [year]);

  if (loading) return <LoadingSpinner text="Loading reports…" />;

  const totalRevenue     = byFr.reduce((s, f) => s + Number(f.paid_revenue || 0), 0);
  const totalOutstanding = byFr.reduce((s, f) => s + Number(f.outstanding   || 0), 0);
  const totalClients     = byFr.reduce((s, f) => s + Number(f.client_count  || 0), 0);
  const totalInvoices    = byFr.reduce((s, f) => s + Number(f.invoice_count || 0), 0);
  const totalServiceRev  = services.reduce((s, sv) => s + Number(sv.revenue || 0), 0);
  const topClientRev     = Math.max(...topClients.map(c => Number(c.total_spent || 0)), 1);

  return (
    <div className="space-y-6">



      {/* ── Charts Grid ──────────────────────────────────────────────────── */}
      <div className="grid grid-cols-1 xl:grid-cols-2 gap-6">

        {/* Monthly Revenue — AreaChart */}
        <ChartCard
          title={`Monthly Revenue ${year}`}
          subtitle="Collected revenue each month"
          accent="from-blue-500 via-indigo-500 to-violet-500"
          badge={
            <span className="inline-flex items-center gap-1.5 text-[11px] font-bold text-blue-600 bg-blue-50 border border-blue-100 px-3 py-1.5 rounded-full">
              <span className="w-1.5 h-1.5 rounded-full bg-blue-500" /> Revenue
            </span>
          }
        >
          {monthly.length > 0 ? (
            <ResponsiveContainer width="100%" height={240}>
              <AreaChart data={monthly} margin={{ top: 4, right: 4, left: 0, bottom: 0 }}>
                <defs>
                  <linearGradient id="rptAreaBlue" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0%"   stopColor="#3b82f6" stopOpacity={0.42} />
                    <stop offset="55%"  stopColor="#6366f1" stopOpacity={0.12} />
                    <stop offset="100%" stopColor="#a78bfa" stopOpacity={0} />
                  </linearGradient>
                  <linearGradient id="rptLineBlue" x1="0" y1="0" x2="1" y2="0">
                    <stop offset="0%"   stopColor="#2563eb" />
                    <stop offset="50%"  stopColor="#6366f1" />
                    <stop offset="100%" stopColor="#818cf8" />
                  </linearGradient>
                </defs>
                <CartesianGrid strokeDasharray="4 4" stroke="#eff6ff" vertical={false} />
                <XAxis dataKey="month_name" tick={{ fontSize: 11, fill: '#94a3b8', fontWeight: 500 }} tickFormatter={v => v.slice(0, 3)} axisLine={false} tickLine={false} />
                <YAxis tick={{ fontSize: 11, fill: '#94a3b8' }} tickFormatter={fmtK} axisLine={false} tickLine={false} width={52} />
                <Tooltip content={<BlueTooltip />} cursor={{ stroke: '#6366f1', strokeWidth: 1.5, strokeDasharray: '5 4' }} />
                <Area
                  type="monotone" dataKey="revenue" name="Revenue"
                  stroke="url(#rptLineBlue)" strokeWidth={3}
                  fill="url(#rptAreaBlue)"
                  dot={{ r: 4, fill: '#3b82f6', stroke: '#fff', strokeWidth: 2.5 }}
                  activeDot={{ r: 7, fill: '#3b82f6', stroke: '#fff', strokeWidth: 2.5 }}
                  animationDuration={1400} animationEasing="ease-out"
                />
              </AreaChart>
            </ResponsiveContainer>
          ) : <EmptyChart />}
        </ChartCard>

        {/* Revenue vs Outstanding — Grouped Bars */}
        <ChartCard
          title="Revenue vs Outstanding"
          subtitle="Per-franchise comparison"
          accent="from-blue-400 via-cyan-400 to-sky-500"
          delay
          badge={
            <div className="flex items-center gap-3 text-[11px] font-bold">
              <span className="flex items-center gap-1.5 text-blue-600">
                <span className="w-2.5 h-2.5 rounded-sm bg-gradient-to-b from-blue-400 to-blue-600 inline-block" /> Paid
              </span>
              <span className="flex items-center gap-1.5 text-rose-500">
                <span className="w-2.5 h-2.5 rounded-sm bg-gradient-to-b from-rose-400 to-rose-600 inline-block" /> Due
              </span>
            </div>
          }
        >
          {byFr.length > 0 ? (
            <ResponsiveContainer width="100%" height={240}>
              <BarChart data={byFr.slice(0, 8)} barSize={13} barGap={3} margin={{ top: 4, right: 4, left: 0, bottom: 0 }}>
                <defs>
                  <linearGradient id="barPaid" x1="0" y1="1" x2="0" y2="0">
                    <stop offset="0%" stopColor="#1d4ed8" />
                    <stop offset="100%" stopColor="#60a5fa" />
                  </linearGradient>
                  <linearGradient id="barDue" x1="0" y1="1" x2="0" y2="0">
                    <stop offset="0%" stopColor="#dc2626" />
                    <stop offset="100%" stopColor="#fb7185" />
                  </linearGradient>
                </defs>
                <CartesianGrid strokeDasharray="4 4" stroke="#eff6ff" vertical={false} />
                <XAxis dataKey="alpha_code" tick={{ fontSize: 11, fill: '#94a3b8', fontWeight: 600 }} axisLine={false} tickLine={false} />
                <YAxis tick={{ fontSize: 11, fill: '#94a3b8' }} tickFormatter={fmtK} axisLine={false} tickLine={false} width={52} />
                <Tooltip content={<BlueTooltip />} cursor={{ fill: 'rgba(59,130,246,0.05)' }} />
                <Bar dataKey="paid_revenue" name="Paid"        fill="url(#barPaid)" radius={[6, 6, 0, 0]} animationDuration={1200} animationEasing="ease-out" />
                <Bar dataKey="outstanding"  name="Outstanding" fill="url(#barDue)"  radius={[6, 6, 0, 0]} animationDuration={1400} animationEasing="ease-out" />
              </BarChart>
            </ResponsiveContainer>
          ) : <EmptyChart />}
        </ChartCard>

        {/* Service Breakdown — Donut */}
        <ChartCard
          title="Revenue by Service Type"
          subtitle="Distribution across all service categories"
          accent="from-indigo-500 via-violet-500 to-purple-500"
          badge={
            <span className="text-[11px] font-bold text-indigo-600 bg-indigo-50 border border-indigo-100 px-3 py-1.5 rounded-full">
              {services.slice(0, 8).length} types
            </span>
          }
        >
          {services.length > 0 ? (
            <>
              <div className="relative">
                <ResponsiveContainer width="100%" height={220}>
                  <PieChart>
                    <Pie
                      data={services.slice(0, 8)}
                      dataKey="revenue" nameKey="service_type"
                      cx="50%" cy="50%"
                      innerRadius={65} outerRadius={100}
                      paddingAngle={3}
                      animationBegin={0} animationDuration={1200}
                    >
                      {services.slice(0, 8).map((_, i) => (
                        <Cell key={i} fill={BLUE_PALETTE[i % BLUE_PALETTE.length]} stroke="none" />
                      ))}
                    </Pie>
                    <Tooltip content={<PieTooltip />} />
                  </PieChart>
                </ResponsiveContainer>
                {/* Center label overlay */}
                <div className="absolute inset-0 flex items-center justify-center pointer-events-none">
                  <div className="text-center">
                    <div className="text-lg font-extrabold text-slate-800 leading-tight">{fmtK(totalServiceRev)}</div>
                    <div className="text-[10px] font-bold text-slate-400 uppercase tracking-widest mt-0.5">Total</div>
                  </div>
                </div>
              </div>
              {/* Legend pills */}
              <div className="mt-3 flex flex-wrap justify-center gap-x-4 gap-y-2">
                {services.slice(0, 8).map((s, i) => (
                  <span key={i} className="flex items-center gap-1.5 text-[11px] font-semibold text-slate-500">
                    <span className="w-2 h-2 rounded-full shrink-0" style={{ background: BLUE_PALETTE[i] }} />
                    {s.service_type?.slice(0, 16) || 'Other'}
                  </span>
                ))}
              </div>
            </>
          ) : <EmptyChart />}
        </ChartCard>

        {/* Top Clients — ranked bar list */}
        <ChartCard
          title="Top 10 Clients by Revenue"
          subtitle="Highest spending clients across all franchises"
          accent="from-cyan-400 via-sky-500 to-blue-500"
          delay
        >
          {topClients.length > 0 ? (
            <div className="space-y-3">
              {topClients.map((c, i) => {
                const pct = Math.round((Number(c.total_spent || 0) / topClientRev) * 100);
                const rankStyle = i === 0
                  ? 'bg-blue-600 text-white'
                  : i === 1 ? 'bg-blue-400 text-white'
                  : i === 2 ? 'bg-sky-400 text-white'
                  : 'bg-slate-100 text-slate-500';
                return (
                  <div key={c.id} className="flex items-center gap-3">
                    <span className={`w-6 h-6 rounded-lg flex items-center justify-center text-[11px] font-extrabold shrink-0 ${rankStyle}`}>
                      {i + 1}
                    </span>
                    <div className="flex-1 min-w-0">
                      <div className="flex justify-between items-baseline mb-1.5">
                        <div className="min-w-0">
                          <span className="text-xs font-semibold text-slate-700 truncate block max-w-[140px]">{c.name}</span>
                          <span className="text-[10px] text-slate-400 font-mono">{c.franchise_name}</span>
                        </div>
                        <span className="text-xs font-bold text-blue-600 shrink-0 ml-3">{fmt(c.total_spent)}</span>
                      </div>
                      <div className="h-1.5 bg-slate-100 rounded-full overflow-hidden">
                        <div
                          className="h-full rounded-full bg-gradient-to-r from-blue-500 to-indigo-400"
                          style={{ width: `${pct}%`, transition: 'width 0.7s ease-out' }}
                        />
                      </div>
                    </div>
                  </div>
                );
              })}
            </div>
          ) : <EmptyChart />}
        </ChartCard>
      </div>

      {/* ── Franchise Performance Table ───────────────────────────────────── */}
      <div className="chart-scale bg-white rounded-2xl border border-blue-50 shadow-soft overflow-hidden">
        <div className="h-1.5 bg-gradient-to-r from-blue-500 via-indigo-500 to-violet-500" />
        <div className="px-6 py-5 border-b border-slate-100 flex items-center justify-between">
          <div>
            <h3 className="font-bold text-slate-800 text-sm tracking-tight">Franchise Performance Summary</h3>
            <p className="text-xs text-slate-400 mt-0.5">Ranked by paid revenue — {year}</p>
          </div>
          <span className="text-[11px] font-bold text-blue-600 bg-blue-50 border border-blue-100 px-3 py-1.5 rounded-full">
            {byFr.length} franchises
          </span>
        </div>
        <div className="overflow-x-auto">
          <table className="w-full text-sm">
            <thead>
              <tr className="border-b border-slate-100 bg-blue-50/40">
                {['Rank', 'Franchise', 'Clients', 'Invoices', 'Revenue', 'Outstanding'].map(h => (
                  <th key={h} className="px-5 py-3 text-left text-[11px] font-bold text-slate-400 uppercase tracking-wider">{h}</th>
                ))}
              </tr>
            </thead>
            <tbody className="divide-y divide-slate-50">
              {byFr.map((f, i) => {
                const rankStyle = i === 0
                  ? 'bg-gradient-to-br from-blue-600 to-indigo-600 text-white shadow-sm'
                  : i === 1 ? 'bg-gradient-to-br from-blue-400 to-sky-500 text-white'
                  : i === 2 ? 'bg-gradient-to-br from-sky-300 to-cyan-400 text-white'
                  : 'bg-slate-100 text-slate-500';
                return (
                  <tr key={f.id} className="hover:bg-blue-50/30 transition-colors">
                    <td className="px-5 py-4">
                      <span className={`inline-flex items-center justify-center w-7 h-7 rounded-lg text-xs font-extrabold ${rankStyle}`}>
                        {i + 1}
                      </span>
                    </td>
                    <td className="px-5 py-4">
                      <div className="font-semibold text-slate-700">{f.co_name}</div>
                      <div className="text-[11px] font-mono font-bold text-slate-400 mt-0.5">{f.alpha_code}</div>
                    </td>
                    <td className="px-5 py-4 font-semibold text-slate-600">{f.client_count}</td>
                    <td className="px-5 py-4 font-semibold text-slate-600">{f.invoice_count}</td>
                    <td className="px-5 py-4 font-bold text-emerald-600">{fmt(f.paid_revenue)}</td>
                    <td className="px-5 py-4">
                      <span className={`font-semibold ${Number(f.outstanding) > 0 ? 'text-rose-500' : 'text-slate-300'}`}>
                        {fmt(f.outstanding)}
                      </span>
                    </td>
                  </tr>
                );
              })}
              {byFr.length === 0 && (
                <tr>
                  <td colSpan={6} className="px-5 py-12 text-center text-slate-400 text-sm">No franchise data yet</td>
                </tr>
              )}
            </tbody>
          </table>
        </div>
      </div>

    </div>
  );
}
