import { useState } from 'react';
import { Link } from 'react-router-dom';
import { Plus, RotateCcw, Search } from 'lucide-react';
import { usePaginated } from '../../hooks/useApi.js';
import { api } from '../../api/client.js';
import DataTable from '../../components/DataTable.jsx';
import Badge from '../../components/Badge.jsx';
import DocActions from '../../components/DocActions.jsx';

const fmt = n => '₹' + Number(n||0).toLocaleString('en-IN');

const STATUS_OPTIONS = ['','draft','sent','accepted','rejected','converted'];

export default function Quotations() {
  const [status, setStatus] = useState('');
  const [search, setSearch] = useState('');
  const [converting, setConverting] = useState(null);
  const { data, meta, loading, setPage, refetch } = usePaginated('/quotations', {
    ...(status ? { status } : {}),
    ...(search ? { search } : {}),
  });

  const handleConvert = async (id) => {
    if (!confirm('Convert this quotation to an invoice?')) return;
    setConverting(id);
    try {
      await api.post(`/quotations/${id}/convert`, {});
      refetch();
    } catch(e) { alert(e.message); }
    finally { setConverting(null); }
  };

  const columns = [
    {
      key: 'quotation_no', label: 'Quotation No',
      render: v => <span className="font-mono text-xs text-primary">{v}</span>
    },
    {
      key: 'client_name', label: 'Client',
      render: (v, row) => (
        <div>
          <div className="font-medium">{v}</div>
          <div className="text-xs text-slate-400 font-mono">{row.client_ref_no}</div>
        </div>
      )
    },
    { key: 'service_type', label: 'Service', render: v => v || '—' },
    { key: 'total_amount', label: 'Amount', render: v => <span className="font-semibold">{fmt(v)}</span> },
    { key: 'status', label: 'Status', render: v => <Badge value={v} /> },
    { key: 'valid_until', label: 'Valid Until', render: v => v ? new Date(v).toLocaleDateString('en-IN') : '—' },
    {
      key: 'id', label: 'Actions',
      render: (id, row) => (
        <DocActions path={`/quotations/${id}/pdf`} filename={`${row.quotation_no}.pdf`}>
          {!['converted','rejected'].includes(row.status) && (
            <>
              <div className="w-px h-4 bg-slate-200 mx-0.5" />
              <Link to={`/quotations/${id}/edit`} className="btn-ghost text-xs py-1 px-2">Edit</Link>
            </>
          )}
          {['accepted','sent','draft'].includes(row.status) && (
            <button
              onClick={() => handleConvert(id)}
              disabled={converting === id}
              className="btn-ghost text-xs py-1 px-2 text-emerald-600 hover:bg-emerald-50"
            >
              <RotateCcw size={12}/> Convert
            </button>
          )}
        </DocActions>
      )
    },
  ];

  return (
    <div className="space-y-5">
      <div className="page-header">
        <div>
          <h2 className="page-title">Quotations</h2>
          <p className="page-subtitle">{meta?.total ?? 0} quotations total</p>
        </div>
        <Link to="/quotations/new" className="btn-primary">
          <Plus size={16}/> New Quotation
        </Link>
      </div>

      <div className="flex flex-wrap gap-3">
        <div className="relative w-full sm:w-60">
          <Search size={14} className="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" />
          <input
            className="input pl-9 text-sm"
            placeholder="Search quotation / client..."
            value={search}
            onChange={e => { setSearch(e.target.value); setPage(1); }}
          />
        </div>
        <select className="input w-full sm:w-44" value={status} onChange={e => { setStatus(e.target.value); setPage(1); }}>
          {STATUS_OPTIONS.map(s => (
            <option key={s} value={s}>{s ? s.charAt(0).toUpperCase()+s.slice(1) : 'All Status'}</option>
          ))}
        </select>
      </div>

      <DataTable
        columns={columns}
        data={data}
        loading={loading}
        pagination={meta}
        onPageChange={setPage}
        emptyMessage="No quotations found."
      />
    </div>
  );
}
