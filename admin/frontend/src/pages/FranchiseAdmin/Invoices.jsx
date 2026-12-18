import { useState } from 'react';
import { Link } from 'react-router-dom';
import { Plus, AlertTriangle, Search } from 'lucide-react';
import { usePaginated } from '../../hooks/useApi.js';
import DataTable from '../../components/DataTable.jsx';
import DocActions from '../../components/DocActions.jsx';
import InlineStatusSelect from '../../components/InlineStatusSelect.jsx';
import PaymentModal from '../../components/PaymentModal.jsx';

const fmt = n => '₹' + Number(n||0).toLocaleString('en-IN');
const PAYMENT_STATUSES = ['','unpaid','partial','paid'];
const EDITABLE_PAYMENT_OPTIONS = [
  { value: 'unpaid',  label: 'Unpaid' },
  { value: 'partial', label: 'Partial' },
  { value: 'paid',    label: 'Paid' },
];

export default function Invoices() {
  const [payStatus, setPayStatus] = useState('');
  const [search, setSearch] = useState('');
  const [payTarget, setPayTarget] = useState(null);
  const { data, meta, loading, setPage, refetch } = usePaginated('/invoices', {
    ...(payStatus ? { payment_status: payStatus } : {}),
    ...(search ? { search } : {}),
  });

  // Changing status to partial/paid opens the modal so an amount can be entered
  const handleStatusChange = async (id, next) => {
    if (next === 'unpaid') throw new Error('Cannot revert a payment back to unpaid');
    const row = data.find(r => String(r.id) === String(id));
    if (row) setPayTarget({ invoice: row, mode: next });
  };

  const columns = [
    {
      key: 'invoice_no', label: 'Invoice No',
      render: (v, row) => (
        <div className="flex items-center gap-2">
          {row.is_overdue == 1 && <AlertTriangle size={14} className="text-error shrink-0" />}
          <span className="font-mono text-xs text-primary">{v}</span>
        </div>
      )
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
    { key: 'total_amount', label: 'Amount', render: v => <span className="font-semibold">{fmt(v)}</span> },
    {
      key: 'amount_received', label: 'Received',
      render: (v, row) => (
        <div className="text-xs">
          <div className="font-semibold text-emerald-600">{fmt(v)}</div>
          {Number(row.outstanding_amount) > 0 && (
            <div className="text-amber-600">Due {fmt(row.outstanding_amount)}</div>
          )}
        </div>
      ),
    },
    { key: 'payment_status', label: 'Status', render: (v, row) => (
      <div className="flex flex-col gap-1">
        <InlineStatusSelect
          value={v}
          options={EDITABLE_PAYMENT_OPTIONS}
          disabled={v === 'paid'}
          onSave={next => handleStatusChange(row.id, next)}
        />
        {row.is_overdue == 1 && <span className="badge-error">Overdue</span>}
      </div>
    )},
    { key: 'due_date', label: 'Due', render: v => v ? new Date(v).toLocaleDateString('en-IN') : '—' },
    {
      key: 'id', label: 'Actions',
      // A created invoice is a finalized document — no Edit action.
      render: (id, row) => (
        <DocActions path={`/invoices/${id}/pdf`} filename={`${row.invoice_no}.pdf`}>
          {row.payment_status !== 'paid' && (
            <>
              <div className="w-px h-4 bg-slate-200 mx-0.5" />
              <button
                type="button"
                onClick={() => setPayTarget({ invoice: row, mode: 'partial' })}
                className="btn-ghost text-xs py-1 px-2 text-emerald-600 hover:bg-emerald-50"
              >
                Payment
              </button>
            </>
          )}
        </DocActions>
      )
    },
  ];

  return (
    <div className="space-y-5">
      <div className="page-header">
        <div>
          <h2 className="page-title">Invoices & Billing</h2>
          <p className="page-subtitle">{meta?.total ?? 0} invoices</p>
        </div>
        <Link to="/invoices/new" className="btn-primary">
          <Plus size={16}/> New Invoice
        </Link>
      </div>

      <div className="flex flex-wrap gap-3">
        <div className="relative w-full sm:w-60">
          <Search size={14} className="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" />
          <input
            className="input pl-9 text-sm"
            placeholder="Search invoice / client..."
            value={search}
            onChange={e => { setSearch(e.target.value); setPage(1); }}
          />
        </div>
        <select className="input w-full sm:w-44" value={payStatus} onChange={e => { setPayStatus(e.target.value); setPage(1); }}>
          {PAYMENT_STATUSES.map(s => (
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
        emptyMessage="No invoices yet."
      />

      <PaymentModal
        open={Boolean(payTarget)}
        invoice={payTarget?.invoice}
        mode={payTarget?.mode}
        onClose={() => setPayTarget(null)}
        onSaved={refetch}
      />
    </div>
  );
}
