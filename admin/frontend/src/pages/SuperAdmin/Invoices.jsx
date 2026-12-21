import { useState } from 'react';
import { Link } from 'react-router-dom';
import { AlertTriangle, Plus, Search } from 'lucide-react';
import { usePaginated } from '../../hooks/useApi.js';
import { useApi } from '../../hooks/useApi.js';
import { useAuth } from '../../context/AuthContext.jsx';
import { api } from '../../api/client.js';
import DataTable from '../../components/DataTable.jsx';
import Badge from '../../components/Badge.jsx';
import DocActions from '../../components/DocActions.jsx';
import InlineStatusSelect from '../../components/InlineStatusSelect.jsx';
import PaymentModal from '../../components/PaymentModal.jsx';

const fmt = n => '₹' + Number(n || 0).toLocaleString('en-IN');

const STATUSES = ['', 'unpaid', 'partial', 'paid'];

const EDITABLE_PAYMENT_OPTIONS = [
  { value: 'unpaid',  label: 'Unpaid' },
  { value: 'partial', label: 'Partial' },
  { value: 'paid',    label: 'Paid' },
];

export default function SuperInvoices({ scope = 'franchise' }) {
  const { user } = useAuth();
  const isMyView = scope === 'my';
  const [franchiseId, setFranchiseId] = useState('');
  const [payStatus, setPayStatus]     = useState('');
  const [search, setSearch]           = useState('');
  const [cancelTarget, setCancelTarget] = useState(null);
const [cancelling, setCancelling] = useState(false);
const [cancelSuccess, setCancelSuccess] = useState('');

  const { data: franchises } = useApi('/franchises/all');

  // Only fetch once user is loaded to avoid sending undefined/null params.
  // For "My Invoices": use created_by to scope to super admin's own records.
  const queryParams = {
    ...(isMyView ? { created_by: user?.id } : {}),
    ...(!isMyView && franchiseId ? { franchise_id: franchiseId } : {}),
    ...(payStatus   ? { payment_status: payStatus } : {}),
    ...(search      ? { search }                    : {}),
  };

const { data, meta, loading, page, setPage, refetch } =
  usePaginated('/invoices', queryParams, { enabled: !!user });

// Changing status to partial/paid opens the modal so an amount can be entered
const [payTarget, setPayTarget] = useState(null);

const handleStatusChange = async (id, next) => {
  if (next === 'unpaid') {
    throw new Error('Cannot revert a payment back to unpaid');
  }

  const row = data.find(r => String(r.id) === String(id));
  if (row) {
    setPayTarget({ invoice: row, mode: next });
  }
};

const handleCancel = async () => {
  if (!cancelTarget) return;

  setCancelling(true);

  try {
    await api.post(`/invoices/${cancelTarget.id}/cancel`, {});

    const invoiceNo = cancelTarget.invoice_no;

    setCancelTarget(null);
    setCancelSuccess(invoiceNo);
    refetch();
  } catch (e) {
    alert(e.message);
  } finally {
    setCancelling(false);
  }
};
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
    { key: 'total_amount', label: 'Amount',  render: v => <span className="font-semibold">{fmt(v)}</span> },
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
    {
      key: 'payment_status', label: 'Status',
      render: (v, row) => (
        <div className="flex flex-col gap-1">
          <InlineStatusSelect
            value={v}
            options={EDITABLE_PAYMENT_OPTIONS}
            disabled={!isMyView || v === 'paid'}
            onSave={next => handleStatusChange(row.id, next)}
          />
          {row.is_overdue == 1 && <span className="text-xs text-error font-medium">Overdue</span>}
        </div>
      ),
    },
    { key: 'due_date', label: 'Due', render: v => v ? new Date(v).toLocaleDateString('en-IN') : '—' },

{
  key: 'id',
  label: 'Actions',
  render: (id, row) => (
    <DocActions
      path={`/invoices/${id}/pdf`}
      filename={`${row.invoice_no}.pdf`}
    >
      {isMyView && row.invoice_status !== 'cancelled' && (
        <>
          {row.payment_status !== 'paid' && (
            <>
              <div className="w-px h-4 bg-slate-200 mx-0.5" />
              <button
                type="button"
                onClick={() => setPayTarget({ invoice: row, mode: 'partial' })}
                className="btn-ghost text-xs py-1 px-2"
              >
                Payment
              </button>
            </>
          )}

          {(row.payment_status === 'unpaid' || row.payment_status === 'partial') && (
            <>
              <div className="w-px h-4 bg-slate-200 mx-0.5" />
              <button
                type="button"
                onClick={() => setCancelTarget(row)}
                className="btn-ghost text-xs py-1 px-2 text-red-600 hover:bg-red-50"
              >
                Cancel
              </button>
            </>
          )}
        </>
      )}

      {row.invoice_status === 'cancelled' && (
        <Badge value="cancelled" />
      )}
    </DocActions>
  ),
},
];
  return (
    <div className="space-y-5">
      <div className="page-header">
        <div>
          <h2 className="page-title">{isMyView ? 'My Invoices' : 'Franchise Invoices'}</h2>
          <p className="page-subtitle">
            {meta?.total ?? 0} {isMyView ? 'invoices for your admin franchise' : 'invoices across all franchises'}
          </p>
        </div>
        {isMyView && (
          <Link to="/super/invoices/new" className="btn-primary">
            <Plus size={16} /> New Invoice
          </Link>
        )}
      </div>

      <div className="flex flex-wrap gap-3">
        <div className="relative w-full sm:w-56">
          <Search size={14} className="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" />
          <input
            className="input pl-9 text-sm"
            placeholder="Search invoice / client…"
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
          className="input w-full sm:w-40"
          value={payStatus}
          onChange={e => { setPayStatus(e.target.value); setPage(1); }}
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
      /><PaymentModal
  open={Boolean(payTarget)}
  invoice={payTarget?.invoice}
  mode={payTarget?.mode}
  onClose={() => setPayTarget(null)}
  onSaved={refetch}
/>

{cancelTarget && (
  <div className="fixed inset-0 z-[100] flex items-center justify-center bg-slate-900/50 p-4">
    <div className="w-full max-w-md overflow-hidden rounded-2xl bg-white shadow-2xl">
      <div className="bg-gradient-to-r from-blue-700 to-indigo-600 px-6 py-5">
        <h3 className="text-lg font-bold text-white">Cancel Invoice</h3>
        <p className="mt-1 text-sm text-blue-100">Please confirm your action</p>
      </div>

      <div className="p-6">
        <p className="text-sm text-slate-600">
          Are you sure you want to cancel invoice
          <strong className="text-slate-900"> {cancelTarget.invoice_no}</strong>?
        </p>

        <p className="mt-3 text-sm text-red-600">
          This invoice will be marked as cancelled.
        </p>

        <div className="mt-6 flex justify-end gap-3">
          <button
            onClick={() => setCancelTarget(null)}
            disabled={cancelling}
            className="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-600"
          >
            Keep Invoice
          </button>

          <button
            onClick={handleCancel}
            disabled={cancelling}
            className="rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white"
          >
            {cancelling ? 'Cancelling...' : 'Yes, Cancel Invoice'}
          </button>
        </div>
      </div>
    </div>
  </div>
)}

{cancelSuccess && (
  <div className="fixed inset-0 z-[110] flex items-center justify-center bg-slate-900/50 p-4">
    <div className="w-full max-w-md overflow-hidden rounded-2xl bg-white shadow-2xl">
      <div className="bg-gradient-to-r from-blue-700 to-indigo-600 px-6 py-5">
        <h3 className="text-lg font-bold text-white">Invoice Cancelled</h3>
      </div>

      <div className="p-6">
        <div className="mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-blue-50 text-blue-700">
          <span className="text-2xl">✓</span>
        </div>

        <p className="text-sm text-slate-600">
          Invoice <strong>{cancelSuccess}</strong> has been cancelled successfully.
        </p>

        <div className="mt-6 flex justify-end">
          <button
            onClick={() => setCancelSuccess('')}
            className="rounded-lg bg-blue-700 px-6 py-2 text-sm font-semibold text-white"
          >
            OK
          </button>
        </div>
      </div>
    </div>
  </div>
)}
    </div>
  );
}
