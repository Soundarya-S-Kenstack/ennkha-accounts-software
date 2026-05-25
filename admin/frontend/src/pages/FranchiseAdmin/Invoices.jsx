import { useState } from 'react';
import { Link } from 'react-router-dom';
import { Plus, AlertTriangle, Search } from 'lucide-react';
import { usePaginated } from '../../hooks/useApi.js';
import { api } from '../../api/client.js';
import DataTable from '../../components/DataTable.jsx';
import Badge from '../../components/Badge.jsx';
import Modal from '../../components/Modal.jsx';
import DocActions from '../../components/DocActions.jsx';

const fmt = n => '₹' + Number(n||0).toLocaleString('en-IN');
const PAYMENT_STATUSES = ['','unpaid','partial','paid'];

function PaymentModal({ invoice, onClose, onSave }) {
  const [method, setMethod] = useState('Cash');
  const [full, setFull]     = useState(true);
  const [saving, setSaving] = useState(false);

  const handleSave = async () => {
    setSaving(true);
    try {
      await api.post(`/invoices/${invoice.id}/pay`, { payment_method: method, full_payment: full });
      onSave();
    } catch(e) { alert(e.message); }
    finally { setSaving(false); }
  };

  return (
    <div className="space-y-4">
      <div className="bg-primary-50 rounded-xl p-4 text-sm">
        <div className="font-semibold">{invoice.invoice_no}</div>
        <div className="text-slate-500">{invoice.client_name}</div>
        <div className="font-bold text-primary text-lg mt-1">{fmt(invoice.total_amount)}</div>
      </div>
      <div>
        <label className="label">Payment Method</label>
        <select className="input" value={method} onChange={e => setMethod(e.target.value)}>
          <option>Cash</option><option>UPI</option><option>Bank Transfer</option><option>Cheque</option><option>Online</option>
        </select>
      </div>
      <div>
        <label className="label">Payment Type</label>
        <div className="flex gap-4">
          <label className="flex items-center gap-2 text-sm cursor-pointer">
            <input type="radio" checked={full} onChange={() => setFull(true)} className="accent-primary" />
            <span>Full Payment</span>
          </label>
          <label className="flex items-center gap-2 text-sm cursor-pointer">
            <input type="radio" checked={!full} onChange={() => setFull(false)} className="accent-primary" />
            <span>Partial Payment</span>
          </label>
        </div>
      </div>
      <div className="flex gap-3 pt-2">
        <button onClick={onClose} className="btn-secondary flex-1 justify-center">Cancel</button>
        <button onClick={handleSave} disabled={saving} className="btn-primary flex-1 justify-center">
          {saving ? 'Recording…' : 'Record Payment'}
        </button>
      </div>
    </div>
  );
}

export default function Invoices() {
  const [payStatus, setPayStatus] = useState('');
  const [search, setSearch] = useState('');
  const [payModal, setPayModal]   = useState(null);
  const { data, meta, loading, setPage, refetch } = usePaginated('/invoices', {
    ...(payStatus ? { payment_status: payStatus } : {}),
    ...(search ? { search } : {}),
  });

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
    { key: 'service_type', label: 'Service', render: v => v || '—' },
    { key: 'total_amount', label: 'Amount', render: v => <span className="font-semibold">{fmt(v)}</span> },
    { key: 'payment_status', label: 'Status', render: (v, row) => (
      <div className="flex flex-col gap-1">
        <Badge value={v} />
        {row.is_overdue == 1 && <span className="badge-error">Overdue</span>}
      </div>
    )},
    { key: 'due_date', label: 'Due', render: v => v ? new Date(v).toLocaleDateString('en-IN') : '—' },
    {
      key: 'id', label: 'Actions',
      render: (id, row) => (
        <DocActions path={`/invoices/${id}/pdf`} filename={`${row.invoice_no}.pdf`}>
          {row.payment_status !== 'paid' && (
            <>
              <div className="w-px h-4 bg-slate-200 mx-0.5" />
              <Link to={`/invoices/${id}/edit`} className="btn-ghost text-xs py-1 px-2">Edit</Link>
              <button onClick={() => setPayModal(row)} className="btn-ghost text-xs py-1 px-2 text-emerald-600 hover:bg-emerald-50">Pay</button>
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

      {payModal && (
        <Modal open title={`Record Payment — ${payModal.invoice_no}`} onClose={() => setPayModal(null)}>
          <PaymentModal
            invoice={payModal}
            onClose={() => setPayModal(null)}
            onSave={() => { setPayModal(null); refetch(); }}
          />
        </Modal>
      )}
    </div>
  );
}
