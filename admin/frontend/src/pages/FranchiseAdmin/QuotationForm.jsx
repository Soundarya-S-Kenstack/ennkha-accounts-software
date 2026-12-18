import { useState, useEffect } from 'react';
import { useNavigate, useParams, useSearchParams } from 'react-router-dom';
import { ArrowLeft, Save } from 'lucide-react';
import { api } from '../../api/client.js';
import LoadingSpinner from '../../components/LoadingSpinner.jsx';
import BillingServiceItems, {
  buildBillingPayload,
  emptyServiceItem,
  normalizeServiceItems,
} from '../../components/BillingServiceItems.jsx';
import QuotationClientPicker, { emptyDraftClient } from '../../components/QuotationClientPicker.jsx';
import { serializeGstins, normalizeGstins } from '../../components/GstinFields.jsx';
import { validateClient, currentFinancialYear, financialYearOptions } from '../../utils/validators.js';

const DEFAULT_TERMS = 'This quotation is valid until the selected validity date. Prices are subject to change after expiry. GST extra as applicable.';

export default function QuotationForm() {
  const { id } = useParams();
  const [searchParams] = useSearchParams();
  const navigate = useNavigate();
  const isEdit = Boolean(id);

  const [form, setForm] = useState({
    client_id: searchParams.get('client_id') || '',
    service_items: [emptyServiceItem()],
    terms_conditions: DEFAULT_TERMS,
    discount_amount: '',
    status: 'draft',
    valid_until: '',
    financial_year: currentFinancialYear(),
  });
  const [clientMode, setClientMode] = useState('existing');
  const [draftClient, setDraftClient] = useState(emptyDraftClient());
  const [clients, setClients] = useState([]);
  const [services, setServices] = useState([]);
  const [clientSearch, setClientSearch] = useState('');
  const [debouncedClientSearch, setDebouncedClientSearch] = useState('');
  const [clientsLoading, setClientsLoading] = useState(false);
  const [loading, setLoading] = useState(isEdit);
  const [saving, setSaving] = useState(false);
  const [error, setError] = useState('');
  const [errors, setErrors] = useState({});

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
    api.get(`/clients?limit=100${debouncedClientSearch ? '&search=' + encodeURIComponent(debouncedClientSearch) : ''}`)
      .then(c => {
        if (active) setClients(c.data || []);
      })
      .finally(() => {
        if (active) setClientsLoading(false);
      });
    return () => { active = false; };
  }, [debouncedClientSearch]);

  useEffect(() => {
    if (!isEdit) return;
    api.get(`/quotations/${id}`).then(r => {
      const d = r.data;
      setForm(prev => ({
        ...prev,
        client_id: d.client_id || '',
        service_items: normalizeServiceItems(d),
        terms_conditions: d.terms_conditions || '',
        discount_amount: d.discount_amount || '',
        status: d.status || 'draft',
        valid_until: d.valid_until || '',
        financial_year: d.financial_year || currentFinancialYear(),
      }));
      // A quotation raised for an unsaved client keeps editing those details
      if (!d.client_id && d.draft_client) {
        setClientMode('new');
        setDraftClient({ ...emptyDraftClient(), ...d.draft_client, gstins: normalizeGstins(d.draft_client) });
      }
    }).finally(() => setLoading(false));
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

    const isNew = clientMode === 'new';
    if (!isNew && !form.client_id) { setError('Please select a client'); return; }

    if (isNew) {
      const found = validateClient(draftClient);
      setErrors(found);
      if (Object.keys(found).length) {
        setError('Please correct the highlighted client fields.');
        return;
      }
    } else {
      setErrors({});
    }

    const payload = buildBillingPayload(form);
    if (!payload.service_items.some(item => item.service_name && item.rate > 0)) {
      setError('Please add at least one service with a rate');
      return;
    }

    if (isNew) {
      payload.client_id = null;
      payload.draft_client = { ...draftClient, gstins: serializeGstins(draftClient.gstins) };
    } else {
      payload.draft_client = null;
    }

    setSaving(true);
    setError('');
    try {
      if (isEdit) {
        await api.put(`/quotations/${id}`, payload);
      } else {
        await api.post('/quotations', payload);
      }
      navigate('/quotations');
    } catch (err) {
      setError(err.message);
      setSaving(false);
    }
  };

  if (loading) return <LoadingSpinner text="Loading quotation..." />;

  const selectedClient = clients.find(c => String(c.id) === String(form.client_id));
  const clientOptions = selectedClient
    ? [selectedClient, ...clients.filter(c => String(c.id) !== String(selectedClient.id))]
    : clients;

  return (
    <div className="max-w-5xl">
      <div className="mb-6 flex items-center gap-4">
        <button onClick={() => navigate(-1)} className="btn-ghost px-3 py-2"><ArrowLeft size={16} /> Back</button>
        <div>
          <h2 className="page-title">{isEdit ? 'Edit Quotation' : 'New Quotation'}</h2>
          <p className="page-subtitle">Quotation No will be auto-generated</p>
        </div>
      </div>

      <form onSubmit={handleSubmit} className="space-y-5">
        {error && <div className="rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700">{error}</div>}

        <QuotationClientPicker
          mode={clientMode}
          onModeChange={setClientMode}
          clientId={form.client_id}
          onClientIdChange={v => set('client_id', v)}
          clients={clientOptions}
          clientSearch={clientSearch}
          onClientSearchChange={setClientSearch}
          clientsLoading={clientsLoading}
          draft={draftClient}
          onDraftChange={setDraftClient}
          errors={errors}
        />

        <BillingServiceItems
          items={form.service_items}
          onChange={items => set('service_items', items)}
          services={services}
          discountAmount={form.discount_amount}
          onDiscountChange={value => set('discount_amount', value)}
        />

        <div className="card space-y-4">
          <h3 className="border-b border-outline pb-3 font-semibold text-secondary">Quotation Details</h3>
          <div className="grid gap-4 sm:grid-cols-3">
            <div>
              <label className="label">Financial Year</label>
              <select className="input" value={form.financial_year} onChange={e => set('financial_year', e.target.value)}>
                {financialYearOptions().map(fy => <option key={fy} value={fy}>{fy}</option>)}
              </select>
              <p className="mt-1 text-xs text-slate-400">Shown on the quotation PDF</p>
            </div>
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
              {clientMode === 'new' && form.status === 'accepted' && (
                <p className="mt-1 text-xs text-amber-600">Accepting will save this client to Client Master.</p>
              )}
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
