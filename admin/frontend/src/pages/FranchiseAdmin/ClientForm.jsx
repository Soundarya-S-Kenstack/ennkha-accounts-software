import { useState, useEffect } from 'react';
import { useNavigate, useParams } from 'react-router-dom';
import { ArrowLeft, Save } from 'lucide-react';
import { api } from '../../api/client.js';
import { useDistrictCodes } from '../../hooks/useDistrictCodes.js';
import LoadingSpinner from '../../components/LoadingSpinner.jsx';
import GstinFields, { normalizeGstins, serializeGstins } from '../../components/GstinFields.jsx';
import { validateClient } from '../../utils/validators.js';

const ORG_TYPES = ['Individual','HUF','Firm','BOI','AOP','Trust','Society','LLP','Company'];
const STATES = ['Andhra Pradesh','Arunachal Pradesh','Assam','Bihar','Chhattisgarh','Goa','Gujarat','Haryana','Himachal Pradesh','Jharkhand','Karnataka','Kerala','Madhya Pradesh','Maharashtra','Manipur','Meghalaya','Mizoram','Nagaland','Odisha','Punjab','Rajasthan','Sikkim','Tamil Nadu','Telangana','Tripura','Uttar Pradesh','Uttarakhand','West Bengal','Delhi','Jammu & Kashmir','Ladakh','Puducherry','Chandigarh','Andaman & Nicobar Islands','Dadra & Nagar Haveli','Daman & Diu','Lakshadweep'];

function Field({ label, children, error }) {
  return (
    <div>
      <label className="label">{label}</label>
      {children}
      {error && <p className="mt-1 text-xs font-medium text-error">{error}</p>}
    </div>
  );
}

export default function ClientForm() {
  const { id } = useParams();
  const navigate = useNavigate();
  const isEdit = Boolean(id);
  const allDistricts = useDistrictCodes();

  const districts = Array.from(
    new Map(
      allDistricts
        .filter(d => d.district?.trim())
        .map(d => [
          d.district.trim().toLowerCase(),
          { ...d, district: d.district.trim() },
        ])
    ).values()
  );
  const [form, setForm] = useState({
    name: '', type_of_org: 'Individual', date_of_birth: '',
    pan: '', aadhaar: '', tan: '', gstins: [],
    address_line1: '', address_line2: '', address_line3: '',
    district: '', state: 'Tamil Nadu', country: 'India', pin_code: '',
    mobile: '', email: '', it_password: '', reference_note: '',
  });
  const [loading, setLoading] = useState(isEdit);
  const [saving, setSaving]   = useState(false);
  const [error, setError]     = useState('');
  const [errors, setErrors]   = useState({});
  const set = (k, v) => setForm(f => ({ ...f, [k]: v }));

  useEffect(() => {
    if (!isEdit) return;
    api.get(`/clients/${id}`).then(r => {
      if (r?.data) setForm(prev => ({
        ...prev,
        ...r.data,
        date_of_birth: r.data.date_of_birth || '',
        gstins: normalizeGstins(r.data),
      }));
    }).finally(() => setLoading(false));
  }, [id]);

  const handleSubmit = async (e) => {
    e.preventDefault();

    const found = validateClient(form);
    setErrors(found);
    if (Object.keys(found).length) {
      setError('Please correct the highlighted fields.');
      return;
    }

    setSaving(true);
    setError('');
    try {
      const payload = { ...form, gstins: serializeGstins(form.gstins) };
      if (isEdit) {
        await api.put(`/clients/${id}`, payload);
        navigate(`/clients/${id}`);
      } else {
        const res = await api.post('/clients', payload);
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

        {/* Basic Info */}
        <div className="card space-y-4">
          <h3 className="font-semibold text-secondary border-b border-outline pb-3">Basic Information</h3>
          <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <Field label="Full Name *" error={errors.name}>
              <input className="input" value={form.name} onChange={e => set('name', e.target.value)} required placeholder="As per PAN card" />
            </Field>
            <Field label="Type of Organisation">
              <select className="input" value={form.type_of_org} onChange={e => set('type_of_org', e.target.value)}>
                {ORG_TYPES.map(t => <option key={t}>{t}</option>)}
              </select>
            </Field>
           <Field label="Date of Birth" error={errors.date_of_birth}>
  <input className="input" type="date" max={new Date().toISOString().split('T')[0]} value={form.date_of_birth} onChange={e => set('date_of_birth', e.target.value)} />
</Field>
          </div>
        </div>

        {/* Tax IDs */}
        <div className="card space-y-4">
          <h3 className="font-semibold text-secondary border-b border-outline pb-3">Tax Identifiers</h3>
          <div className="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <Field label="PAN" error={errors.pan}>
              <input className="input font-mono uppercase" maxLength={10} value={form.pan} onChange={e => set('pan', e.target.value.toUpperCase())} placeholder="ABCDE1234F" />
            </Field>
            <Field label="Aadhaar" error={errors.aadhaar}>
              <input className="input font-mono" maxLength={12} value={form.aadhaar} onChange={e => set('aadhaar', e.target.value)} placeholder="xxxx xxxx xxxx" />
            </Field>
            <Field label="TAN" error={errors.tan}>
              <input className="input font-mono uppercase" maxLength={10} value={form.tan} onChange={e => set('tan', e.target.value.toUpperCase())} placeholder="ABCD12345E" />
            </Field>
          </div>
          <div>
            <label className="label">GST Numbers</label>
            <GstinFields value={form.gstins} onChange={v => set('gstins', v)} errors={errors} />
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
              <select className="input" value={form.district} onChange={e => set('district', e.target.value)}>
                <option value="">Select District</option>
                {districts.map(d => <option key={d.state_code} value={d.district}>{d.district}</option>)}
                {form.district && !districts.some(d => d.district === form.district) && <option value={form.district}>{form.district}</option>}
              </select>
            </Field>
            <Field label="State">
              <select className="input" value={form.state} onChange={e => set('state', e.target.value)}>
                {STATES.map(s => <option key={s}>{s}</option>)}
              </select>
            </Field>
            <Field label="PIN Code" error={errors.pin_code}>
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
            <Field label="Mobile" error={errors.mobile}>
              <input className="input" type="tel" maxLength={15} value={form.mobile} onChange={e => set('mobile', e.target.value)} placeholder="+91 9XXXXXXXXX" />
            </Field>
            <Field label="Email" error={errors.email}>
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
