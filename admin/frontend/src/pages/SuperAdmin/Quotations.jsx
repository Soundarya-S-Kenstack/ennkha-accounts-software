import { useState } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import { Plus, Search, ArrowRightLeft, Loader2 } from 'lucide-react';
import { api } from '../../api/client.js';
import { usePaginated, useApi } from '../../hooks/useApi.js';
import { useAuth } from '../../context/AuthContext.jsx';
import DataTable from '../../components/DataTable.jsx';
import Badge from '../../components/Badge.jsx';
import DocActions from '../../components/DocActions.jsx';
import InlineStatusSelect from '../../components/InlineStatusSelect.jsx';

const fmt = n => '₹' + Number(n || 0).toLocaleString('en-IN');
const STATUSES = ['', 'draft', 'sent', 'accepted', 'rejected', 'converted', 'cancelled'];

const EDITABLE_STATUS_OPTIONS = [
  { value: 'draft',    label: 'Draft' },
  { value: 'sent',     label: 'Sent' },
  { value: 'accepted', label: 'Accepted' },
  { value: 'rejected', label: 'Rejected' },
];

export default function SuperQuotations({ scope = 'franchise' }) {
  const { user } = useAuth();
  const navigate = useNavigate();
  const isMyView = scope === 'my';
  const [franchiseId, setFranchiseId] = useState('');
  const [status, setStatus]           = useState('');
  const [search, setSearch]           = useState('');
const [convertingId, setConvertingId] = useState(null);

const [cancelTarget, setCancelTarget] = useState(null);
const [cancelling, setCancelling] = useState(false);
const [cancelSuccess, setCancelSuccess] = useState(false);
  const { data: franchises } = useApi('/franchises/all');

  // Only fetch once user is loaded to avoid sending undefined/null params.
  // For "My Quotations": use created_by to scope to super admin's own records.
  const queryParams = {
  ...(isMyView ? { my: 1 } : {}),
  ...(!isMyView && franchiseId ? { franchise_id: franchiseId } : {}),
  ...(status ? { status } : {}),
  ...(search ? { search } : {}),
};

const { data, meta, loading, page, setPage, refetch } =
  usePaginated('/quotations', queryParams, { enabled: !!user });

const handleConvert = async (id) => {
  setConvertingId(id);

  try {
    const res = await api.post(`/quotations/${id}/convert`, {});
    navigate(`/super/invoices/${res.data.invoice_id}/edit`);
  } catch (err) {
    alert(err.message);
  } finally {
    setConvertingId(null);
  }
};

const handleStatusChange = async (id, next) => {
  await api.put(`/quotations/${id}`, { status: next });
  refetch();
};

const handleCancel = async () => {
  if (!cancelTarget) return;

  setCancelling(true);

  try {
    await api.post(`/quotations/${cancelTarget.id}/cancel`, {});
    setCancelTarget(null);
    setCancelSuccess(true);
    refetch();
  } catch (e) {
    alert(e.message);
  } finally {
    setCancelling(false);
  }
};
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
          {row.is_draft_client ? (
            <span className="mt-0.5 inline-block rounded bg-amber-50 px-1.5 py-0.5 text-[10px] font-semibold text-amber-600">
              Not yet in Client Master
            </span>
          ) : (
            <div className="text-xs text-slate-400 font-mono">{row.client_ref_no}</div>
          )}
        </div>
      ),
    },
    { key: 'total_amount', label: 'Amount',  render: v => <span className="font-semibold">{fmt(v)}</span> },
    {
      key: 'status', label: 'Status',
      render: (v, row) => (
        <InlineStatusSelect
          value={v}
          options={EDITABLE_STATUS_OPTIONS}
          disabled={!isMyView || v === 'converted'}
          onSave={next => handleStatusChange(row.id, next)}
        />
      ),
    },
    { key: 'valid_until',  label: 'Valid Until', render: v => v ? new Date(v).toLocaleDateString('en-IN') : '—' },
    { key: 'created_at',   label: 'Created', render: v => new Date(v).toLocaleDateString('en-IN') },
{
  key: 'id',
  label: 'Actions',
  render: (id, row) => (
    <DocActions
      path={`/quotations/${id}/pdf`}
      filename={`${row.quotation_no}.pdf`}
    >
      {isMyView && row.status !== 'cancelled' && (
        <>
          {row.status !== 'converted' && row.status !== 'rejected' && (
            <>
              <div className="w-px h-4 bg-slate-200 mx-0.5" />

              <Link
                to={`/super/quotations/${id}/edit`}
                className="btn-ghost text-xs py-1 px-2"
              >
                Edit
              </Link>
            </>
          )}

          {row.status !== 'converted' && (
            <button
              type="button"
              onClick={() => handleConvert(id)}
              disabled={convertingId === id || row.status === 'rejected'}
              title="Convert to Invoice"
              className="w-8 h-8 flex items-center justify-center rounded-lg text-slate-400 hover:text-primary hover:bg-primary-50 disabled:opacity-40 transition-colors"
            >
              {convertingId === id
                ? <Loader2 size={14} className="animate-spin" />
                : <ArrowRightLeft size={14} />}
            </button>
          )}

          {row.status !== 'converted' && row.status !== 'rejected' && (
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

      {row.status === 'cancelled' && (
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
      {cancelTarget && (
  <div className="fixed inset-0 z-[100] flex items-center justify-center bg-slate-900/60 p-4">
    <div className="w-full max-w-lg overflow-hidden rounded-2xl bg-white shadow-2xl">
      <div className="bg-gradient-to-r from-blue-700 to-blue-600 px-7 py-5">
        <h3 className="text-xl font-bold text-white">Cancel Quotation</h3>
        <p className="mt-1 text-sm text-blue-100">EnnKha Admin Portal</p>
      </div>

      <div className="px-7 py-7">
        <h4 className="text-lg font-semibold text-slate-800">Are you sure?</h4>
        <p className="mt-2 text-sm text-slate-600">
          Do you want to cancel quotation <strong>{cancelTarget.quotation_no}</strong>?
          This action will mark the quotation as cancelled.
        </p>

        <div className="mt-8 flex justify-end gap-3 border-t border-slate-100 pt-5">
          <button
            type="button"
            onClick={() => setCancelTarget(null)}
            disabled={cancelling}
            className="rounded-lg border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-600"
          >
            Keep Quotation
          </button>

          <button
            type="button"
            onClick={handleCancel}
            disabled={cancelling}
            className="rounded-lg bg-blue-700 px-5 py-2.5 text-sm font-semibold text-white"
          >
            {cancelling ? 'Cancelling...' : 'Yes, Cancel Quotation'}
          </button>
        </div>
      </div>
    </div>
  </div>
)}

{cancelSuccess && (
  <div className="fixed inset-0 z-[110] flex items-center justify-center bg-slate-900/60 p-4">
    <div className="w-full max-w-md rounded-2xl bg-white p-7 text-center shadow-2xl">
      <div className="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-blue-50 text-blue-700 text-3xl">
        ✓
      </div>

      <h4 className="mt-4 text-lg font-semibold text-slate-800">
        Quotation Cancelled!
      </h4>

      <p className="mt-2 text-sm text-slate-500">
        The quotation has been cancelled successfully.
      </p>

      <button
        type="button"
        onClick={() => setCancelSuccess(false)}
        className="mt-6 rounded-lg bg-blue-700 px-8 py-2.5 text-sm font-semibold text-white"
      >
        OK
      </button>
    </div>
  </div>
)}
    </div>
  );
}
