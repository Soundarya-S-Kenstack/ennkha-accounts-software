import { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import {
  Users, TrendingUp, FileText, Receipt, AlertCircle, Plus, ArrowRight,
} from 'lucide-react';
import {
  AreaChart, Area, BarChart, Bar, XAxis, YAxis, CartesianGrid,
  Tooltip, ResponsiveContainer, Cell,
} from 'recharts';
import StatCard from '../../components/StatCard.jsx';
import Badge from '../../components/Badge.jsx';
import LoadingSpinner from '../../components/LoadingSpinner.jsx';
import { api } from '../../api/client.js';

const fmt = n => '₹' + Number(n || 0).toLocaleString('en-IN');

const STATUS_COLORS = {
  paid:     ['#10b981', '#34d399'],
  unpaid:   ['#f59e0b', '#fbbf24'],
  overdue:  ['#ef4444', '#fb7185'],
  draft:    ['#94a3b8', '#cbd5e1'],
  partial:  ['#3b82f6', '#60a5fa'],
};

function RevTooltip({ active, payload, label }) {
  if (!active || !payload?.length) return null;
  return (
    <div style={{ background: '#fff', border: '1px solid #e2e8f0', borderRadius: 14, padding: '10px 16px', boxShadow: '0 8px 24px rgba(0,0,0,0.10)' }}>
      <p style={{ fontSize: 11, fontWeight: 700, color: '#94a3b8', textTransform: 'uppercase', letterSpacing: '0.05em', marginBottom: 4 }}>{label}</p>
      <p style={{ fontSize: 16, fontWeight: 800, color: '#10b981', margin: 0 }}>{fmt(payload[0].value)}</p>
    </div>
  );
}

export default function FranchiseDashboard() {
  const [stats, setStats]     = useState(null);
  const [monthly, setMonthly] = useState([]);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    Promise.all([
      api.get('/reports/franchise-dashboard'),
      api.get('/reports/monthly-revenue'),
    ]).then(([s, m]) => {
      setStats(s?.data ?? null);
      setMonthly(m?.data ?? []);
    }).catch(() => {}).finally(() => setLoading(false));
  }, []);

  if (loading) return <LoadingSpinner text="Loading dashboard…" />;

  const recentMonths = monthly.slice(-6);

  return (
    <div className="space-y-6">

      {/* KPI Row */}
      <div className="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <StatCard title="Total Clients"       value={stats?.total_clients}           icon={Users}      color="blue" />
        <StatCard title="This Month Revenue"  value={fmt(stats?.this_month_revenue)} icon={TrendingUp} color="green" />
        <StatCard title="Pending Quotations"  value={stats?.pending_quotations}       icon={FileText}   color="amber" />
        <StatCard title="Unpaid Invoices"     value={stats?.unpaid_invoices}          icon={Receipt}    color="red"
          subtitle={fmt(stats?.outstanding_amount) + ' outstanding'} />
      </div>

      {/* ── Chart Section ── */}
      {recentMonths.length > 0 && (
        <div className="chart-enter grid grid-cols-1 lg:grid-cols-3 gap-6">

          {/* Monthly Revenue Area Chart — takes 2/3 */}
          <div className="lg:col-span-2 bg-white rounded-2xl border border-slate-100 shadow-soft overflow-hidden">
            <div className="h-1.5 bg-gradient-to-r from-emerald-400 via-teal-400 to-cyan-500" />
            <div className="p-6">
              <div className="flex items-start justify-between mb-5">
                <div>
                  <h3 className="text-sm font-bold text-slate-800 tracking-tight">Monthly Revenue</h3>
                  <p className="text-xs text-slate-400 mt-0.5">{new Date().getFullYear()} performance</p>
                </div>
                <span className="inline-flex items-center gap-1.5 text-[11px] font-bold text-emerald-600 bg-emerald-50 border border-emerald-100 px-3 py-1.5 rounded-full">
                  <span className="w-1.5 h-1.5 rounded-full bg-emerald-500 inline-block" />
                  Revenue
                </span>
              </div>
              <ResponsiveContainer width="100%" height={210}>
                <AreaChart data={recentMonths} margin={{ top: 4, right: 4, left: 0, bottom: 0 }}>
                  <defs>
                    <linearGradient id="fAreaRev" x1="0" y1="0" x2="0" y2="1">
                      <stop offset="0%"   stopColor="#10b981" stopOpacity={0.35} />
                      <stop offset="60%"  stopColor="#34d399" stopOpacity={0.10} />
                      <stop offset="100%" stopColor="#6ee7b7" stopOpacity={0} />
                    </linearGradient>
                    <linearGradient id="fLineRev" x1="0" y1="0" x2="1" y2="0">
                      <stop offset="0%"   stopColor="#10b981" />
                      <stop offset="100%" stopColor="#06b6d4" />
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
                  <Tooltip content={<RevTooltip />} cursor={{ stroke: '#10b981', strokeWidth: 1.5, strokeDasharray: '5 4' }} />
                  <Area
                    type="monotone" dataKey="revenue"
                    stroke="url(#fLineRev)" strokeWidth={3}
                    fill="url(#fAreaRev)"
                    dot={{ r: 4, fill: '#10b981', stroke: '#fff', strokeWidth: 2.5 }}
                    activeDot={{ r: 7, fill: '#10b981', stroke: '#fff', strokeWidth: 2.5 }}
                    animationDuration={1400} animationEasing="ease-out"
                  />
                </AreaChart>
              </ResponsiveContainer>
            </div>
          </div>

          {/* Quick Stats Panel — takes 1/3 */}
          <div className="bg-white rounded-2xl border border-slate-100 shadow-soft overflow-hidden">
            <div className="h-1.5 bg-gradient-to-r from-violet-400 via-purple-500 to-pink-500" />
            <div className="p-6 flex flex-col gap-4 h-full">
              <div>
                <h3 className="text-sm font-bold text-slate-800 tracking-tight">Quick Actions</h3>
                <p className="text-xs text-slate-400 mt-0.5">Create new records</p>
              </div>
              <div className="flex flex-col gap-2.5 flex-1">
                <Link
                  to="/clients/new"
                  className="flex items-center gap-3 px-4 py-3 rounded-xl bg-gradient-to-r from-blue-50 to-indigo-50 border border-blue-100 hover:from-blue-100 hover:to-indigo-100 transition-all group"
                >
                  <span className="w-8 h-8 rounded-lg bg-gradient-to-br from-blue-500 to-indigo-500 flex items-center justify-center text-white shadow-sm">
                    <Users size={14} />
                  </span>
                  <span className="text-sm font-semibold text-slate-700 group-hover:text-slate-900">New Client</span>
                  <ArrowRight size={13} className="ml-auto text-slate-400 group-hover:text-slate-600 transition-transform group-hover:translate-x-0.5" />
                </Link>
                <Link
                  to="/quotations/new"
                  className="flex items-center gap-3 px-4 py-3 rounded-xl bg-gradient-to-r from-amber-50 to-orange-50 border border-amber-100 hover:from-amber-100 hover:to-orange-100 transition-all group"
                >
                  <span className="w-8 h-8 rounded-lg bg-gradient-to-br from-amber-400 to-orange-500 flex items-center justify-center text-white shadow-sm">
                    <FileText size={14} />
                  </span>
                  <span className="text-sm font-semibold text-slate-700 group-hover:text-slate-900">New Quotation</span>
                  <ArrowRight size={13} className="ml-auto text-slate-400 group-hover:text-slate-600 transition-transform group-hover:translate-x-0.5" />
                </Link>
                <Link
                  to="/invoices/new"
                  className="flex items-center gap-3 px-4 py-3 rounded-xl bg-gradient-to-r from-emerald-50 to-teal-50 border border-emerald-100 hover:from-emerald-100 hover:to-teal-100 transition-all group"
                >
                  <span className="w-8 h-8 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-500 flex items-center justify-center text-white shadow-sm">
                    <Receipt size={14} />
                  </span>
                  <span className="text-sm font-semibold text-slate-700 group-hover:text-slate-900">New Invoice</span>
                  <ArrowRight size={13} className="ml-auto text-slate-400 group-hover:text-slate-600 transition-transform group-hover:translate-x-0.5" />
                </Link>
              </div>
            </div>
          </div>
        </div>
      )}

      {/* Fallback Quick Actions (when no chart data) */}
      {recentMonths.length === 0 && (
        <div className="card">
          <h3 className="font-semibold text-secondary mb-4">Quick Actions</h3>
          <div className="flex flex-wrap gap-3">
            <Link to="/clients/new"    className="btn-primary"><Plus size={15} /> New Client</Link>
            <Link to="/quotations/new" className="btn-primary"><Plus size={15} /> New Quotation</Link>
            <Link to="/invoices/new"   className="btn-primary"><Plus size={15} /> New Invoice</Link>
          </div>
        </div>
      )}

      {/* Recent Invoices */}
      <div className="chart-enter-delay bg-white rounded-2xl border border-slate-100 shadow-soft overflow-hidden">
        <div className="h-1.5 bg-gradient-to-r from-blue-400 via-indigo-500 to-violet-500" />
        <div className="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
          <div>
            <h3 className="font-bold text-slate-800 text-sm">Recent Invoices</h3>
            <p className="text-xs text-slate-400 mt-0.5">Latest billing activity</p>
          </div>
          <Link to="/invoices" className="btn-ghost text-xs py-1.5 px-3">View All <ArrowRight size={12} /></Link>
        </div>
        {stats?.recent_invoices?.length > 0 ? (
          <table className="w-full text-sm">
            <thead>
              <tr className="border-b border-slate-100 bg-slate-50/60">
                {['Invoice No', 'Client', 'Amount', 'Status', 'Date'].map(h => (
                  <th key={h} className="px-4 py-3 text-left text-[11px] font-bold text-slate-400 uppercase tracking-wider">{h}</th>
                ))}
              </tr>
            </thead>
            <tbody className="divide-y divide-slate-50">
              {stats.recent_invoices.map(inv => (
                <tr key={inv.id} className="hover:bg-slate-50/50 transition-colors">
                  <td className="px-4 py-3 font-mono text-xs font-bold text-primary">{inv.invoice_no}</td>
                  <td className="px-4 py-3 font-medium text-slate-700">{inv.client_name}</td>
                  <td className="px-4 py-3 font-bold text-slate-800">{fmt(inv.total_amount)}</td>
                  <td className="px-4 py-3"><Badge value={inv.payment_status} /></td>
                  <td className="px-4 py-3 text-slate-400 text-xs">{new Date(inv.created_at).toLocaleDateString('en-IN')}</td>
                </tr>
              ))}
            </tbody>
          </table>
        ) : (
          <div className="px-5 py-10 text-center">
            <div className="w-12 h-12 rounded-2xl bg-slate-100 flex items-center justify-center mx-auto mb-3">
              <Receipt size={22} className="text-slate-300" />
            </div>
            <p className="text-sm text-slate-400">No invoices yet. <Link to="/invoices/new" className="text-primary hover:underline font-medium">Create one</Link></p>
          </div>
        )}
      </div>

    </div>
  );
}
