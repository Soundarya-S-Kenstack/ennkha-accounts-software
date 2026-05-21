import { useState, useEffect } from 'react';
import { useNavigate, useParams } from 'react-router-dom';
import { ArrowLeft, Save, Search } from 'lucide-react';
import { api } from '../../api/client.js';
import LoadingSpinner from '../../components/LoadingSpinner.jsx';
import BillingServiceItems, {
  buildBillingPayload,
  emptyServiceItem,
  normalizeServiceItems,
} from '../../components/BillingServiceItems.jsx';

const DEFAULT_TERMS = 'This quotation is valid until the selected validity date. Prices are subject to change after expiry. GST extra as applicable.';

export default function SuperQuotationForm() {
  const { id } = useParams();
  const navigate = useNavigate();
  const isEdit = Boolean(id);

  const [form, setForm] = useState({
    franchise_id: '',
    client_id: '',
    service_items: [emptyServiceItem()],
    terms_conditions: DEFAULT_TERMS,
    discount_amount: '',
    status: 'draft',
    valid_until: '',
  });

  const [franchises, setFranchises] = useState([]);
  const [clients, setClients] = useState([]);
  const [services, setServices] = useState([]);
  const [clientSearch, setClientSearch] = useState('');
  const [loading, setLoading] = useState(isEdit);
  const [saving, setSaving] = useState(false);
  const [error, setError] = useState('');

  const set = (k, v) => setForm(f => ({ ...f, [k]: v }));

  useEffect(() => {
    Promise.all([api.get('/franchises/all'), api.get('/services')]).then(([f, s]) => {
      setFranchises(f.data ?? f ?? []);
      setServices(s.data ?? []);
    });
  }, []);

  useEffect(() => {
    if (!form.franchise_id) { setClients([]); return; }
    api.get(`/clients?limit=100&franchise_id=${form.franchise_id}${clientSearch ? '&search=' + clientSearch : ''}`)
      .then(r => setClients(r.data ?? []));
  }, [form.franchise_id, clientSearch]);

  useEffect(() => {
    if (!isEdit) return;
    api.get(`/quotations/${id}`).then(r => {
      const d = r.data;
      setForm(prev => ({
        ...prev,
        franchise_id: d.franchise_id || '',
        client_id: d.client_id || '',
        service_items: normalizeServiceItems(d),
        terms_conditions: d.terms_conditions || '',
        discount_amount: d.discount_amount || '',
        status: d.status || 'draft',
        valid_until: d.valid_until || '',
      }));
    }).finally(() => setLoading(false));
  }, [id, isEdit]);

  const handleSubmit = async (e) => {
    e.preventDefault();
    if (!form.franchise_id) { setError('Please select a franchise'); return; }
    if (!form.client_id) { setError('Please select a client'); return; }

    const payload = buildBillingPayload(form);
    if (!payload.service_items.some(item => item.service_name && item.rate > 0)) {
      setError('Please add at least one service with a rate');
      return;
    }

    setSaving(true);
    setError('');
    try {
      if (isEdit) {
        await api.put(`/quotations/${id}`, payload);
      } else {
        await api.post('/quotations', payload);
      }
      navigate('/super/quotations');
    } catch (err) {
      setError(err.message);
      setSaving(false);
    }
  };

  if (loading) return <LoadingSpinner text="Loading quotation..." />;

  const selectedClient = clients.find(c => String(c.id) === String(form.client_id));

  return (
    <div className="max-w-5xl">
      <div className="mb-6 flex items-center gap-4">
        <button onClick={() => navigate(-1)} className="btn-ghost px-3 py-2">
          <ArrowLeft size={16} /> Back
        </button>
        <div>
          <h2 className="page-title">{isEdit ? 'Edit Quotation' : 'New Quotation'}</h2>
          <p className="page-subtitle">Quotation No will be auto-generated per franchise</p>
        </div>
      </div>

      <form onSubmit={handleSubmit} className="space-y-5">
        {error && <div className="rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700">{error}</div>}

        <div className="card space-y-3">
          <h3 className="border-b border-outline pb-3 font-semibold text-secondary">Franchise</h3>
          <select
            className="input"
            value={form.franchise_id}
            onChange={e => { set('franchise_id', e.target.value); set('client_id', ''); }}
            required
            disabled={isEdit}
          >
            <option value="">Select franchise</option>
            {franchises.map(f => <option key={f.id} value={f.id}>{f.co_name} ({f.alpha_code})</option>)}
          </select>
          {isEdit && <p className="text-xs text-slate-400">Franchise cannot be changed when editing.</p>}
        </div>

        <div className="card space-y-3">
          <h3 className="border-b border-outline pb-3 font-semibold text-secondary">Client</h3>
          {!form.franchise_id ? (
            <p className="text-sm text-slate-400">Select a franchise first to load its clients.</p>
          ) : (
            <>
              <div className="relative">
                <Search size={14} className="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" />
                <input className="input pl-9 text-sm" placeholder="Search clients..." value={clientSearch} onChange={e => setClientSearch(e.target.value)} />
              </div>
              <select className="input" value={form.client_id} onChange={e => set('client_id', e.target.value)} required>
                <option value="">Choose client</option>
                {clients.map(c => <option key={c.id} value={c.id}>{c.name} ({c.client_ref_no})</option>)}
              </select>
              {selectedClient && (
                <div className="rounded-lg bg-primary-50 p-3 text-sm">
                  <div className="font-semibold text-secondary">{selectedClient.name}</div>
                  <div className="font-mono text-xs text-slate-500">{selectedClient.client_ref_no} | {selectedClient.pan || 'No PAN'}</div>
                </div>
              )}
            </>
          )}
        </div>

        <BillingServiceItems
          items={form.service_items}
          onChange={items => set('service_items', items)}
          services={services}
          discountAmount={form.discount_amount}
          onDiscountChange={value => set('discount_amount', value)}
        />

        <div className="card space-y-4">
          <h3 className="border-b border-outline pb-3 font-semibold text-secondary">Quotation Details</h3>
          <div className="grid gap-4 sm:grid-cols-2">
            <div>
              <label className="label">Valid Until</label>
              <input className="input" type="date" value={form.valid_until} onChange={e => set('valid_until', e.target.value)} min={new Date().toISOString().split('T')[0]} />
            </div>
            <div>
              <label className="label">Status</label>
              <select className="input" value={form.status} onChange={e => set('status', e.target.value)}>
                <option value="draft">Draft</option>
                <option value="sent">Sent</option>
                <option value="accepted">Accepted</option>
                <option value="rejected">Rejected</option>
              </select>
            </div>
          </div>
          <div>
            <label className="label">Terms & Conditions</label>
            <textarea className="input resize-none" rows={4} value={form.terms_conditions} onChange={e => set('terms_conditions', e.target.value)} placeholder="Terms shown on this quotation PDF" />
          </div>
        </div>

        <div className="flex gap-3">
          <button type="button" onClick={() => navigate(-1)} className="btn-secondary">Cancel</button>
          <button type="submit" disabled={saving} className="btn-primary">
            <Save size={15} /> {saving ? 'Saving...' : isEdit ? 'Update Quotation' : 'Create Quotation'}
          </button>
        </div>
      </form>
    </div>
  );
}
