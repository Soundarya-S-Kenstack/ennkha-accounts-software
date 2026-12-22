import { useState, useEffect } from 'react';
import { useNavigate, useParams, useSearchParams } from 'react-router-dom';
import { ArrowLeft, Save, Search } from 'lucide-react';
import { api } from '../../api/client.js';
import LoadingSpinner from '../../components/LoadingSpinner.jsx';
import BillingServiceItems, {
  buildBillingPayload,
  emptyServiceItem,
  normalizeServiceItems,
} from '../../components/BillingServiceItems.jsx';

const DEFAULT_TERMS = 'Payment is due by the stated due date. Services once delivered are non-refundable unless agreed in writing. Taxes are charged as applicable.';

export default function InvoiceForm() {
  const { id } = useParams();
  const [searchParams] = useSearchParams();
  const navigate = useNavigate();
  const isEdit = Boolean(id);

  const [form, setForm] = useState({
    client_id: searchParams.get('client_id') || '',
    service_items: [emptyServiceItem()],
    terms_conditions: DEFAULT_TERMS,
    discount_amount: '',
    payment_method: '',
    due_date: new Date(Date.now() + 30 * 24 * 60 * 60 * 1000).toISOString().split('T')[0],
  });

const [clients, setClients] = useState([]);
const [services, setServices] = useState([]);
const [clientSearch, setClientSearch] = useState('');
const [clientQuery, setClientQuery] = useState('');
const [showClientResults, setShowClientResults] = useState(false);
const [clientsLoading, setClientsLoading] = useState(false);
  const [debouncedClientSearch, setDebouncedClientSearch] = useState('');

  const [loading, setLoading] = useState(isEdit);
  const [saving, setSaving] = useState(false);
  const [error, setError] = useState('');

  const set = (k, v) => setForm(f => ({ ...f, [k]: v }));

  useEffect(() => {
    const timer = setTimeout(() => setDebouncedClientSearch(clientSearch.trim()), 250);
    return () => clearTimeout(timer);
  }, [clientSearch]);

  useEffect(() => {
    api.get('/services').then(s => setServices(s.data || []));
  }, []);

  useEffect(() => {
  let active = true;

  setClientsLoading(true);

  const params = new URLSearchParams({ limit: '100' });

  if (clientQuery.trim()) {
    params.set('search', clientQuery.trim());
  }

  api.get(`/clients?${params}`)
    .then(r => {
      if (active) {
        setClients(r.data || []);
      }
    })
    .catch(err => console.error('Client search failed:', err))
    .finally(() => {
      if (active) {
        setClientsLoading(false);
      }
    });

  return () => {
    active = false;
  };
}, [clientQuery]);

  useEffect(() => {
    if (!isEdit) return;
    api.get(`/invoices/${id}`).then(r => setForm(prev => ({
      ...prev,
      client_id: r.data.client_id,
      service_items: normalizeServiceItems(r.data),
      terms_conditions: r.data.terms_conditions || '',
      discount_amount: r.data.discount_amount || '',
      payment_method: r.data.payment_method || '',
      due_date: r.data.due_date || prev.due_date,
    }))).finally(() => setLoading(false));
  }, [id, isEdit]);

  useEffect(() => {
    if (!form.client_id) return;
    const exists = clients.some(c => String(c.id) === String(form.client_id));
    if (exists) return;
    api.get(`/clients/${form.client_id}`).then(r => {
      if (r?.data) {
        setClients(prev => [r.data, ...prev.filter(c => String(c.id) !== String(r.data.id))]);
      }
    }).catch(() => {});
  }, [form.client_id, clients]);

  const handleSubmit = async (e) => {
    e.preventDefault();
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
        await api.put(`/invoices/${id}`, payload);
      } else {
        await api.post('/invoices', payload);
      }
      navigate('/invoices');
    } catch (err) {
      setError(err.message);
      setSaving(false);
    }
  };

  if (loading) return <LoadingSpinner text="Loading invoice..." />;

  const selectedClient = clients.find(c => String(c.id) === String(form.client_id));
  const clientOptions = selectedClient
    ? [selectedClient, ...clients.filter(c => String(c.id) !== String(selectedClient.id))]
    : clients;

  return (
    <div className="max-w-5xl">
      <div className="mb-6 flex items-center gap-4">
        <button onClick={() => navigate(-1)} className="btn-ghost px-3 py-2"><ArrowLeft size={16} /> Back</button>
        <div>
          <h2 className="page-title">{isEdit ? 'Edit Invoice' : 'New Invoice'}</h2>
          <p className="page-subtitle">Invoice No will be auto-generated</p>
        </div>
      </div>

      <form onSubmit={handleSubmit} className="space-y-5">
        {error && <div className="rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700">{error}</div>}

        <div className="card space-y-3">
  <h3 className="border-b border-outline pb-3 font-semibold text-secondary">
    Client
  </h3>

  <div className="relative">
    <Search size={14} className="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" />

    <input
      className="input pl-9 text-sm"
      placeholder="Search clients..."
      value={clientSearch}
      onFocus={() => setShowClientResults(true)}
      onChange={e => {
        setClientSearch(e.target.value);
        setClientQuery(e.target.value);
        set('client_id', '');
        setShowClientResults(true);
      }}
    />
  </div>

  {clientsLoading && (
    <p className="text-xs text-slate-500">Searching clients...</p>
  )}

  {showClientResults && clientQuery.trim() && !clientsLoading && (
    <div className="rounded-lg border border-outline divide-y divide-outline max-h-48 overflow-y-auto">
      {clients.length > 0 ? (
        clients.map(c => (
          <button
            key={c.id}
            type="button"
            className="w-full text-left px-3 py-2 hover:bg-primary-50 text-sm"
            onClick={() => {
              set('client_id', c.id);
              setClientSearch(`${c.name} (${c.client_ref_no})`);
              setClientQuery('');
              setShowClientResults(false);
            }}
          >
            <div className="font-semibold text-secondary">{c.name}</div>
            <div className="text-xs text-slate-500">
              {c.client_ref_no} | {c.mobile || 'No mobile'}
            </div>
          </button>
        ))
      ) : (
        <p className="p-3 text-sm text-slate-500">No clients found.</p>
      )}
    </div>
  )}

  {selectedClient && (
    <div className="rounded-lg bg-primary-50 p-3 text-sm">
      <div className="font-semibold text-secondary">
        {selectedClient.name}
      </div>
      <div className="font-mono text-xs text-slate-500">
        {selectedClient.client_ref_no} |
        PAN: {selectedClient.pan || '-'} |
        GST: {selectedClient.gst || '-'}
      </div>
    </div>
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
          <h3 className="border-b border-outline pb-3 font-semibold text-secondary">Invoice Details</h3>
          <div className="grid gap-4 sm:grid-cols-2">
            <div>
              <label className="label">Due Date</label>
              <input className="input" type="date" value={form.due_date} onChange={e => set('due_date', e.target.value)} />
            </div>
            <div>
              <label className="label">Payment Method</label>
              <select className="input" value={form.payment_method} onChange={e => set('payment_method', e.target.value)}>
                <option value="">Not specified</option>
                <option>Cash</option>
                <option>UPI</option>
                <option>Bank Transfer</option>
                <option>Cheque</option>
                <option>Online</option>
              </select>
            </div>
          </div>
          <div>
            <label className="label">Terms & Conditions</label>
            <textarea className="input resize-none" rows={4} value={form.terms_conditions} onChange={e => set('terms_conditions', e.target.value)} placeholder="Terms shown on this invoice PDF" />
          </div>
        </div>

        <div className="flex gap-3">
          <button type="button" onClick={() => navigate(-1)} className="btn-secondary">Cancel</button>
          <button type="submit" disabled={saving} className="btn-primary">
            <Save size={15} /> {saving ? 'Saving...' : isEdit ? 'Update Invoice' : 'Create Invoice'}
          </button>
        </div>
      </form>
    </div>
  );
}
