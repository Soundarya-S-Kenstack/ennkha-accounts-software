import { useState } from 'react';
import { usePaginated, useApi } from '../../hooks/useApi.js';
import DataTable from '../../components/DataTable.jsx';
import Badge from '../../components/Badge.jsx';

const fmt = n => '₹' + Number(n || 0).toLocaleString('en-IN');
const STATUSES = ['', 'draft', 'sent', 'accepted', 'rejected', 'converted'];

export default function SuperQuotations() {
  const [franchiseId, setFranchiseId] = useState('');
  const [status, setStatus]           = useState('');

  const { data: franchises } = useApi('/franchises/all');
  const { data, meta, loading, page, setPage } = usePaginated('/quotations', {
    ...(franchiseId ? { franchise_id: franchiseId } : {}),
    ...(status      ? { status }                    : {}),
  });

  const handlePdf = (id) => window.open(`/api/quotations/${id}/pdf`, '_blank');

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
      key: 'id', label: '',
      render: id => (
        <button onClick={() => handlePdf(id)} className="btn-ghost text-xs py-1 px-2">PDF</button>
      ),
    },
  ];

  return (
    <div className="space-y-5">
      <div className="page-header">
        <div>
          <h2 className="page-title">All Quotations</h2>
          <p className="page-subtitle">{meta?.total ?? 0} quotations across all franchises</p>
        </div>
      </div>

      <div className="flex flex-wrap gap-3">
        <select
          className="input w-56"
          value={franchiseId}
          onChange={e => setFranchiseId(e.target.value)}
        >
          <option value="">All Franchises</option>
          {(franchises ?? []).map(f => (
            <option key={f.id} value={f.id}>{f.co_name}</option>
          ))}
        </select>
        <select
          className="input w-44"
          value={status}
          onChange={e => setStatus(e.target.value)}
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
