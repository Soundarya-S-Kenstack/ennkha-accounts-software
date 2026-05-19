import { useState, useEffect } from 'react';
import { useNavigate, useParams, useSearchParams } from 'react-router-dom';
import { ArrowLeft, Save, Search } from 'lucide-react';
import { api } from '../../api/client.js';
import LoadingSpinner from '../../components/LoadingSpinner.jsx';

export default function QuotationForm() {
  const { id } = useParams();
  const [searchParams] = useSearchParams();
  const navigate = useNavigate();
  const isEdit = Boolean(id);

  const [form, setForm] = useState({
    client_id: searchParams.get('client_id') || '',
    service_type: '',
    description: '',
    amount: '',
    tax_percent: 18,
    status: 'draft',
    valid_until: '',
  });
  const [clients, setClients]     = useState([]);
  const [services, setServices]   = useState([]);
  const [clientSearch, setClientSearch] = useState('');
  const [loading, setLoading]     = useState(isEdit);
  const [saving, setSaving]       = useState(false);
  const [error, setError]         = useState('');

  const set = (k,v) => setForm(f => ({...f, [k]:v}));

  const amount     = parseFloat(form.amount) || 0;
  const taxAmount  = (amount * (parseFloat(form.tax_percent)||0)) / 100;
  const total      = amount + taxAmount;

  useEffect(() => {
    Promise.all([
      api.get(`/clients?limit=100${clientSearch ? '&search='+clientSearch : ''}`),
      api.get('/services'),
    ]).then(([c, s]) => {
      setClients(c.data || []);
      setServices(s.data || []);
    });
  }, [clientSearch]);

  useEffect(() => {
    if (!isEdit) return;
    api.get(`/quotations/${id}`).then(r => setForm(prev => ({
      ...prev,
      client_id: r.data.client_id,
      service_type: r.data.service_type || '',
      description: r.data.description || '',
      amount: r.data.amount || '',
      tax_percent: r.data.tax_percent || 18,
      status: r.data.status || 'draft',
      valid_until: r.data.valid_until || '',
    }))).finally(() => setLoading(false));
  }, [id]);

  const handleSubmit = async (e) => {
    e.preventDefault();
    if (!form.client_id) { setError('Please select a client'); return; }
    setSaving(true); setError('');
    try {
      if (isEdit) {
        await api.put(`/quotations/${id}`, form);
        navigate('/quotations');
      } else {
        const res = await api.post('/quotations', form);
        navigate('/quotations');
      }
    } catch(err) {
      setError(err.message);
      setSaving(false);
    }
  };

  if (loading) return <LoadingSpinner text="Loading quotation…" />;

  const selectedClient = clients.find(c => String(c.id) === String(form.client_id));

  return (
    <div className="max-w-3xl">
      <div className="flex items-center gap-4 mb-6">
        <button onClick={() => navigate(-1)} className="btn-ghost py-2 px-3"><ArrowLeft size={16}/> Back</button>
        <div>
          <h2 className="page-title">{isEdit ? 'Edit Quotation' : 'New Quotation'}</h2>
          <p className="page-subtitle">Quotation No will be auto-generated</p>
        </div>
      </div>

      <form onSubmit={handleSubmit} className="space-y-5">
        {error && <div className="p-3 bg-red-50 text-red-700 text-sm rounded-xl border border-red-200">{error}</div>}

        {/* Client Selection */}
        <div className="card space-y-3">
          <h3 className="font-semibold text-secondary border-b border-outline pb-3">Select Client</h3>
          <div className="relative">
            <Search size={14} className="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" />
            <input className="input pl-9 text-sm" placeholder="Search clients…" value={clientSearch} onChange={e => setClientSearch(e.target.value)} />
          </div>
          <select className="input" value={form.client_id} onChange={e => set('client_id', e.target.value)} required>
            <option value="">— Choose client —</option>
            {clients.map(c => <option key={c.id} value={c.id}>{c.name} ({c.client_ref_no})</option>)}
          </select>
          {selectedClient && (
            <div className="bg-primary-50 rounded-xl p-3 text-sm">
              <div className="font-semibold text-secondary">{selectedClient.name}</div>
              <div className="text-xs text-slate-500 font-mono">{selectedClient.client_ref_no} · {selectedClient.pan || 'No PAN'}</div>
            </div>
          )}
        </div>

        {/* Service */}
        <div className="card space-y-3">
          <h3 className="font-semibold text-secondary border-b border-outline pb-3">Service Details</h3>
          <div>
            <label className="label">Service Type</label>
            <select className="input" value={form.service_type} onChange={e => set('service_type', e.target.value)}>
              <option value="">— Select or type custom —</option>
              {Object.entries(
                services.reduce((acc, s) => {
                  if (!acc[s.category]) acc[s.category] = [];
                  acc[s.category].push(s);
                  return acc;
                }, {})
              ).map(([cat, items]) => (
                <optgroup key={cat} label={cat}>
                  {items.map(s => (
                    <option key={s.id} value={s.service_name}
                      onClick={() => { set('service_type', s.service_name); if(!form.amount) set('amount', s.default_price); }}>
                      {s.service_name} (₹{s.default_price})
                    </option>
                  ))}
                </optgroup>
              ))}
            </select>
          </div>
          <div>
            <label className="label">Description</label>
            <textarea className="input resize-none" rows={3} value={form.description} onChange={e => set('description', e.target.value)} placeholder="Service details and scope of work…" />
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
          </div>
        </div>

        {/* Pricing */}
        <div className="card space-y-4">
          <h3 className="font-semibold text-secondary border-b border-outline pb-3">Pricing</h3>
          <div className="grid grid-cols-2 gap-4">
            <div>
              <label className="label">Amount (₹)</label>
              <input className="input" type="number" min="0" step="0.01" value={form.amount} onChange={e => set('amount', e.target.value)} required placeholder="0.00" />
            </div>
            <div>
              <label className="label">GST %</label>
              <select className="input" value={form.tax_percent} onChange={e => set('tax_percent', e.target.value)}>
                <option value={0}>No GST (0%)</option>
                <option value={5}>5%</option>
                <option value={12}>12%</option>
                <option value={18}>18%</option>
                <option value={28}>28%</option>
              </select>
            </div>
          </div>

          {/* Total Summary */}
          <div className="bg-slate-50 rounded-xl p-4 space-y-2 text-sm">
            <div className="flex justify-between"><span className="text-slate-500">Sub Total</span><span>₹{amount.toLocaleString('en-IN', {minimumFractionDigits:2})}</span></div>
            {taxAmount > 0 && (
              <>
                <div className="flex justify-between"><span className="text-slate-500">CGST ({form.tax_percent/2}%)</span><span>₹{(taxAmount/2).toLocaleString('en-IN', {minimumFractionDigits:2})}</span></div>
                <div className="flex justify-between"><span className="text-slate-500">SGST ({form.tax_percent/2}%)</span><span>₹{(taxAmount/2).toLocaleString('en-IN', {minimumFractionDigits:2})}</span></div>
              </>
            )}
            <div className="flex justify-between font-bold text-base border-t border-slate-200 pt-2">
              <span>Total</span><span className="text-primary">₹{total.toLocaleString('en-IN', {minimumFractionDigits:2})}</span>
            </div>
          </div>
        </div>

        <div className="flex gap-3">
          <button type="button" onClick={() => navigate(-1)} className="btn-secondary">Cancel</button>
          <button type="submit" disabled={saving} className="btn-primary">
            <Save size={15}/> {saving ? 'Saving…' : isEdit ? 'Update Quotation' : 'Create Quotation'}
          </button>
        </div>
      </form>
    </div>
  );
}
