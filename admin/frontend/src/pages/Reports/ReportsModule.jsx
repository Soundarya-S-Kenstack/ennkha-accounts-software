import { useEffect, useMemo, useState } from 'react';
import {
  FileSpreadsheet, FileText, FileDown, Filter, Loader2, RefreshCw, BarChart2,
  Receipt, FileCheck2, Wallet, AlertCircle, Users, Percent, TrendingUp, PieChart,
} from 'lucide-react';
import { api, downloadFile } from '../../api/client.js';
import { useApi } from '../../hooks/useApi.js';
import { useAuth } from '../../context/AuthContext.jsx';
import { financialYearOptions } from '../../utils/validators.js';

const fmt = n => '₹' + Number(n || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

const REPORTS = [
  { type: 'invoice-summary',   label: 'Invoice Summary',    icon: Receipt,    desc: 'Every invoice with tax, receipts and dues', accent: 'from-blue-500 to-indigo-500' },
  { type: 'quotation-summary', label: 'Quotation Summary',  icon: FileCheck2, desc: 'Quotations raised and conversion rate',     accent: 'from-indigo-500 to-violet-500' },
  { type: 'payment-summary',   label: 'Payment / Receipt',  icon: Wallet,     desc: 'All receipts recorded against invoices',    accent: 'from-emerald-500 to-teal-500' },
  { type: 'outstanding',       label: 'Outstanding Report', icon: AlertCircle,desc: 'Unpaid balances with ageing',               accent: 'from-rose-500 to-red-500' },
  { type: 'client',            label: 'Client Report',      icon: Users,      desc: 'Client master with billing totals',         accent: 'from-cyan-500 to-sky-500' },
  { type: 'gst',               label: 'GST Report',         icon: Percent,    desc: 'Taxable value with CGST / SGST split',      accent: 'from-amber-500 to-orange-500' },
  { type: 'revenue',           label: 'Revenue Report',     icon: TrendingUp, desc: 'Month-wise billed vs collected',            accent: 'from-violet-500 to-purple-500' },
  { type: 'partial-payment',   label: 'Partial Payment',    icon: PieChart,   desc: 'Part-paid invoices and instalments',        accent: 'from-fuchsia-500 to-pink-500' },
];

const STATUS_OPTIONS = {
  'invoice-summary':   [['', 'All statuses'], ['unpaid', 'Unpaid'], ['partial', 'Partial'], ['paid', 'Paid']],
  'quotation-summary': [['', 'All statuses'], ['draft', 'Draft'], ['sent', 'Sent'], ['accepted', 'Accepted'], ['rejected', 'Rejected'], ['converted', 'Converted']],
};

const EXPORTS = [
  { format: 'pdf',   label: 'PDF',   icon: FileText,        cls: 'text-rose-600 hover:bg-rose-50 border-rose-200' },
  { format: 'excel', label: 'Excel', icon: FileSpreadsheet, cls: 'text-emerald-600 hover:bg-emerald-50 border-emerald-200' },
  { format: 'csv',   label: 'CSV',   icon: FileDown,        cls: 'text-blue-600 hover:bg-blue-50 border-blue-200' },
];

/** Formats a cell for on-screen display based on its declared column type. */
function renderCell(row, col) {
  const raw = row[col.key];
  if (raw === null || raw === undefined || raw === '') return '—';
  switch (col.type) {
    case 'money':  return fmt(raw);
    case 'number': return Number(raw).toLocaleString('en-IN');
    case 'date':   return new Date(raw).toLocaleDateString('en-IN');
    default:       return String(raw);
  }
}

const humanize = key => key.replace(/_/g, ' ').replace(/\b\w/g, c => c.toUpperCase());

export default function ReportsModule() {
  const { user, isSuperAdmin } = useAuth();
  const { data: franchises } = useApi('/franchises/all', { immediate: Boolean(isSuperAdmin) });

  const [type, setType]       = useState('invoice-summary');
  const [report, setReport]   = useState(null);
  const [loading, setLoading] = useState(false);
  const [error, setError]     = useState('');
  const [exporting, setExporting] = useState('');

  const [filters, setFilters] = useState({
    from: '', to: '', franchise_id: '', financial_year: '', status: '',
  });

  const setFilter = (k, v) => setFilters(f => ({ ...f, [k]: v }));

  const queryString = useMemo(() => {
    const qp = new URLSearchParams();
    Object.entries(filters).forEach(([k, v]) => { if (v) qp.set(k, v); });
    return qp.toString();
  }, [filters]);

  const load = async () => {
    setLoading(true);
    setError('');
    try {
      const res = await api.get(`/reports/run/${type}${queryString ? `?${queryString}` : ''}`);
      setReport(res?.data ?? null);
    } catch (e) {
      setError(e.message);
      setReport(null);
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => { if (user) load(); }, [type, queryString, user?.id]);

  const handleExport = async (format) => {
    setExporting(format);
    setError('');
    try {
      await downloadFile(
        `/reports/export/${type}/${format}${queryString ? `?${queryString}` : ''}`,
        `${type}.${format === 'excel' ? 'xls' : format}`,
      );
    } catch (e) {
      setError(e.message);
    } finally {
      setExporting('');
    }
  };

  const statusChoices = STATUS_OPTIONS[type];
  const active = REPORTS.find(r => r.type === type);

  return (
    <div className="space-y-5">
      <div className="page-header">
        <div>
          <h2 className="page-title">Reports</h2>
          <p className="page-subtitle">Generate and download business reports</p>
        </div>
        <button onClick={load} disabled={loading} className="btn-secondary">
          <RefreshCw size={15} className={loading ? 'animate-spin' : ''} /> Refresh
        </button>
      </div>

      {/* Report type picker */}
      <div className="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
        {REPORTS.map(r => {
          const Icon = r.icon;
          const isActive = r.type === type;
          return (
            <button
              key={r.type}
              type="button"
              onClick={() => setType(r.type)}
              aria-pressed={isActive}
              className={`overflow-hidden rounded-2xl border text-left transition-all duration-150
                ${isActive
                  ? 'border-primary shadow-soft ring-1 ring-primary/20'
                  : 'border-outline bg-white hover:border-primary/40 hover:shadow-soft'}`}
            >
              <div className={`h-1.5 bg-gradient-to-r ${r.accent}`} />
              <div className="p-4">
                <div className="flex items-center gap-2">
                  <Icon size={16} className={isActive ? 'text-primary' : 'text-slate-400'} />
                  <span className={`text-sm font-bold ${isActive ? 'text-primary' : 'text-secondary'}`}>{r.label}</span>
                </div>
                <p className="mt-1 text-xs text-slate-400">{r.desc}</p>
              </div>
            </button>
          );
        })}
      </div>

      {/* Filters + exports */}
      <div className="card space-y-4">
        <div className="flex items-center gap-2 border-b border-outline pb-3">
          <Filter size={15} className="text-slate-400" />
          <h3 className="font-semibold text-secondary">Filters</h3>
        </div>

        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5">
          <div>
            <label className="label">From Date</label>
            <input className="input" type="date" value={filters.from} onChange={e => setFilter('from', e.target.value)} />
          </div>
          <div>
            <label className="label">To Date</label>
            <input className="input" type="date" value={filters.to} onChange={e => setFilter('to', e.target.value)} />
          </div>
          <div>
            <label className="label">Financial Year</label>
            <select className="input" value={filters.financial_year} onChange={e => setFilter('financial_year', e.target.value)}>
              <option value="">All years</option>
              {financialYearOptions().map(fy => <option key={fy} value={fy}>{fy}</option>)}
            </select>
          </div>
          {isSuperAdmin && (
            <div>
              <label className="label">Franchise</label>
              <select className="input" value={filters.franchise_id} onChange={e => setFilter('franchise_id', e.target.value)}>
                <option value="">All franchises</option>
                {(franchises ?? []).map(f => <option key={f.id} value={f.id}>{f.co_name}</option>)}
              </select>
            </div>
          )}
          {statusChoices && (
            <div>
              <label className="label">Status</label>
              <select className="input" value={filters.status} onChange={e => setFilter('status', e.target.value)}>
                {statusChoices.map(([v, l]) => <option key={v} value={v}>{l}</option>)}
              </select>
            </div>
          )}
        </div>

        <div className="flex flex-wrap items-center gap-2 border-t border-outline pt-4">
          <span className="mr-1 text-xs font-semibold uppercase tracking-wide text-slate-400">Download</span>
          {EXPORTS.map(({ format, label, icon: Icon, cls }) => (
            <button
              key={format}
              type="button"
              onClick={() => handleExport(format)}
              disabled={Boolean(exporting) || loading || !report?.rows?.length}
              className={`inline-flex items-center gap-1.5 rounded-xl border bg-white px-3 py-2 text-xs font-semibold transition-colors disabled:cursor-not-allowed disabled:opacity-40 ${cls}`}
            >
              {exporting === format ? <Loader2 size={14} className="animate-spin" /> : <Icon size={14} />}
              {label}
            </button>
          ))}
          <button
            type="button"
            onClick={() => setFilters({ from: '', to: '', franchise_id: '', financial_year: '', status: '' })}
            className="ml-auto text-xs font-semibold text-slate-400 hover:text-secondary"
          >
            Clear filters
          </button>
        </div>
      </div>

      {error && <div className="rounded-xl border border-red-200 bg-red-50 p-3 text-sm text-red-700">{error}</div>}

      {/* Summary tiles */}
      {report?.summary && Object.keys(report.summary).length > 0 && (
        <div className="grid grid-cols-2 gap-3 sm:grid-cols-4">
          {Object.entries(report.summary).map(([key, value]) => {
            const isMoney = /amount|billed|received|outstanding|value|tax|cgst|sgst|collected|revenue/.test(key);
            return (
              <div key={key} className="rounded-2xl border border-blue-50 bg-white p-4 shadow-soft">
                <div className="text-[11px] font-bold uppercase tracking-wide text-slate-400">{humanize(key)}</div>
                <div className="mt-1 text-lg font-extrabold text-secondary">
                  {isMoney ? fmt(value) : Number(value).toLocaleString('en-IN')}
                  {key === 'conversion_rate' && '%'}
                </div>
              </div>
            );
          })}
        </div>
      )}

      {/* Result table */}
      <div className="overflow-hidden rounded-2xl border border-blue-50 bg-white shadow-soft">
        <div className={`h-1.5 bg-gradient-to-r ${active?.accent ?? 'from-blue-500 to-indigo-500'}`} />
        <div className="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-5 py-4">
          <div>
            <h3 className="text-sm font-bold tracking-tight text-slate-800">{report?.title ?? active?.label}</h3>
            <p className="mt-0.5 text-xs text-slate-400">
              {loading ? 'Loading…' : `${report?.rows?.length ?? 0} record${report?.rows?.length === 1 ? '' : 's'}`}
            </p>
          </div>
        </div>

        {loading ? (
          <div className="flex items-center justify-center gap-2 p-12 text-sm text-slate-400">
            <Loader2 size={16} className="animate-spin" /> Building report…
          </div>
        ) : !report?.rows?.length ? (
          <div className="flex flex-col items-center justify-center p-12 text-slate-300">
            <BarChart2 size={44} className="mb-3" />
            <p className="text-sm text-slate-400">No records match the selected filters.</p>
          </div>
        ) : (
          <div className="overflow-x-auto">
            <table className="w-full text-sm">
              <thead>
                <tr className="border-b border-slate-100 bg-blue-50/40">
                  {report.columns.map(col => (
                    <th
                      key={col.key}
                      className={`whitespace-nowrap px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-400
                        ${['money', 'number'].includes(col.type) ? 'text-right' : 'text-left'}`}
                    >
                      {col.label}
                    </th>
                  ))}
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-50">
                {report.rows.map((row, i) => (
                  <tr key={i} className="transition-colors hover:bg-blue-50/30">
                    {report.columns.map(col => (
                      <td
                        key={col.key}
                        className={`whitespace-nowrap px-4 py-3 text-slate-600
                          ${['money', 'number'].includes(col.type) ? 'text-right font-medium' : 'text-left'}`}
                      >
                        {renderCell(row, col)}
                      </td>
                    ))}
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
      </div>
    </div>
  );
}
