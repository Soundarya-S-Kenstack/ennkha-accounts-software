import { useEffect, useState } from 'react';
import {
  BarChart, Bar, XAxis, YAxis, CartesianGrid, Tooltip, ResponsiveContainer,
  PieChart, Pie, Cell, Legend, LineChart, Line
} from 'recharts';
import { api } from '../../api/client.js';
import LoadingSpinner from '../../components/LoadingSpinner.jsx';

const COLORS = ['#0052ff','#10b981','#f59e0b','#ef4444','#8b5cf6','#06b6d4','#f97316','#ec4899'];
const fmt = n => '₹' + Number(n||0).toLocaleString('en-IN');

export default function Reports() {
  const [loading, setLoading]   = useState(true);
  const [byFr, setByFr]         = useState([]);
  const [monthly, setMonthly]   = useState([]);
  const [services, setServices] = useState([]);
  const [topClients, setTopClients] = useState([]);
  const [year, setYear]         = useState(new Date().getFullYear());

  const load = () => {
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
  };

  useEffect(() => { load(); }, [year]);

  if (loading) return <LoadingSpinner text="Loading reports…" />;

  return (
    <div className="space-y-6">
      <div className="page-header">
        <div>
          <h2 className="page-title">Reports & Analytics</h2>
          <p className="page-subtitle">Performance overview across all franchises</p>
        </div>
        <select className="input w-32" value={year} onChange={e => setYear(+e.target.value)}>
          {[2024,2025,2026].map(y => <option key={y}>{y}</option>)}
        </select>
      </div>

      <div className="grid grid-cols-1 xl:grid-cols-2 gap-6">
        {/* Monthly Revenue */}
        <div className="card">
          <h3 className="font-semibold text-secondary mb-4">Monthly Revenue {year}</h3>
          <ResponsiveContainer width="100%" height={250}>
            <LineChart data={monthly}>
              <CartesianGrid strokeDasharray="3 3" stroke="#f1f5f9" />
              <XAxis dataKey="month_name" tick={{ fontSize: 11 }} tickFormatter={v=>v.slice(0,3)} />
              <YAxis tick={{ fontSize: 11 }} tickFormatter={v=>'₹'+(v/1000).toFixed(0)+'k'} />
              <Tooltip formatter={v=>[fmt(v),'Revenue']} />
              <Line type="monotone" dataKey="revenue" stroke="#0052ff" strokeWidth={2.5} dot={{ r: 4, fill:'#0052ff' }} />
            </LineChart>
          </ResponsiveContainer>
        </div>

        {/* Franchise Comparison */}
        <div className="card">
          <h3 className="font-semibold text-secondary mb-4">Revenue by Franchise</h3>
          <ResponsiveContainer width="100%" height={250}>
            <BarChart data={byFr} barSize={20}>
              <CartesianGrid strokeDasharray="3 3" stroke="#f1f5f9" />
              <XAxis dataKey="alpha_code" tick={{ fontSize: 11 }} />
              <YAxis tick={{ fontSize: 11 }} tickFormatter={v=>'₹'+(v/1000).toFixed(0)+'k'} />
              <Tooltip formatter={v=>[fmt(v)]} />
              <Bar dataKey="paid_revenue" fill="#0052ff" radius={[6,6,0,0]} name="Revenue" />
              <Bar dataKey="outstanding" fill="#ef4444" radius={[6,6,0,0]} name="Outstanding" />
            </BarChart>
          </ResponsiveContainer>
        </div>

        {/* Service Breakdown */}
        <div className="card">
          <h3 className="font-semibold text-secondary mb-4">Revenue by Service Type</h3>
          {services.length > 0 ? (
            <ResponsiveContainer width="100%" height={250}>
              <PieChart>
                <Pie data={services.slice(0,8)} dataKey="revenue" nameKey="service_type" cx="50%" cy="50%" outerRadius={90} label={({ service_type, percent }) => `${service_type?.slice(0,12)} ${(percent*100).toFixed(0)}%`} labelLine={false}>
                  {services.slice(0,8).map((_, i) => <Cell key={i} fill={COLORS[i%COLORS.length]} />)}
                </Pie>
                <Tooltip formatter={v=>[fmt(v),'Revenue']} />
              </PieChart>
            </ResponsiveContainer>
          ) : <p className="text-sm text-slate-400 text-center py-12">No data yet</p>}
        </div>

        {/* Top Clients */}
        <div className="card p-0 overflow-hidden">
          <div className="px-5 py-4 border-b border-outline">
            <h3 className="font-semibold text-secondary">Top 10 Clients by Revenue</h3>
          </div>
          <div className="overflow-x-auto">
            <table className="w-full text-sm">
              <thead><tr className="border-b border-outline bg-slate-50/60">
                <th className="px-4 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Client</th>
                <th className="px-4 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Franchise</th>
                <th className="px-4 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Invoices</th>
                <th className="px-4 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Total Spent</th>
              </tr></thead>
              <tbody className="divide-y divide-slate-50">
                {topClients.map((c,i) => (
                  <tr key={c.id} className="hover:bg-slate-50/50">
                    <td className="px-4 py-3">
                      <div className="font-medium">{c.name}</div>
                      <div className="text-xs text-slate-400 font-mono">{c.client_ref_no}</div>
                    </td>
                    <td className="px-4 py-3 text-slate-500 text-xs">{c.franchise_name}</td>
                    <td className="px-4 py-3">{c.invoice_count}</td>
                    <td className="px-4 py-3 font-semibold text-emerald-700">{fmt(c.total_spent)}</td>
                  </tr>
                ))}
                {topClients.length===0 && <tr><td colSpan={4} className="px-4 py-8 text-center text-slate-400">No data yet</td></tr>}
              </tbody>
            </table>
          </div>
        </div>
      </div>

      {/* Franchise Performance Table */}
      <div className="card p-0 overflow-hidden">
        <div className="px-5 py-4 border-b border-outline">
          <h3 className="font-semibold text-secondary">Franchise Performance Summary</h3>
        </div>
        <div className="overflow-x-auto">
          <table className="w-full text-sm">
            <thead><tr className="border-b border-outline bg-slate-50/60">
              {['Rank','Franchise','Clients','Invoices','Revenue','Outstanding'].map(h => (
                <th key={h} className="px-4 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">{h}</th>
              ))}
            </tr></thead>
            <tbody className="divide-y divide-slate-50">
              {byFr.map((f,i) => (
                <tr key={f.id} className="hover:bg-slate-50/50">
                  <td className="px-4 py-3 font-bold text-primary">#{i+1}</td>
                  <td className="px-4 py-3">
                    <div className="font-medium">{f.co_name}</div>
                    <div className="text-xs font-mono text-slate-400">{f.alpha_code}</div>
                  </td>
                  <td className="px-4 py-3">{f.client_count}</td>
                  <td className="px-4 py-3">{f.invoice_count}</td>
                  <td className="px-4 py-3 font-semibold text-emerald-700">{fmt(f.paid_revenue)}</td>
                  <td className="px-4 py-3 text-red-600">{fmt(f.outstanding)}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      </div>
    </div>
  );
}
