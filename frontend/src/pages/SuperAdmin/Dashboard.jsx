import { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import {
  Building2, Users, TrendingUp, Receipt,
  AlertCircle, FileText, ArrowRight
} from 'lucide-react';
import {
  BarChart, Bar, XAxis, YAxis, CartesianGrid, Tooltip, ResponsiveContainer, LineChart, Line
} from 'recharts';
import StatCard from '../../components/StatCard.jsx';
import LoadingSpinner from '../../components/LoadingSpinner.jsx';
import { api } from '../../api/client.js';

const fmt = (n) => '₹' + Number(n || 0).toLocaleString('en-IN', { maximumFractionDigits: 0 });

export default function SuperAdminDashboard() {
  const [summary, setSummary]   = useState(null);
  const [byFranchise, setByFranchise] = useState([]);
  const [monthly, setMonthly]   = useState([]);
  const [loading, setLoading]   = useState(true);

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

  return (
    <div className="space-y-6">
      {/* KPI Row */}
      <div className="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <StatCard title="Active Franchises"   value={summary?.active_franchises}    icon={Building2}  color="blue" />
        <StatCard title="Total Clients"       value={summary?.total_clients}         icon={Users}      color="purple" />
        <StatCard title="This Month Revenue"  value={fmt(summary?.this_month_revenue)} icon={TrendingUp} color="green" />
        <StatCard title="Outstanding Amount"  value={fmt(summary?.outstanding_amount)} icon={AlertCircle} color="red" />
      </div>

      <div className="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <StatCard title="Total Revenue"       value={fmt(summary?.total_revenue)}    icon={TrendingUp}  color="green" />
        <StatCard title="Unpaid Invoices"     value={summary?.unpaid_invoices}        icon={Receipt}     color="amber" />
        <StatCard title="Pending Quotations"  value={summary?.pending_quotations}     icon={FileText}    color="blue" />
      </div>

      <div className="grid grid-cols-1 xl:grid-cols-2 gap-6">
        {/* Monthly Revenue Chart */}
        <div className="card">
          <div className="flex items-center justify-between mb-4">
            <h3 className="font-semibold text-secondary">Monthly Revenue {new Date().getFullYear()}</h3>
          </div>
          {monthly.length > 0 ? (
            <ResponsiveContainer width="100%" height={220}>
              <LineChart data={monthly}>
                <CartesianGrid strokeDasharray="3 3" stroke="#f1f5f9" />
                <XAxis dataKey="month_name" tick={{ fontSize: 11 }} tickFormatter={v => v.slice(0,3)} />
                <YAxis tick={{ fontSize: 11 }} tickFormatter={v => '₹' + (v/1000).toFixed(0) + 'k'} />
                <Tooltip formatter={(v) => [fmt(v), 'Revenue']} />
                <Line type="monotone" dataKey="revenue" stroke="#0052ff" strokeWidth={2} dot={{ r: 4, fill: '#0052ff' }} />
              </LineChart>
            </ResponsiveContainer>
          ) : <p className="text-sm text-slate-400 text-center py-8">No data for this year yet</p>}
        </div>

        {/* Revenue by Franchise */}
        <div className="card">
          <div className="flex items-center justify-between mb-4">
            <h3 className="font-semibold text-secondary">Revenue by Franchise</h3>
            <Link to="/super/reports" className="text-xs text-primary hover:underline flex items-center gap-1">
              Full Report <ArrowRight size={12} />
            </Link>
          </div>
          {byFranchise.length > 0 ? (
            <ResponsiveContainer width="100%" height={220}>
              <BarChart data={byFranchise.slice(0,6)} layout="vertical" barSize={12}>
                <CartesianGrid strokeDasharray="3 3" stroke="#f1f5f9" horizontal={false} />
                <XAxis type="number" tick={{ fontSize: 11 }} tickFormatter={v => '₹' + (v/1000).toFixed(0) + 'k'} />
                <YAxis type="category" dataKey="alpha_code" tick={{ fontSize: 11 }} width={40} />
                <Tooltip formatter={(v) => [fmt(v), 'Revenue']} />
                <Bar dataKey="paid_revenue" fill="#0052ff" radius={[0,6,6,0]} />
              </BarChart>
            </ResponsiveContainer>
          ) : <p className="text-sm text-slate-400 text-center py-8">No revenue data yet</p>}
        </div>
      </div>

      {/* Franchise Table */}
      <div className="card p-0 overflow-hidden">
        <div className="px-5 py-4 border-b border-outline flex items-center justify-between">
          <h3 className="font-semibold text-secondary">All Franchises Performance</h3>
          <Link to="/super/franchises" className="btn-ghost text-xs py-1.5 px-3">View All</Link>
        </div>
        <div className="overflow-x-auto">
          <table className="w-full text-sm">
            <thead>
              <tr className="border-b border-outline bg-slate-50/60">
                {['Franchise','Code','Clients','Revenue','Outstanding','Invoices'].map(h => (
                  <th key={h} className="px-4 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">{h}</th>
                ))}
              </tr>
            </thead>
            <tbody className="divide-y divide-slate-50">
              {byFranchise.map(f => (
                <tr key={f.id} className="hover:bg-slate-50/50 transition-colors">
                  <td className="px-4 py-3 font-medium text-secondary">{f.co_name}</td>
                  <td className="px-4 py-3 font-mono text-xs text-slate-500">{f.alpha_code}</td>
                  <td className="px-4 py-3">{f.client_count}</td>
                  <td className="px-4 py-3 font-semibold text-emerald-700">{fmt(f.paid_revenue)}</td>
                  <td className="px-4 py-3 text-red-600">{fmt(f.outstanding)}</td>
                  <td className="px-4 py-3">{f.invoice_count}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      </div>
    </div>
  );
}
