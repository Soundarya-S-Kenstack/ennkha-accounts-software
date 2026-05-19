import { useState } from 'react';
import { AlertTriangle } from 'lucide-react';
import { usePaginated } from '../../hooks/useApi.js';
import { useApi } from '../../hooks/useApi.js';
import DataTable from '../../components/DataTable.jsx';
import Badge from '../../components/Badge.jsx';

const fmt = n => '₹' + Number(n || 0).toLocaleString('en-IN');
const STATUSES = ['', 'unpaid', 'partial', 'paid'];

export default function SuperInvoices() {
  const [franchiseId, setFranchiseId] = useState('');
  const [payStatus, setPayStatus]     = useState('');

  const { data: franchises } = useApi('/franchises/all');
  const { data, meta, loading, page, setPage } = usePaginated('/invoices', {
    ...(franchiseId ? { franchise_id: franchiseId } : {}),
    ...(payStatus   ? { payment_status: payStatus } : {}),
  });

  const handlePdf = (id) => window.open(`/api/invoices/${id}/pdf`, '_blank');

  const columns = [
    {
      key: 'invoice_no', label: 'Invoice No',
      render: (v, row) => (
        <div className="flex items-center gap-2">
          {row.is_overdue == 1 && <AlertTriangle size={13} className="text-error shrink-0" />}
          <span className="font-mono text-xs text-primary">{v}</span>
        </div>
      ),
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
    {
      key: 'payment_status', label: 'Status',
      render: (v, row) => (
        <div className="flex flex-col gap-1">
          <Badge value={v} />
          {row.is_overdue == 1 && <span className="text-xs text-error font-medium">Overdue</span>}
        </div>
      ),
    },
    { key: 'due_date', label: 'Due', render: v => v ? new Date(v).toLocaleDateString('en-IN') : '—' },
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
          <h2 className="page-title">All Invoices</h2>
          <p className="page-subtitle">{meta?.total ?? 0} invoices across all franchises</p>
        </div>
      </div>

      <div className="flex flex-wrap gap-3">
        <select
          className="input w-56"
          value={franchiseId}
          onChange={e => { setFranchiseId(e.target.value); }}
        >
          <option value="">All Franchises</option>
          {(franchises ?? []).map(f => (
            <option key={f.id} value={f.id}>{f.co_name}</option>
          ))}
        </select>
        <select
          className="input w-40"
          value={payStatus}
          onChange={e => setPayStatus(e.target.value)}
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
        emptyMessage="No invoices found."
      />
    </div>
  );
}
