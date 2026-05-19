import { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { Users, TrendingUp, FileText, Receipt, AlertCircle, Plus, ArrowRight } from 'lucide-react';
import StatCard from '../../components/StatCard.jsx';
import Badge from '../../components/Badge.jsx';
import LoadingSpinner from '../../components/LoadingSpinner.jsx';
import { api } from '../../api/client.js';

const fmt = n => '₹' + Number(n||0).toLocaleString('en-IN');

export default function FranchiseDashboard() {
  const [stats, setStats]   = useState(null);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    api.get('/reports/franchise-dashboard')
      .then(r => setStats(r?.data ?? null))
      .catch(() => {})
      .finally(() => setLoading(false));
  }, []);

  if (loading) return <LoadingSpinner text="Loading dashboard…" />;

  return (
    <div className="space-y-6">
      {/* KPI Row */}
      <div className="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <StatCard title="Total Clients"        value={stats?.total_clients}                icon={Users}      color="blue" />
        <StatCard title="This Month Revenue"   value={fmt(stats?.this_month_revenue)}      icon={TrendingUp} color="green" />
        <StatCard title="Pending Quotations"   value={stats?.pending_quotations}            icon={FileText}   color="amber" />
        <StatCard title="Unpaid Invoices"      value={stats?.unpaid_invoices}               icon={Receipt}    color="red"
          subtitle={fmt(stats?.outstanding_amount) + ' outstanding'} />
      </div>

      {/* Quick Actions */}
      <div className="card">
        <h3 className="font-semibold text-secondary mb-4">Quick Actions</h3>
        <div className="flex flex-wrap gap-3">
          <Link to="/clients/new" className="btn-primary"><Plus size={15}/> New Client</Link>
          <Link to="/quotations/new" className="btn-primary"><Plus size={15}/> New Quotation</Link>
          <Link to="/invoices/new" className="btn-primary"><Plus size={15}/> New Invoice</Link>
        </div>
      </div>

      {/* Recent Invoices */}
      <div className="card p-0 overflow-hidden">
        <div className="px-5 py-4 border-b border-outline flex items-center justify-between">
          <h3 className="font-semibold text-secondary">Recent Invoices</h3>
          <Link to="/invoices" className="btn-ghost text-xs py-1.5 px-3">View All <ArrowRight size={12}/></Link>
        </div>
        {stats?.recent_invoices?.length > 0 ? (
          <table className="w-full text-sm">
            <thead><tr className="border-b border-outline bg-slate-50/60">
              {['Invoice No','Client','Amount','Status','Date'].map(h => (
                <th key={h} className="px-4 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">{h}</th>
              ))}
            </tr></thead>
            <tbody className="divide-y divide-slate-50">
              {stats.recent_invoices.map(inv => (
                <tr key={inv.id} className="hover:bg-slate-50/50">
                  <td className="px-4 py-3 font-mono text-xs text-primary">{inv.invoice_no}</td>
                  <td className="px-4 py-3 font-medium">{inv.client_name}</td>
                  <td className="px-4 py-3 font-semibold">{fmt(inv.total_amount)}</td>
                  <td className="px-4 py-3"><Badge value={inv.payment_status} /></td>
                  <td className="px-4 py-3 text-slate-400 text-xs">{new Date(inv.created_at).toLocaleDateString('en-IN')}</td>
                </tr>
              ))}
            </tbody>
          </table>
        ) : (
          <div className="px-5 py-8 text-center text-slate-400">
            <Receipt size={32} className="mx-auto mb-2 opacity-30" />
            <p className="text-sm">No invoices yet. <Link to="/invoices/new" className="text-primary hover:underline">Create one</Link></p>
          </div>
        )}
      </div>
    </div>
  );
}
