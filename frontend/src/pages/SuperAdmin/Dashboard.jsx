import { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import {
  Building2, Users, TrendingUp, AlertCircle, ArrowRight, BarChart2,
} from 'lucide-react';
import {
  AreaChart, Area, BarChart, Bar, XAxis, YAxis, CartesianGrid,
  Tooltip, ResponsiveContainer, Cell,
} from 'recharts';
import StatCard from '../../components/StatCard.jsx';
import LoadingSpinner from '../../components/LoadingSpinner.jsx';
import { api } from '../../api/client.js';

const fmt = (n) => '₹' + Number(n || 0).toLocaleString('en-IN', { maximumFractionDigits: 0 });

const BAR_GRADIENTS = [
  ['#6366f1', '#a78bfa'],
  ['#f59e0b', '#fb923c'],
  ['#10b981', '#34d399'],
  ['#ef4444', '#fb7185'],
  ['#3b82f6', '#60a5fa'],
  ['#8b5cf6', '#e879f9'],
];

function RevenueTooltip({ active, payload, label }) {
  if (!active || !payload?.length) return null;
  return (
    <div style={{ background: '#fff', border: '1px solid #e2e8f0', borderRadius: 14, padding: '10px 16px', boxShadow: '0 8px 24px rgba(0,0,0,0.10)' }}>
      <p style={{ fontSize: 11, fontWeight: 700, color: '#94a3b8', textTransform: 'uppercase', letterSpacing: '0.05em', marginBottom: 4 }}>{label}</p>
      <p style={{ fontSize: 16, fontWeight: 800, color: '#6366f1', margin: 0 }}>{fmt(payload[0].value)}</p>
    </div>
  );
}

function FranchiseTooltip({ active, payload, label }) {
  if (!active || !payload?.length) return null;
  return (
    <div style={{ background: '#fff', border: '1px solid #e2e8f0', borderRadius: 14, padding: '10px 16px', boxShadow: '0 8px 24px rgba(0,0,0,0.10)' }}>
      <p style={{ fontSize: 11, fontWeight: 700, color: '#94a3b8', textTransform: 'uppercase', letterSpacing: '0.05em', marginBottom: 4 }}>{label}</p>
      <p style={{ fontSize: 16, fontWeight: 800, color: '#f59e0b', margin: 0 }}>{fmt(payload[0].value)}</p>
    </div>
  );
}

const maxRevenue = (data) => Math.max(...data.map(d => Number(d.paid_revenue || 0)), 1);

export default function SuperAdminDashboard() {
  const [summary, setSummary]         = useState(null);
  const [byFranchise, setByFranchise] = useState([]);
  const [monthly, setMonthly]         = useState([]);
  const [loading, setLoading]         = useState(true);

  useEffect(() => {
    Promise.all([
      api.get('/reports/summary'),
      api.get('/reports/revenue-by-franchise'),
      api.get('/reports/monthly-revenue'),
    ]).then(([s, f, m]) => {
      setSummary(s?.data ?? null);
      setByFranchise(f?.data ?? []);
      setMonthly(m?.data ?? []);
    }).catch(() => {}).finally(() => setLoading(false));
  }, []);

  if (loading) return <LoadingSpinner text="Loading dashboard…" />;

  const topRevenue = maxRevenue(byFranchise);

  return (
    <div className="space-y-6">

      {/* KPI Row */}
      <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <StatCard title="Active Franchises"  value={summary?.active_franchises}       icon={Building2}   color="blue" />
        <StatCard title="Total Clients"      value={summary?.total_clients}            icon={Users}       color="purple" />
        <StatCard title="This Month Revenue" value={fmt(summary?.this_month_revenue)}  icon={TrendingUp}  color="green" />
        <StatCard title="Outstanding Amount" value={fmt(summary?.outstanding_amount)}  icon={AlertCircle} color="red" />
      </div>

      {/* ── Charts ── */}
      <div className="grid grid-cols-1 xl:grid-cols-2 gap-6">

        {/* Monthly Revenue — Area Chart */}
        <div className="chart-enter bg-white rounded-2xl border border-slate-100 shadow-soft overflow-hidden">
          {/* accent bar */}
          <div className="h-1.5 bg-gradient-to-r from-indigo-500 via-violet-500 to-pink-500" />
          <div className="p-6">
            <div className="flex items-start justify-between mb-6">
              <div>
                <h3 className="text-sm font-bold text-slate-800 tracking-tight">Monthly Revenue</h3>
                <p className="text-xs text-slate-400 mt-0.5">{new Date().getFullYear()} performance</p>
              </div>
              <span className="inline-flex items-center gap-1.5 text-[11px] font-bold text-indigo-600 bg-indigo-50 border border-indigo-100 px-3 py-1.5 rounded-full">
                <span className="w-1.5 h-1.5 rounded-full bg-indigo-500 inline-block" />
                Revenue
              </span>
            </div>

            {monthly.length > 0 ? (
              <ResponsiveContainer width="100%" height={230}>
                <AreaChart data={monthly} margin={{ top: 4, right: 4, left: 0, bottom: 0 }}>
                  <defs>
                    <linearGradient id="areaRevenue" x1="0" y1="0" x2="0" y2="1">
                      <stop offset="0%"   stopColor="#6366f1" stopOpacity={0.40} />
                      <stop offset="60%"  stopColor="#8b5cf6" stopOpacity={0.12} />
                      <stop offset="100%" stopColor="#a78bfa" stopOpacity={0} />
                    </linearGradient>
                    <linearGradient id="lineRevenue" x1="0" y1="0" x2="1" y2="0">
                      <stop offset="0%"   stopColor="#6366f1" />
                      <stop offset="100%" stopColor="#ec4899" />
                    </linearGradient>
                  </defs>
                  <CartesianGrid strokeDasharray="4 4" stroke="#f1f5f9" vertical={false} />
                  <XAxis
                    dataKey="month_name"
                    tick={{ fontSize: 11, fill: '#94a3b8', fontWeight: 500 }}
                    tickFormatter={v => v.slice(0, 3)}
                    axisLine={false} tickLine={false}
                  />
                  <YAxis
                    tick={{ fontSize: 11, fill: '#94a3b8' }}
                    tickFormatter={v => '₹' + (v >= 1000 ? (v / 1000).toFixed(0) + 'k' : v)}
                    axisLine={false} tickLine={false} width={48}
                  />
                  <Tooltip content={<RevenueTooltip />} cursor={{ stroke: '#6366f1', strokeWidth: 1.5, strokeDasharray: '5 4' }} />
                  <Area
                    type="monotone" dataKey="revenue"
                    stroke="url(#lineRevenue)" strokeWidth={3}
                    fill="url(#areaRevenue)"
                    dot={{ r: 4, fill: '#6366f1', stroke: '#fff', strokeWidth: 2.5 }}
                    activeDot={{ r: 7, fill: '#6366f1', stroke: '#fff', strokeWidth: 2.5 }}
                    animationDuration={1400} animationEasing="ease-out"
                  />
                </AreaChart>
              </ResponsiveContainer>
            ) : (
              <div className="flex flex-col items-center justify-center h-[230px] text-slate-300">
                <TrendingUp size={44} className="mb-3" />
                <p className="text-sm text-slate-400">No data for this year yet</p>
              </div>
            )}
          </div>
        </div>

        {/* Revenue by Franchise — Colorful Bar Chart */}
        <div className="chart-enter-delay bg-white rounded-2xl border border-slate-100 shadow-soft overflow-hidden">
          <div className="h-1.5 bg-gradient-to-r from-amber-400 via-orange-500 to-rose-500" />
          <div className="p-6">
            <div className="flex items-start justify-between mb-6">
              <div>
                <h3 className="text-sm font-bold text-slate-800 tracking-tight">Revenue by Franchise</h3>
                <p className="text-xs text-slate-400 mt-0.5">Top performing franchises</p>
              </div>
              <Link
                to="/super/reports"
                className="inline-flex items-center gap-1 text-[11px] font-bold text-primary hover:underline"
              >
                Full Report <ArrowRight size={11} />
              </Link>
            </div>

            {byFranchise.length > 0 ? (
              <ResponsiveContainer width="100%" height={230}>
                <BarChart
                  data={byFranchise.slice(0, 6)}
                  layout="vertical" barSize={16}
                  margin={{ top: 0, right: 8, left: 0, bottom: 0 }}
                >
                  <defs>
                    {BAR_GRADIENTS.map(([c1, c2], i) => (
                      <linearGradient key={i} id={`barG${i}`} x1="0" y1="0" x2="1" y2="0">
                        <stop offset="0%"   stopColor={c1} />
                        <stop offset="100%" stopColor={c2} />
                      </linearGradient>
                    ))}
                  </defs>
                  <CartesianGrid strokeDasharray="4 4" stroke="#f1f5f9" horizontal={false} />
                  <XAxis
                    type="number"
                    tick={{ fontSize: 11, fill: '#94a3b8' }}
                    tickFormatter={v => '₹' + (v >= 1000 ? (v / 1000).toFixed(0) + 'k' : v)}
                    axisLine={false} tickLine={false}
                  />
                  <YAxis
                    type="category" dataKey="alpha_code"
                    tick={{ fontSize: 11, fill: '#475569', fontWeight: 700 }}
                    width={44} axisLine={false} tickLine={false}
                  />
                  <Tooltip content={<FranchiseTooltip />} cursor={{ fill: 'rgba(99,102,241,0.04)' }} />
                  <Bar dataKey="paid_revenue" radius={[0, 10, 10, 0]} animationDuration={1400} animationEasing="ease-out">
                    {byFranchise.slice(0, 6).map((_, i) => (
                      <Cell key={i} fill={`url(#barG${i})`} />
                    ))}
                  </Bar>
                </BarChart>
              </ResponsiveContainer>
            ) : (
              <div className="flex flex-col items-center justify-center h-[230px] text-slate-300">
                <BarChart2 size={44} className="mb-3" />
                <p className="text-sm text-slate-400">No revenue data yet</p>
              </div>
            )}
          </div>
        </div>
      </div>

      {/* Franchise Performance Table */}
      <div className="chart-scale bg-white rounded-2xl border border-slate-100 shadow-soft overflow-hidden">
        <div className="h-1.5 bg-gradient-to-r from-emerald-400 via-teal-400 to-cyan-400" />
        <div className="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
          <div>
            <h3 className="font-bold text-slate-800 text-sm">All Franchises Performance</h3>
            <p className="text-xs text-slate-400 mt-0.5">Revenue & activity breakdown</p>
          </div>
          <Link to="/super/franchises" className="btn-ghost text-xs py-1.5 px-3">View All</Link>
        </div>
        <div className="overflow-x-auto">
          <table className="w-full text-sm">
            <thead>
              <tr className="border-b border-slate-100 bg-slate-50/60">
                {['Franchise', 'Code', 'Clients', 'Revenue', 'Progress', 'Outstanding', 'Invoices'].map(h => (
                  <th key={h} className="px-4 py-3 text-left text-[11px] font-bold text-slate-400 uppercase tracking-wider">{h}</th>
                ))}
              </tr>
            </thead>
            <tbody className="divide-y divide-slate-50">
              {byFranchise.map((f, i) => {
                const pct = Math.round((Number(f.paid_revenue || 0) / topRevenue) * 100);
                const [c1] = BAR_GRADIENTS[i % BAR_GRADIENTS.length];
                return (
                  <tr key={f.id} className="hover:bg-slate-50/50 transition-colors">
                    <td className="px-4 py-3 font-semibold text-slate-700">{f.co_name}</td>
                    <td className="px-4 py-3 font-mono text-xs font-bold text-slate-400">{f.alpha_code}</td>
                    <td className="px-4 py-3 font-semibold text-slate-600">{f.client_count}</td>
                    <td className="px-4 py-3 font-bold text-emerald-600">{fmt(f.paid_revenue)}</td>
                    <td className="px-4 py-3 w-32">
                      <div className="flex items-center gap-2">
                        <div className="flex-1 h-1.5 bg-slate-100 rounded-full overflow-hidden">
                          <div
                            className="h-full rounded-full transition-all duration-700"
                            style={{ width: `${pct}%`, background: c1 }}
                          />
                        </div>
                        <span className="text-[11px] font-bold text-slate-400 w-8 text-right">{pct}%</span>
                      </div>
                    </td>
                    <td className="px-4 py-3 font-semibold text-red-500">{fmt(f.outstanding)}</td>
                    <td className="px-4 py-3 font-semibold text-slate-600">{f.invoice_count}</td>
                  </tr>
                );
              })}
            </tbody>
          </table>
        </div>
      </div>

    </div>
  );
}
