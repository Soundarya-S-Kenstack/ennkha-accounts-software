import { useState } from 'react';
import { Link } from 'react-router-dom';
import { Plus, Search, Building2, ExternalLink, Trash2, AlertTriangle } from 'lucide-react';
import { usePaginated } from '../../hooks/useApi.js';
import { useDistrictCodes } from '../../hooks/useDistrictCodes.js';
import { api } from '../../api/client.js';
import DataTable from '../../components/DataTable.jsx';
import Badge from '../../components/Badge.jsx';
import Modal from '../../components/Modal.jsx';

function FranchiseForm({ onSave, onClose }) {
  const districts = useDistrictCodes();

  const uniqueDistricts = [
    ...new Map(
      districts.map(d => [`${d.state_code}-${d.district}`, d])
    ).values()
  ];
  const [form, setForm] = useState({
    franchise_no: '', co_name: '', email_preferred: '',
    district_code: '', alpha_code: '', year_month: '0326',
    bank_account_no: '', account_type: '', ifsc: '', branch: '',
    contact_mobile: '', mobile_for_pay: '', status: 'active',
  });
  const [saving, setSaving] = useState(false);
  const [error, setError]   = useState('');

  const set = (k, v) => setForm(f => ({ ...f, [k]: v }));

  const handleSubmit = async (e) => {
    e.preventDefault();
    setSaving(true);
    setError('');
    try {
      await api.post('/franchises', form);
      onSave();
    } catch (err) {
      setError(err.message);
    } finally {
      setSaving(false);
    }
  };

  return (
    <form onSubmit={handleSubmit} className="space-y-4">
      {error && <div className="p-3 bg-red-50 text-red-700 text-sm rounded-xl border border-red-200">{error}</div>}
      <div className="grid grid-cols-2 gap-3">
        <div>
          <label className="label">Franchise No</label>
          <input className="input" placeholder="001" maxLength={3} value={form.franchise_no} onChange={e => set('franchise_no', e.target.value)} required />
        </div>
        <div>
          <label className="label">Alpha Code</label>
          <input className="input" placeholder="RKA" maxLength={3} value={form.alpha_code} onChange={e => set('alpha_code', e.target.value.toUpperCase())} required />
        </div>
      </div>
      <div>
        <label className="label">Company Name</label>
        <input className="input" placeholder="RK Audit Firm" value={form.co_name} onChange={e => set('co_name', e.target.value)} required />
      </div>
      <div className="grid grid-cols-2 gap-3">
        <div>
          <label className="label">District Code</label>
          <select className="input" value={form.district_code} onChange={e => set('district_code', e.target.value)} required>
            <option value="">Select District</option>
            {uniqueDistricts.map(d => (
              <option key={d.state_code} value={d.state_code}>
                {d.state_code} - {d.district}
              </option>
            ))}
          </select>
        </div>
        <div>
          <label className="label">Year-Month (MMYY)</label>
          <input className="input" placeholder="0326" maxLength={4} value={form.year_month} onChange={e => set('year_month', e.target.value)} required />
        </div>
      </div>
      <div>
        <label className="label">Preferred Email</label>
        <input className="input" type="email" placeholder="franchise@ennkha.com" value={form.email_preferred} onChange={e => set('email_preferred', e.target.value)} />
      </div>
      <div className="border-t border-outline pt-4">
        <p className="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-3">Bank Details (Optional)</p>
        <div className="grid grid-cols-2 gap-3">
          <div>
            <label className="label">Account No</label>
            <input className="input" value={form.bank_account_no} onChange={e => set('bank_account_no', e.target.value)} />
          </div>
          <div>
            <label className="label">Account Type</label>
            <select className="input" value={form.account_type} onChange={e => set('account_type', e.target.value)}>
              <option value="">Select</option>
              <option>Savings</option><option>Current</option>
            </select>
          </div>
          <div>
            <label className="label">IFSC</label>
            <input className="input" value={form.ifsc} onChange={e => set('ifsc', e.target.value.toUpperCase())} />
          </div>
          <div>
            <label className="label">Branch</label>
            <input className="input" value={form.branch} onChange={e => set('branch', e.target.value)} />
          </div>
          <div>
  <label className="label">Contact Mobile</label>
  <input
    className="input"
    type="tel"
    maxLength={15}
    value={form.contact_mobile}
    onChange={e => set('contact_mobile', e.target.value)}
  />
</div>
<div>
  <label className="label">UPI / Mobile</label>
  <input
    className="input"
    value={form.mobile_for_pay}
    onChange={e => set('mobile_for_pay', e.target.value)}
  />
</div>
        </div>
      </div>
      <div className="flex gap-3 pt-2">
        <button type="button" onClick={onClose} className="btn-secondary flex-1 justify-center">Cancel</button>
        <button type="submit" disabled={saving} className="btn-primary flex-1 justify-center">
          {saving ? 'Creating…' : 'Create Franchise'}
        </button>
      </div>
    </form>
  );
}

function DeleteFranchiseAlert({ franchise, onConfirm, onCancel, deleting, error }) {
  return (
    <div className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/40 backdrop-blur-sm">
      <div className="bg-white rounded-2xl shadow-xl w-full max-w-sm">
        <div className="p-6 text-center space-y-4">
          <div className="w-14 h-14 rounded-full bg-red-100 flex items-center justify-center mx-auto">
            <AlertTriangle size={24} className="text-error" />
          </div>
          <div>
            <h3 className="font-semibold text-secondary text-lg">Delete Franchise?</h3>
            <p className="text-sm text-slate-500 mt-1">
              This will permanently remove <span className="font-semibold text-secondary">{franchise.co_name}</span> ({franchise.franchise_code}) and its users. This cannot be undone.
            </p>
            {error && <p className="text-sm text-error mt-2">{error}</p>}
          </div>
          <div className="flex gap-3 pt-2">
            <button onClick={onCancel} disabled={deleting} className="btn-secondary flex-1">Cancel</button>
            <button onClick={onConfirm} disabled={deleting} className="flex-1 btn-primary !bg-error hover:!bg-red-700">
              {deleting ? 'Deleting…' : 'Yes, Delete'}
            </button>
          </div>
        </div>
      </div>
    </div>
  );
}

export default function Franchises() {
  const [search, setSearch] = useState('');
  const [status, setStatus] = useState('');
  const [modal, setModal]   = useState(false);
  const [deleteTarget, setDeleteTarget] = useState(null);
  const [deleting, setDeleting] = useState(false);
  const [deleteError, setDeleteError] = useState('');

  const { data, meta, loading, page, setPage, refetch } = usePaginated(
    '/franchises', { search, status }
  );

  const handleDelete = async () => {
    setDeleting(true);
    setDeleteError('');
    try {
      await api.delete(`/franchises/${deleteTarget.id}`);
      setDeleteTarget(null);
      refetch();
    } catch (err) {
      setDeleteError(err.message);
    } finally {
      setDeleting(false);
    }
  };

  const columns = [
    { key: 'franchise_code', label: 'Franchise Code', render: v => <span className="font-mono text-xs bg-slate-100 px-2 py-1 rounded">{v}</span> },
    { key: 'co_name', label: 'Company Name', render: (v, row) => (
      <div>
        <div className="font-medium text-secondary">{v}</div>
        <div className="text-xs text-slate-400">{row.email_preferred}</div>
      </div>
    )},
    { key: 'alpha_code', label: 'Code' },
    { key: 'client_count', label: 'Clients' },
    { key: 'total_revenue', label: 'Revenue', render: v => <span className="font-semibold text-emerald-700">₹{Number(v||0).toLocaleString('en-IN')}</span> },
    { key: 'status', label: 'Status', render: v => <Badge value={v} /> },
    { key: 'id', label: '', render: (_, row) => (
      <div className="flex items-center gap-1 justify-end">
        <Link to={`/super/franchises/${row.id}`} className="btn-ghost text-xs py-1.5 px-3">
          <ExternalLink size={13} /> View
        </Link>
        <button
          onClick={() => { setDeleteTarget(row); setDeleteError(''); }}
          className="w-8 h-8 flex items-center justify-center rounded-lg hover:bg-red-50 text-slate-400 hover:text-error transition-colors"
          title="Delete franchise"
        >
          <Trash2 size={15} />
        </button>
      </div>
    )},
  ];

  return (
    <div className="space-y-5">
      <div className="page-header">
        <div>
          <h2 className="page-title">Franchise Management</h2>
          <p className="page-subtitle">Manage all EnnKha franchise branches</p>
        </div>
        <button onClick={() => setModal(true)} className="btn-primary">
          <Plus size={16} /> Add Franchise
        </button>
      </div>

      <div className="flex gap-3">
        <div className="relative flex-1 max-w-sm">
          <Search size={16} className="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" />
          <input className="input pl-9" placeholder="Search by name, code…" value={search} onChange={e => setSearch(e.target.value)} />
        </div>
        <select className="input w-40" value={status} onChange={e => setStatus(e.target.value)}>
          <option value="">All Status</option>
          <option value="active">Active</option>
          <option value="inactive">Inactive</option>
        </select>
      </div>

      <DataTable
        columns={columns}
        data={data}
        loading={loading}
        pagination={meta}
        onPageChange={setPage}
        emptyMessage="No franchises found"
      />

      <Modal open={modal} onClose={() => setModal(false)} title="Add New Franchise" size="lg">
        <FranchiseForm onSave={() => { setModal(false); refetch(); }} onClose={() => setModal(false)} />
      </Modal>

      {deleteTarget && (
        <DeleteFranchiseAlert
          franchise={deleteTarget}
          onConfirm={handleDelete}
          onCancel={() => setDeleteTarget(null)}
          deleting={deleting}
          error={deleteError}
        />
      )}
    </div>
  );
}
