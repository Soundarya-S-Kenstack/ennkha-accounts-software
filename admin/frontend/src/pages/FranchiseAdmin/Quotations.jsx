import { useState } from 'react';
import { Link } from 'react-router-dom';
import { Plus, RotateCcw, Search } from 'lucide-react';
import { usePaginated } from '../../hooks/useApi.js';
import { api } from '../../api/client.js';
import DataTable from '../../components/DataTable.jsx';
import DocActions from '../../components/DocActions.jsx';
import InlineStatusSelect from '../../components/InlineStatusSelect.jsx';

const fmt = n => '\u20B9' + Number(n || 0).toLocaleString('en-IN');

const fmtDate = value => {
  if (!value) return '\u2014';

  const date = new Date(value);

  return Number.isNaN(date.getTime())
    ? '\u2014'
    : date.toLocaleDateString('en-IN');
};

const STATUS_OPTIONS = ['', 'draft', 'sent', 'accepted', 'rejected', 'converted', 'cancelled'];

const EDITABLE_STATUS_OPTIONS = [
  { value: 'draft',    label: 'Draft' },
  { value: 'sent',     label: 'Sent' },
  { value: 'accepted', label: 'Accepted' },
  { value: 'rejected', label: 'Rejected' },
];

export default function Quotations() {
  const [status, setStatus] = useState('');
  const [search, setSearch] = useState('');
  const [converting, setConverting] = useState(null);
  const [cancelTarget, setCancelTarget] = useState(null);
const [cancelling, setCancelling] = useState(false);
const [cancelSuccess, setCancelSuccess] = useState(false);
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
      render: v => <span className="font-mono text-xs text-primary">{v}</span>
    },
    {
      key: 'client_name', label: 'Client',
      render: (v, row) => (
        <div>
          <div className="font-medium">{v}</div>
          {row.is_draft_client ? (
            <span className="mt-0.5 inline-block rounded bg-amber-50 px-1.5 py-0.5 text-[10px] font-semibold text-amber-600">
              Not yet in Client Master
            </span>
          ) : (
            <div className="text-xs text-slate-400 font-mono">{row.client_ref_no}</div>
          )}
        </div>
      )
    },
    { key: 'total_amount', label: 'Amount', render: v => <span className="font-semibold">{fmt(v)}</span> },
    {
      key: 'status', label: 'Status',
      render: (v, row) => (
        <InlineStatusSelect
          value={v}
          options={EDITABLE_STATUS_OPTIONS}
          disabled={v === 'converted'}
          onSave={next => handleStatusChange(row.id, next)}
        />
      ),
    },
   { key: 'valid_until', label: 'Valid Until', render: v => fmtDate(v) },
{ key: 'created_at', label: 'Created', render: v => fmtDate(v) },
    {
      key: 'id', label: 'Actions',

render: (id, row) => (
  <DocActions path={`/quotations/${id}/pdf`} filename={`${row.quotation_no}.pdf`}>
    {!['converted', 'rejected', 'cancelled'].includes(row.status) && (
      <>
        <div className="w-px h-4 bg-slate-200 mx-0.5" />

        <Link to={`/quotations/${id}/edit`} className="btn-ghost text-xs py-1 px-2">
          Edit
        </Link>

      <button
  onClick={() => setCancelTarget(row)}
  className="btn-ghost text-xs py-1 px-2 text-red-600 hover:bg-red-50"
>
  Cancel
</button>
      </>
    )}

    {['accepted', 'sent', 'draft'].includes(row.status) && (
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


{cancelTarget && (
  <div className="fixed inset-0 z-[100] flex items-center justify-center bg-slate-900/60 p-4">
    <div className="w-full max-w-lg overflow-hidden rounded-2xl bg-white shadow-2xl">

      <div className="bg-gradient-to-r from-blue-700 to-blue-600 px-7 py-5">
        <h3 className="text-xl font-bold text-white">
          Cancel Quotation
        </h3>
        <p className="mt-1 text-sm text-blue-100">
          EnnKha Admin Portal
        </p>
      </div>

      <div className="px-7 py-7">
        <div className="flex items-start gap-4">
          <div className="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-blue-50 text-blue-700 text-2xl font-bold">
            ?
          </div>

          <div>
            <h4 className="text-lg font-semibold text-slate-800">
              Are you sure?
            </h4>

            <p className="mt-2 text-sm leading-6 text-slate-600">
              Do you want to cancel quotation{' '}
              <strong className="text-slate-900">
                {cancelTarget.quotation_no}
              </strong>?
              This action will mark the quotation as cancelled.
            </p>
          </div>
        </div>

        <div className="mt-8 flex justify-end gap-3 border-t border-slate-100 pt-5">
          <button
            type="button"
            onClick={() => setCancelTarget(null)}
            disabled={cancelling}
            className="rounded-lg border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50 disabled:opacity-50"
          >
            Keep Quotation
          </button>

          <button
            type="button"
            onClick={handleCancel}
            disabled={cancelling}
            className="rounded-lg bg-blue-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-800 disabled:opacity-50"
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
    <div className="w-full max-w-md overflow-hidden rounded-2xl bg-white shadow-2xl">

      <div className="bg-gradient-to-r from-blue-700 to-blue-600 px-7 py-5">
        <h3 className="text-xl font-bold text-white">
          EnnKha Admin Portal
        </h3>
        <p className="mt-1 text-sm text-blue-100">
          Quotation Management
        </p>
      </div>

      <div className="px-7 py-7 text-center">
        <div className="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-blue-50 text-blue-700 text-3xl">
          {"\u2713"}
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
          className="mt-6 rounded-lg bg-blue-700 px-8 py-2.5 text-sm font-semibold text-white hover:bg-blue-800"
        >
          OK
        </button>
      </div>

    </div>
  </div>
)}


    </div>
  );
}
