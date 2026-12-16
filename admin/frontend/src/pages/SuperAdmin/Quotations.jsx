import { useState } from 'react';
import { Link } from 'react-router-dom';
import { Plus, Search } from 'lucide-react';
import { usePaginated, useApi } from '../../hooks/useApi.js';
import { useAuth } from '../../context/AuthContext.jsx';
import DataTable from '../../components/DataTable.jsx';
import Badge from '../../components/Badge.jsx';
import DocActions from '../../components/DocActions.jsx';

const fmt = n => '₹' + Number(n || 0).toLocaleString('en-IN');
const STATUSES = ['', 'draft', 'sent', 'accepted', 'rejected', 'converted'];

export default function SuperQuotations({ scope = 'franchise' }) {
  const { user } = useAuth();
  const isMyView = scope === 'my';
  const [franchiseId, setFranchiseId] = useState('');
  const [status, setStatus]           = useState('');
  const [search, setSearch]           = useState('');

  const { data: franchises } = useApi('/franchises/all');

  // Only fetch once user is loaded to avoid sending undefined/null params.
  // For "My Quotations": use created_by to scope to super admin's own records.
  const queryParams = {
    ...(isMyView && user?.id ? { created_by: user.id } : {}),
    ...(!isMyView && franchiseId ? { franchise_id: franchiseId } : {}),
    ...(status      ? { status }              : {}),
    ...(search      ? { search }              : {}),
  };

  const { data, meta, loading, page, setPage } = usePaginated('/quotations', queryParams, { enabled: !!user });

  const columns = [
    {
      key: 'quotation_no', label: 'Quotation No',
      render: v => <span className="font-mono text-xs text-primary">{v}</span>,
    },
    {
      key: 'franchise_name', label: 'Franchise',
      render: v => <span className="text-xs font-medium text-slate-600">{v}</span>,
    },
    {
      key: 'client_name', label: 'Client',
      render: (v, row) => (
        <div>
          <div className="font-medium text-sm">{v}</div>
          <div className="text-xs text-slate-400 font-mono">{row.client_ref_no}</div>
        </div>
      ),
    },
    { key: 'service_type', label: 'Service', render: v => v || '—' },
    { key: 'total_amount', label: 'Amount',  render: v => <span className="font-semibold">{fmt(v)}</span> },
    { key: 'status',       label: 'Status',  render: v => <Badge value={v} /> },
    { key: 'valid_until',  label: 'Valid Until', render: v => v ? new Date(v).toLocaleDateString('en-IN') : '—' },
    { key: 'created_at',   label: 'Created', render: v => new Date(v).toLocaleDateString('en-IN') },
    {
      key: 'id', label: 'Actions',
      render: (id, row) => (
        <DocActions path={`/quotations/${id}/pdf`} filename={`${row.quotation_no}.pdf`}>
          {isMyView && row.status !== 'converted' && (
            <>
              <div className="w-px h-4 bg-slate-200 mx-0.5" />
              <Link to={`/super/quotations/${id}/edit`} className="btn-ghost text-xs py-1 px-2">Edit</Link>
            </>
          )}
        </DocActions>
      ),
    },
  ];

  return (
    <div className="space-y-5">
      <div className="page-header">
        <div>
          <h2 className="page-title">{isMyView ? 'My Quotations' : 'Franchise Quotations'}</h2>
          <p className="page-subtitle">
            {meta?.total ?? 0} {isMyView ? 'quotations for your admin franchise' : 'quotations across all franchises'}
          </p>
        </div>
        {isMyView && (
          <Link to="/super/quotations/new" className="btn-primary">
            <Plus size={16} /> New Quotation
          </Link>
        )}
      </div>

      <div className="flex flex-wrap gap-3">
        <div className="relative w-full sm:w-56">
          <Search size={14} className="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" />
          <input
            className="input pl-9 text-sm"
            placeholder="Search quotation / client…"
            value={search}
            onChange={e => { setSearch(e.target.value); setPage(1); }}
          />
        </div>
        {!isMyView && (
          <select
            className="input w-full sm:w-52"
            value={franchiseId}
            onChange={e => { setFranchiseId(e.target.value); setPage(1); }}
          >
            <option value="">All Franchises</option>
            {(franchises ?? []).map(f => (
              <option key={f.id} value={f.id}>{f.co_name}</option>
            ))}
          </select>
        )}
        <select
          className="input w-full sm:w-44"
          value={status}
          onChange={e => { setStatus(e.target.value); setPage(1); }}
        >
          {STATUSES.map(s => (
            <option key={s} value={s}>{s ? s.charAt(0).toUpperCase() + s.slice(1) : 'All Status'}</option>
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
