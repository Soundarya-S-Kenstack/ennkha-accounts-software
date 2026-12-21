import { Search, UserPlus, Users, Info } from 'lucide-react';
import GstinFields from './GstinFields.jsx';

const ORG_TYPES = ['Individual','HUF','Firm','BOI','AOP','Trust','Society','LLP','Company'];
const STATES = [
  'Andhra Pradesh','Arunachal Pradesh','Assam','Bihar','Chhattisgarh','Goa','Gujarat',
  'Haryana','Himachal Pradesh','Jharkhand','Karnataka','Kerala','Madhya Pradesh',
  'Maharashtra','Manipur','Meghalaya','Mizoram','Nagaland','Odisha','Punjab','Rajasthan',
  'Sikkim','Tamil Nadu','Telangana','Tripura','Uttar Pradesh','Uttarakhand','West Bengal',
  'Delhi','Jammu & Kashmir','Ladakh','Puducherry','Chandigarh',
  'Andaman & Nicobar Islands','Dadra & Nagar Haveli','Daman & Diu','Lakshadweep',
];

export const emptyDraftClient = () => ({
  name: '', type_of_org: 'Individual', date_of_birth: '',
  pan: '', aadhaar: '', tan: '', gstins: [],
  address_line1: '', address_line2: '', address_line3: '',
  district: '', state: 'Tamil Nadu', country: 'India', pin_code: '',
  mobile: '', email: '', reference_note: '',
});

function Field({ label, children, error }) {
  return (
    <div>
      <label className="label">{label}</label>
      {children}
      {error && <p className="mt-1 text-xs font-medium text-error">{error}</p>}
    </div>
  );
}

/**
 * Client selector for quotations. Either picks an existing client from Client
 * Master, or captures a brand-new one inline. A new client is held with the
 * quotation and only written to Client Master once the quotation is accepted.
 */
export default function QuotationClientPicker({
  mode, onModeChange,
  clientId, onClientIdChange,
  clients, clientSearch, onClientSearchChange, clientsLoading = false,
  draft, onDraftChange,
  errors = {},
  locked = false,
}) {
  const selected = clients.find(c => String(c.id) === String(clientId));
  const setDraft = (k, v) => onDraftChange({ ...draft, [k]: v });

  return (
    <div className="card space-y-4">
      <div className="flex flex-wrap items-center justify-between gap-3 border-b border-outline pb-3">
        <h3 className="font-semibold text-secondary">Client</h3>
        {!locked && (
          <div className="flex rounded-xl border border-outline p-0.5">
            <button
              type="button"
              onClick={() => onModeChange('existing')}
              className={`flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-semibold transition-colors
                ${mode === 'existing' ? 'bg-primary text-white shadow-soft' : 'text-slate-500 hover:text-secondary'}`}
            >
              <Users size={14} /> Existing Client
            </button>
            <button
              type="button"
              onClick={() => onModeChange('new')}
              className={`flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-semibold transition-colors
                ${mode === 'new' ? 'bg-primary text-white shadow-soft' : 'text-slate-500 hover:text-secondary'}`}
            >
              <UserPlus size={14} /> New Client
            </button>
          </div>
        )}
      </div>

      
{mode === 'existing' ? (
  <div className="space-y-3">
    <div className="relative">
      <Search size={14} className="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" />
      <input
        className="input pl-9 text-sm"
        placeholder="Search clients by name or client number…"
        value={selected ? selected.name : clientSearch}
        onChange={e => {
          onClientIdChange('');
          onClientSearchChange(e.target.value);
        }}
      />
    </div>

    {clientsLoading && (
      <p className="text-xs text-slate-500">Searching clients…</p>
    )}

    {!clientsLoading && clientSearch.trim() && !selected && (
      <div className="overflow-hidden rounded-lg border border-outline bg-white shadow-sm">
        {clients.length > 0 ? (
          clients.map(c => (
            <button
              key={c.id}
              type="button"
              onClick={() => {
                onClientIdChange(String(c.id));
                onClientSearchChange(c.name);
              }}
              className="block w-full border-b border-outline px-3 py-2.5 text-left last:border-b-0 hover:bg-primary-50"
            >
              <div className="text-sm font-semibold text-secondary">
                {c.name}
              </div>
              <div className="font-mono text-xs text-slate-500">
                {c.client_ref_no} | {c.pan || 'No PAN'}
              </div>
            </button>
          ))
        ) : (
          <p className="px-3 py-3 text-xs text-slate-500">
            No clients found.
          </p>
        )}
      </div>
    )}

    {selected && (
      <div className="rounded-lg bg-primary-50 p-3 text-sm">
        <div className="flex items-center justify-between gap-2">
          <div>
            <div className="font-semibold text-secondary">
              {selected.name}
            </div>
            <div className="font-mono text-xs text-slate-500">
              {selected.client_ref_no} | {selected.pan || 'No PAN'}
            </div>
          </div>
          <button
            type="button"
            onClick={() => {
              onClientIdChange('');
              onClientSearchChange('');
            }}
            className="text-xs font-semibold text-primary hover:underline"
          >
            Change
          </button>
        </div>
      </div>
    )}

    {errors.client_id && (
      <p className="text-xs font-medium text-error">
        {errors.client_id}
      </p>
    )}
  </div>
) : (
  <div className="space-y-4">
          <div className="flex items-start gap-2 rounded-lg border border-blue-100 bg-blue-50 p-3 text-xs text-blue-800">
            <Info size={14} className="mt-0.5 shrink-0" />
            <span>
              These details stay with the quotation only. The client is added to Client Master
              automatically once the quotation is marked <strong>Accepted</strong>.
            </span>
          </div>

          <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <Field label="Client Name *" error={errors['draft_client.name'] || errors.name}>
              <input
                className="input"
                value={draft.name}
                onChange={e => setDraft('name', e.target.value)}
                placeholder="As per PAN card"
              />
            </Field>
            <Field label="Type of Organisation">
              <select className="input" value={draft.type_of_org} onChange={e => setDraft('type_of_org', e.target.value)}>
                {ORG_TYPES.map(t => <option key={t}>{t}</option>)}
              </select>
            </Field>
            <Field label="Date of Birth" error={errors.date_of_birth}>
  <input
    className="input"
    type="date"
    max={new Date().toISOString().split('T')[0]}
    value={draft.date_of_birth}
    onChange={e => setDraft('date_of_birth', e.target.value)}
  />
</Field>
            <Field label="Mobile" error={errors.mobile}>
              <input className="input" type="tel" maxLength={15} value={draft.mobile} onChange={e => setDraft('mobile', e.target.value)} placeholder="+91 9XXXXXXXXX" />
            </Field>
          </div>

          <div className="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <Field label="PAN" error={errors.pan}>
              <input className="input font-mono uppercase" maxLength={10} value={draft.pan} onChange={e => setDraft('pan', e.target.value.toUpperCase())} placeholder="ABCDE1234F" />
            </Field>
            <Field label="TAN" error={errors.tan}>
              <input className="input font-mono uppercase" maxLength={10} value={draft.tan} onChange={e => setDraft('tan', e.target.value.toUpperCase())} placeholder="ABCD12345E" />
            </Field>
            <Field label="Email" error={errors.email}>
              <input className="input" type="email" value={draft.email} onChange={e => setDraft('email', e.target.value)} />
            </Field>
          </div>

          <div>
            <label className="label">GST Numbers</label>
            <GstinFields value={draft.gstins} onChange={v => setDraft('gstins', v)} errors={errors} />
          </div>

          <div className="grid grid-cols-1 gap-4">
            <Field label="Address">
              <input className="input" value={draft.address_line1} onChange={e => setDraft('address_line1', e.target.value)} placeholder="House/Flat No., Street" />
            </Field>
          </div>
          <div className="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <Field label="District">
              <input className="input" value={draft.district} onChange={e => setDraft('district', e.target.value)} />
            </Field>
            <Field label="State">
              <select className="input" value={draft.state} onChange={e => setDraft('state', e.target.value)}>
                {STATES.map(s => <option key={s}>{s}</option>)}
              </select>
            </Field>
            <Field label="PIN Code" error={errors.pin_code}>
              <input className="input" maxLength={6} value={draft.pin_code} onChange={e => setDraft('pin_code', e.target.value)} placeholder="620001" />
            </Field>
          </div>
        </div>
      )}
    </div>
  );
}
