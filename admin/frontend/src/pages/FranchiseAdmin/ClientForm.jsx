import { useState, useEffect } from 'react';
import { Link, useNavigate, useParams } from 'react-router-dom';
import { ArrowLeft, Save, Search } from 'lucide-react';
import { api } from '../../api/client.js';
import LoadingSpinner from '../../components/LoadingSpinner.jsx';

const ORG_TYPES = ['Individual','HUF','Firm','BOI','AOP','Trust','Society','LLP','Company'];
const STATES = ['Andhra Pradesh','Arunachal Pradesh','Assam','Bihar','Chhattisgarh','Goa','Gujarat','Haryana','Himachal Pradesh','Jharkhand','Karnataka','Kerala','Madhya Pradesh','Maharashtra','Manipur','Meghalaya','Mizoram','Nagaland','Odisha','Punjab','Rajasthan','Sikkim','Tamil Nadu','Telangana','Tripura','Uttar Pradesh','Uttarakhand','West Bengal','Delhi','Jammu & Kashmir','Ladakh','Puducherry','Chandigarh','Andaman & Nicobar Islands','Dadra & Nagar Haveli','Daman & Diu','Lakshadweep'];

function Field({ label, children }) {
  return (
    <div>
      <label className="label">{label}</label>
      {children}
    </div>
  );
}

export default function ClientForm() {
  const { id } = useParams();
  const navigate = useNavigate();
  const isEdit = Boolean(id);

  const [form, setForm] = useState({
    name: '', type_of_org: 'Individual', date_of_birth: '',
    pan: '', aadhaar: '', tan: '', gst: '',
    address_line1: '', address_line2: '', address_line3: '',
    district: '', state: 'Tamil Nadu', country: 'India', pin_code: '',
    mobile: '', email: '', it_password: '', reference_note: '',
  });
  const [loading, setLoading] = useState(isEdit);
  const [saving, setSaving]   = useState(false);
  const [error, setError]     = useState('');
  const [existingSearch, setExistingSearch] = useState('');
  const [existingClients, setExistingClients] = useState([]);
  const [existingLoading, setExistingLoading] = useState(false);

  const set = (k, v) => setForm(f => ({ ...f, [k]: v }));

  useEffect(() => {
    if (!isEdit) return;
    api.get(`/clients/${id}`).then(r => { if (r?.data) setForm(prev => ({ ...prev, ...r.data })); }).finally(() => setLoading(false));
  }, [id]);

  useEffect(() => {
    if (isEdit) return;
    const term = existingSearch.trim();
    if (term.length < 2) {
      setExistingClients([]);
      return;
    }
    const timer = setTimeout(() => {
      setExistingLoading(true);
      api.get(`/clients?limit=8&search=${encodeURIComponent(term)}`)
        .then(r => setExistingClients(r.data || []))
        .catch(() => setExistingClients([]))
        .finally(() => setExistingLoading(false));
    }, 250);
    return () => clearTimeout(timer);
  }, [existingSearch, isEdit]);

  const handleSubmit = async (e) => {
    e.preventDefault();
    setSaving(true);
    setError('');
    try {
      if (isEdit) {
        await api.put(`/clients/${id}`, form);
        navigate(`/clients/${id}`);
      } else {
        const res = await api.post('/clients', form);
        navigate(`/clients/${res.data.id}`);
      }
    } catch (err) {
      setError(err.message);
      setSaving(false);
    }
  };

  if (loading) return <LoadingSpinner text="Loading client…" />;

  return (
    <div className="max-w-4xl">
      <div className="flex items-center gap-4 mb-6">
        <button onClick={() => navigate(-1)} className="btn-ghost py-2 px-3">
          <ArrowLeft size={16} /> Back
        </button>
        <div>
          <h2 className="page-title">{isEdit ? 'Edit Client' : 'Add New Client'}</h2>
          <p className="page-subtitle">{isEdit ? 'Update client information' : 'Client Ref No will be auto-generated'}</p>
        </div>
      </div>

      <form onSubmit={handleSubmit} className="space-y-6">
        {error && <div className="p-3 bg-red-50 text-red-700 text-sm rounded-xl border border-red-200">{error}</div>}

        {!isEdit && (
          <div className="card space-y-3">
            <h3 className="font-semibold text-secondary border-b border-outline pb-3">Search Existing Client</h3>
            <div className="relative">
              <Search size={14} className="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" />
              <input
                className="input pl-9 text-sm"
                value={existingSearch}
                onChange={e => setExistingSearch(e.target.value)}
                placeholder="Type name, PAN, GST, mobile or client ref no"
              />
            </div>
            {existingLoading && <p className="text-xs text-slate-500">Searching...</p>}
            {!existingLoading && existingSearch.trim().length >= 2 && existingClients.length === 0 && (
              <p className="text-xs text-slate-500">No matching client found.</p>
            )}
            {existingClients.length > 0 && (
              <div className="space-y-2">
                {existingClients.map(client => (
                  <Link
                    key={client.id}
                    to={`/clients/${client.id}`}
                    className="block rounded-lg border border-outline px-3 py-2 hover:bg-slate-50"
                  >
                    <p className="text-sm font-medium text-secondary">{client.name}</p>
                    <p className="text-xs text-slate-500 font-mono">{client.client_ref_no} {client.pan ? `| ${client.pan}` : ''}</p>
                  </Link>
                ))}
              </div>
            )}
          </div>
        )}

        {/* Basic Info */}
        <div className="card space-y-4">
          <h3 className="font-semibold text-secondary border-b border-outline pb-3">Basic Information</h3>
          <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <Field label="Full Name *">
              <input className="input" value={form.name} onChange={e => set('name', e.target.value)} required placeholder="As per PAN card" />
            </Field>
            <Field label="Type of Organisation">
              <select className="input" value={form.type_of_org} onChange={e => set('type_of_org', e.target.value)}>
                {ORG_TYPES.map(t => <option key={t}>{t}</option>)}
              </select>
            </Field>
            <Field label="Date of Birth">
              <input className="input" type="date" value={form.date_of_birth} onChange={e => set('date_of_birth', e.target.value)} />
            </Field>
          </div>
        </div>

        {/* Tax IDs */}
        <div className="card space-y-4">
          <h3 className="font-semibold text-secondary border-b border-outline pb-3">Tax Identifiers</h3>
          <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <Field label="PAN">
              <input className="input font-mono uppercase" maxLength={10} value={form.pan} onChange={e => set('pan', e.target.value.toUpperCase())} placeholder="ABCDE1234F" />
            </Field>
            <Field label="Aadhaar">
              <input className="input font-mono" maxLength={12} value={form.aadhaar} onChange={e => set('aadhaar', e.target.value)} placeholder="xxxx xxxx xxxx" />
            </Field>
            <Field label="TAN">
              <input className="input font-mono uppercase" maxLength={10} value={form.tan} onChange={e => set('tan', e.target.value.toUpperCase())} placeholder="ABCD12345E" />
            </Field>
            <Field label="GST">
              <input className="input font-mono uppercase" maxLength={15} value={form.gst} onChange={e => set('gst', e.target.value.toUpperCase())} placeholder="22AAAAA0000A1Z5" />
            </Field>
          </div>
        </div>

        {/* Address */}
        <div className="card space-y-4">
          <h3 className="font-semibold text-secondary border-b border-outline pb-3">Address</h3>
          <div className="grid grid-cols-1 gap-3">
            <Field label="Address Line 1">
              <input className="input" value={form.address_line1} onChange={e => set('address_line1', e.target.value)} placeholder="House/Flat No., Street" />
            </Field>
            <Field label="Address Line 2">
              <input className="input" value={form.address_line2} onChange={e => set('address_line2', e.target.value)} placeholder="Area, Landmark" />
            </Field>
            <Field label="Address Line 3">
              <input className="input" value={form.address_line3} onChange={e => set('address_line3', e.target.value)} />
            </Field>
          </div>
          <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <Field label="District">
              <input className="input" value={form.district} onChange={e => set('district', e.target.value)} placeholder="Tiruchirappalli" />
            </Field>
            <Field label="State">
              <select className="input" value={form.state} onChange={e => set('state', e.target.value)}>
                {STATES.map(s => <option key={s}>{s}</option>)}
              </select>
            </Field>
            <Field label="PIN Code">
              <input className="input" maxLength={6} value={form.pin_code} onChange={e => set('pin_code', e.target.value)} placeholder="620001" />
            </Field>
            <Field label="Country">
              <input className="input" value={form.country} onChange={e => set('country', e.target.value)} />
            </Field>
          </div>
        </div>

        {/* Contact */}
        <div className="card space-y-4">
          <h3 className="font-semibold text-secondary border-b border-outline pb-3">Contact & Credentials</h3>
          <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <Field label="Mobile">
              <input className="input" type="tel" maxLength={15} value={form.mobile} onChange={e => set('mobile', e.target.value)} placeholder="+91 9XXXXXXXXX" />
            </Field>
            <Field label="Email">
              <input className="input" type="email" value={form.email} onChange={e => set('email', e.target.value)} />
            </Field>
            <Field label="IT Portal Password">
              <input className="input font-mono" type="password" value={form.it_password} onChange={e => set('it_password', e.target.value)} placeholder="Stored encrypted" />
            </Field>
          </div>
          <Field label="Reference Note">
            <textarea className="input resize-none" rows={3} value={form.reference_note} onChange={e => set('reference_note', e.target.value)} placeholder="Internal notes about this client…" />
          </Field>
        </div>

        <div className="flex gap-3">
          <button type="button" onClick={() => navigate(-1)} className="btn-secondary">Cancel</button>
          <button type="submit" disabled={saving} className="btn-primary">
            <Save size={15} /> {saving ? 'Saving…' : isEdit ? 'Update Client' : 'Create Client'}
          </button>
        </div>
      </form>
    </div>
  );
}
