
import { useState } from 'react';
import { Link } from 'react-router-dom';
import { Plus, AlertTriangle, Search } from 'lucide-react';
import { usePaginated } from '../../hooks/useApi.js';
import { api } from '../../api/client.js';
import DataTable from '../../components/DataTable.jsx';
import Badge from '../../components/Badge.jsx';
import DocActions from '../../components/DocActions.jsx';
import InlineStatusSelect from '../../components/InlineStatusSelect.jsx';
import PaymentModal from '../../components/PaymentModal.jsx';

const fmt = n => '₹' + Number(n || 0).toLocaleString('en-IN');

const PAYMENT_STATUSES = ['', 'unpaid', 'partial', 'paid'];

const EDITABLE_PAYMENT_OPTIONS = [
  { value: 'unpaid', label: 'Unpaid' },
  { value: 'partial', label: 'Partial' },
  { value: 'paid', label: 'Paid' },
];

export default function Invoices() {
  const [payStatus, setPayStatus] = useState('');
  const [search, setSearch] = useState('');

  const [payTarget, setPayTarget] = useState(null);
  const [cancelTarget, setCancelTarget] = useState(null);
  const [cancelling, setCancelling] = useState(false);
  const [cancelSuccess, setCancelSuccess] = useState('');

  const {
    data,
    meta,
    loading,
    page,
    setPage,
    refetch,
  } = usePaginated('/invoices', {
    ...(payStatus ? { payment_status: payStatus } : {}),
    ...(search ? { search } : {}),
  });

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
      key: 'invoice_no',
      label: 'Invoice No',
      render: (v, row) => (
        <div className="flex items-center gap-2">
          {row.is_overdue == 1 && (
            <AlertTriangle size={14} className="text-error shrink-0" />
          )}
          <span className="font-mono text-xs text-primary">{v}</span>
        </div>
      ),
    },
    {
      key: 'client_name',
      label: 'Client',
      render: (v, row) => (
        <div>
          <div className="font-medium">{v}</div>
          <div className="text-xs text-slate-400 font-mono">
            {row.client_ref_no}
          </div>
        </div>
      ),
    },
    {
      key: 'total_amount',
      label: 'Amount',
      render: v => (
        <span className="font-semibold">{fmt(v)}</span>
      ),
    },
    {
      key: 'amount_received',
      label: 'Received',
      render: (v, row) => (
        <div className="text-xs">
          <div className="font-semibold text-emerald-600">{fmt(v)}</div>
          {Number(row.outstanding_amount) > 0 && (
            <div className="text-amber-600">
              Due {fmt(row.outstanding_amount)}
            </div>
          )}
        </div>
      ),
    },
    {
      key: 'payment_method',
      label: 'Payment Method',
      render: v => v || '—',
    },
    {
      key: 'payment_status',
      label: 'Payment Status',
      render: (v, row) => (
        <div className="flex flex-col gap-1">
          <InlineStatusSelect
            value={v}
            options={EDITABLE_PAYMENT_OPTIONS}
            disabled={v === 'paid' || row.invoice_status === 'cancelled'}
            onSave={next => handleStatusChange(row.id, next)}
          />
          {row.is_overdue == 1 && (
            <span className="badge-error">Overdue</span>
          )}
        </div>
      ),
    },
    {
      key: 'due_date',
      label: 'Due',
      render: v => v
        ? new Date(v).toLocaleDateString('en-IN')
        : '—',
    },
    {
      key: 'id',
      label: 'Actions',
      render: (id, row) => (
        <DocActions
          path={`/invoices/${id}/pdf`}
          filename={`${row.invoice_no}.pdf`}
        >
          {row.invoice_status !== 'cancelled' && (
            <>
              {row.payment_status !== 'paid' && (
                <>
                  <div className="w-px h-4 bg-slate-200 mx-0.5" />
                  <button
                    type="button"
                    onClick={() =>
                      setPayTarget({ invoice: row, mode: 'partial' })
                    }
                    className="btn-ghost text-xs py-1 px-2 text-emerald-600 hover:bg-emerald-50"
                  >
                    Payment
                  </button>
                </>
              )}

              {(row.payment_status === 'unpaid' ||
                row.payment_status === 'partial') && (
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
          <h2 className="page-title">Invoices & Billing</h2>
          <p className="page-subtitle">
            {meta?.total ?? 0} invoices
          </p>
        </div>

        <Link to="/invoices/new" className="btn-primary">
          <Plus size={16} /> New Invoice
        </Link>
      </div>

      <div className="flex flex-wrap gap-3">
        <div className="relative w-full sm:w-60">
          <Search
            size={14}
            className="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"
          />
          <input
            className="input pl-9 text-sm"
            placeholder="Search invoice / client..."
            value={search}
            onChange={e => {
              setSearch(e.target.value);
              setPage(1);
            }}
          />
        </div>

        <select
          className="input w-full sm:w-44"
          value={payStatus}
          onChange={e => {
            setPayStatus(e.target.value);
            setPage(1);
          }}
        >
          {PAYMENT_STATUSES.map(s => (
            <option key={s} value={s}>
              {s
                ? s.charAt(0).toUpperCase() + s.slice(1)
                : 'All Status'}
            </option>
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

      {/* Shared Payment Modal */}
      <PaymentModal
        open={Boolean(payTarget)}
        invoice={payTarget?.invoice}
        mode={payTarget?.mode}
        onClose={() => setPayTarget(null)}
        onSaved={refetch}
      />

      {/* Invoice Cancellation Confirmation */}
      {cancelTarget && (
        <div className="fixed inset-0 z-[100] flex items-center justify-center bg-slate-900/50 p-4">
          <div className="w-full max-w-md overflow-hidden rounded-2xl bg-white shadow-2xl">
            <div className="bg-gradient-to-r from-blue-700 to-indigo-600 px-6 py-5">
              <h3 className="text-lg font-bold text-white">
                Cancel Invoice
              </h3>
              <p className="mt-1 text-sm text-blue-100">
                Please confirm your action
              </p>
            </div>

            <div className="p-6">
              <p className="text-sm text-slate-600">
                Are you sure you want to cancel invoice
                <span className="font-bold text-slate-900">
                  {' '}{cancelTarget.invoice_no}
                </span>?
              </p>

              <p className="mt-3 text-sm text-red-600">
                This invoice will be marked as cancelled.
              </p>

              <div className="mt-6 flex justify-end gap-3">
                <button
                  onClick={() => setCancelTarget(null)}
                  disabled={cancelling}
                  className="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50"
                >
                  Keep Invoice
                </button>

                <button
                  onClick={handleCancel}
                  disabled={cancelling}
                  className="rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800 disabled:opacity-50"
                >
                  {cancelling ? 'Cancelling...' : 'Yes, Cancel Invoice'}
                </button>
              </div>
            </div>
          </div>
        </div>
      )}

      {/* Invoice Cancellation Success */}
      {cancelSuccess && (
        <div className="fixed inset-0 z-[100] flex items-center justify-center bg-slate-900/50 p-4">
          <div className="w-full max-w-md overflow-hidden rounded-2xl bg-white shadow-2xl">
            <div className="bg-gradient-to-r from-blue-700 to-indigo-600 px-6 py-5">
              <h3 className="text-lg font-bold text-white">
                Invoice Cancelled
              </h3>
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
                  className="rounded-lg bg-blue-700 px-6 py-2 text-sm font-semibold text-white hover:bg-blue-800"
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
