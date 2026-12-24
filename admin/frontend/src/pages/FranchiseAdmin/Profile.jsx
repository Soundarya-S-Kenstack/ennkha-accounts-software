import { useEffect, useRef, useState } from 'react';
import { Eye, EyeOff, Save, Lock, ImagePlus, Stamp } from 'lucide-react';
import { BASE_URL } from '../../api/client.js';
import { useAuth } from '../../context/AuthContext.jsx';
import LoadingSpinner from '../../components/LoadingSpinner.jsx';
import { compressImageToWebp } from '../../utils/imageCompression.js';

async function uploadFile(endpoint, fieldName, file) {
  const token = localStorage.getItem('ennkha_token');
  const optimizedFile = await compressImageToWebp(file);
  const fd = new FormData();
  fd.append(fieldName, optimizedFile);
  const res = await fetch(`${BASE_URL}${endpoint}`, {
    method: 'POST',
    headers: token ? { Authorization: `Bearer ${token}` } : {},
    body: fd,
  });
  const data = await res.json();
  if (!res.ok) throw new Error(data.error || 'Upload failed');
  return data.data;
}

function LogoBadge({ logoUrl, alphaCode, size = 80, alt = 'Image' }) {
  const [broken, setBroken] = useState(false);
  if (logoUrl && !broken) {
    return (
      <img
        src={logoUrl}
        alt={alt}
        className="rounded-xl object-cover border border-outline bg-white"
        style={{ width: size, height: size }}
        onError={() => setBroken(true)}
      />
    );
  }
  const code = (alphaCode || '??').toUpperCase().slice(0, 3);
  return (
    <div
      className="rounded-xl flex items-center justify-center shrink-0 font-bold select-none bg-primary text-white"
      style={{ width: size, height: size, fontSize: Math.round(size * 0.28) }}
    >
      {code}
    </div>
  );
}

export default function Profile() {
  const { user, updateUser } = useAuth();
  const logoRef = useRef(null);
  const sealRef = useRef(null);

  const [franchise, setFranchise] = useState(null);
  const [logoUrl, setLogoUrl] = useState('');
  const [sealUrl, setSealUrl] = useState('');
  const [form, setForm] = useState({});
  const [pwForm, setPwForm] = useState({ current_password: '', new_password: '', confirm_password: '' });
  const [loading, setLoading] = useState(true);
  const [saving, setSaving] = useState(false);
  const [pwSaving, setPwSaving] = useState(false);
  const [logoUploading, setLogoUploading] = useState(false);
  const [sealUploading, setSealUploading] = useState(false);
  const [showCurrent, setShowCurrent] = useState(false);
  const [showNew, setShowNew] = useState(false);
  const [showConfirm, setShowConfirm] = useState(false);
  const [msg, setMsg] = useState('');
  const [pwMsg, setPwMsg] = useState('');
  const [error, setError] = useState('');
  const [pwError, setPwError] = useState('');

  const set = (k, v) => setForm(f => ({ ...f, [k]: v }));
  const setPw = (k, v) => setPwForm(f => ({ ...f, [k]: v }));

  useEffect(() => {
    fetch(`${BASE_URL}/franchises/${user.franchise_id}`, {
      headers: { Authorization: `Bearer ${localStorage.getItem('ennkha_token')}` },
    })
      .then(r => r.json())
      .then(r => {
        const d = r?.data;
        if (!d) return;
        setFranchise(d);
        setLogoUrl(d.co_logo || '');
        setSealUrl(d.signed_seal || '');
        setForm({
          co_name: d.co_name ?? '',
          email_preferred: d.email_preferred ?? '',
          address: d.address ?? '',
contact_mobile: d.contact_mobile ?? '',
bank_account_no: d.bank_account_no ?? '',
          account_type: d.account_type ?? '',
          ifsc: d.ifsc ?? '',
          branch: d.branch ?? '',
          mobile_for_pay: d.mobile_for_pay ?? '',
        });
      })
      .catch(() => { })
      .finally(() => setLoading(false));
  }, [user.franchise_id]);

  const handleLogoChange = async event => {
    const file = event.target.files?.[0];
    if (!file) return;
    setLogoUploading(true);
    setError('');
    try {
      const result = await uploadFile(`/franchises/${user.franchise_id}/logo`, 'logo', file);
      setLogoUrl(result.logo_url);
      updateUser({ franchise_logo: result.logo_url });
    } catch (err) {
      setError(err.message);
    } finally {
      setLogoUploading(false);
      event.target.value = '';
    }
  };

  const handleSealChange = async event => {
    const file = event.target.files?.[0];
    if (!file) return;
    setSealUploading(true);
    setError('');
    try {
      const result = await uploadFile(`/franchises/${user.franchise_id}/seal`, 'seal', file);
      setSealUrl(result.seal_url);
    } catch (err) {
      setError(err.message);
    } finally {
      setSealUploading(false);
      event.target.value = '';
    }
  };

  const handleSave = async event => {
    event.preventDefault();
    setSaving(true);
    setMsg('');
    setError('');
    try {
      const token = localStorage.getItem('ennkha_token');
      const res = await fetch(`${BASE_URL}/franchises/${user.franchise_id}`, {
        method: 'PUT',
        headers: { 'Content-Type': 'application/json', Authorization: `Bearer ${token}` },
        body: JSON.stringify(form),
      });
      const data = await res.json();
      if (!res.ok) throw new Error(data.error || 'Save failed');
      setMsg('Profile updated successfully!');
    } catch (err) {
      setError(err.message);
    } finally {
      setSaving(false);
    }
  };

  const handlePwChange = async event => {
    event.preventDefault();
    if (pwForm.new_password !== pwForm.confirm_password) {
      setPwError('Passwords do not match');
      return;
    }
    if (pwForm.new_password.length < 8) {
      setPwError('Minimum 8 characters');
      return;
    }
    setPwSaving(true);
    setPwMsg('');
    setPwError('');
    try {
      const token = localStorage.getItem('ennkha_token');
      const res = await fetch(`${BASE_URL}/auth/change-password`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Authorization: `Bearer ${token}` },
        body: JSON.stringify({ current_password: pwForm.current_password, new_password: pwForm.new_password }),
      });
      const data = await res.json();
      if (!res.ok) throw new Error(data.error || 'Failed');
      setPwMsg('Password changed successfully!');
      setPwForm({ current_password: '', new_password: '', confirm_password: '' });
    } catch (err) {
      setPwError(err.message);
    } finally {
      setPwSaving(false);
    }
  };

  if (loading) return <LoadingSpinner text="Loading profile..." />;

  return (
    <div className="max-w-3xl space-y-6">
      <div>
        <h2 className="page-title">Profile & Settings</h2>
        <p className="page-subtitle">{franchise?.franchise_code}</p>
      </div>

      <div className="card">
        <div className="flex flex-wrap gap-6">
          {/* Logo */}
          <div className="flex items-center gap-4 flex-1 min-w-0">
            <div className="relative shrink-0">
              <LogoBadge logoUrl={logoUrl || user?.franchise_logo} alphaCode={franchise?.alpha_code} size={72} alt="Brand logo" />
              <button
                onClick={() => logoRef.current?.click()}
                disabled={logoUploading}
                className="absolute -bottom-1 -right-1 w-6 h-6 rounded-full bg-primary text-white flex items-center justify-center shadow-md hover:bg-primary/90 transition-colors"
                title="Upload logo"
              >
                <Stamp size={11} />
              </button>
              <input ref={logoRef} type="file" accept="image/jpeg,image/png,image/webp" className="hidden" onChange={handleLogoChange} />
            </div>
            <div className="min-w-0">
              <div className="font-semibold text-secondary">{user.name}</div>
              <div className="text-sm text-slate-500 truncate">{user.email}</div>
              <div className="text-xs text-slate-400 mt-0.5 capitalize">{user.role?.replace('_', ' ')}</div>
              <div className="text-xs text-slate-400 mt-0.5">Company logo</div>
              <div className="text-xs text-slate-400">Used across the app and documents</div>
              {logoUploading && <div className="text-xs text-primary mt-1">Uploading...</div>}
            </div>
          </div>

          <div className="w-px bg-outline hidden sm:block" />

          {/* Seal */}
          <div className="flex items-center gap-4 flex-1 min-w-0">
            <div className="relative shrink-0">
              <LogoBadge logoUrl={sealUrl} alphaCode={franchise?.alpha_code} size={72} alt="Signed seal" />
              <button
                onClick={() => sealRef.current?.click()}
                disabled={sealUploading}
                className="absolute -bottom-1 -right-1 w-6 h-6 rounded-full bg-primary text-white flex items-center justify-center shadow-md hover:bg-primary/90 transition-colors"
                title="Upload signed seal"
              >
                <Stamp size={11} />
              </button>
              <input ref={sealRef} type="file" accept="image/jpeg,image/png,image/webp" className="hidden" onChange={handleSealChange} />
            </div>
            <div className="min-w-0">
              <div className="font-semibold text-secondary">Signed Seal</div>
              <div className="text-xs text-slate-400 mt-0.5">Used in invoices & quotations</div>
              {sealUploading && <div className="text-xs text-primary mt-1">Uploading...</div>}
            </div>
          </div>
        </div>
      </div>

      <form onSubmit={handleSave} className="card space-y-4">
        <h3 className="font-semibold text-secondary border-b border-outline pb-3">Franchise Information</h3>
        {msg && <div className="p-3 bg-emerald-50 text-emerald-700 text-sm rounded-xl border border-emerald-200">{msg}</div>}
        {error && <div className="p-3 bg-red-50 text-red-700 text-sm rounded-xl border border-red-200">{error}</div>}
        <div className="grid grid-cols-2 gap-4">
          <div>
            <label className="label">Company Name</label>
            <input className="input" value={form.co_name || ''} onChange={e => set('co_name', e.target.value)} required />
          </div>
          <div>
            <label className="label">Email</label>
            <input className="input" type="email" value={form.email_preferred || ''} onChange={e => set('email_preferred', e.target.value)} />
          </div>
        </div>
        <div>
          <label className="label">Address</label>
          <textarea className="input resize-none" rows={2} value={form.address || ''} onChange={e => set('address', e.target.value)} placeholder="Franchise physical address shown on invoices" />
        </div>
        <div className="border-t border-outline pt-4">
          <p className="label mb-3">Bank Details</p>
          <div className="grid grid-cols-2 gap-4">
            <div>
              <label className="label">Account No</label>
              <input className="input" value={form.bank_account_no || ''} onChange={e => set('bank_account_no', e.target.value)} />
            </div>
            <div>
              <label className="label">Account Type</label>
              <select className="input" value={form.account_type || ''} onChange={e => set('account_type', e.target.value)}>
                <option value="">Select</option>
                <option>Savings</option>
                <option>Current</option>
              </select>
            </div>
            <div>
              <label className="label">IFSC</label>
              <input className="input font-mono uppercase" value={form.ifsc || ''} onChange={e => set('ifsc', e.target.value.toUpperCase())} />
            </div>
            <div>
              <label className="label">Branch</label>
              <input className="input" value={form.branch || ''} onChange={e => set('branch', e.target.value)} />
            </div>
            <div>
  <label className="label">Contact Mobile</label>
  <input
    className="input"
    type="tel"
    maxLength={15}
    value={form.contact_mobile || ''}
    onChange={e => set('contact_mobile', e.target.value)}
  />
</div>
<div>
  <label className="label">UPI / Mobile</label>
  <input
    className="input"
    value={form.mobile_for_pay || ''}
    onChange={e => set('mobile_for_pay', e.target.value)}
  />
</div>
          </div>
        </div>
        <button type="submit" disabled={saving} className="btn-primary">
          <Save size={15} /> {saving ? 'Saving...' : 'Save Changes'}
        </button>
      </form>

      <form onSubmit={handlePwChange} className="card space-y-4">
        <h3 className="font-semibold text-secondary border-b border-outline pb-3 flex items-center gap-2">
          <Lock size={16} /> Change Password
        </h3>
        {pwMsg && <div className="p-3 bg-emerald-50 text-emerald-700 text-sm rounded-xl border border-emerald-200">{pwMsg}</div>}
        {pwError && <div className="p-3 bg-red-50 text-red-700 text-sm rounded-xl border border-red-200">{pwError}</div>}
        <div>
          <label className="label">Current Password</label>
          <div className="relative">
            <input
              className="input pr-10"
              type={showCurrent ? 'text' : 'password'}
              value={pwForm.current_password}
              onChange={e => setPw('current_password', e.target.value)}
              required
            />
            <button
              type="button"
              onClick={() => setShowCurrent(s => !s)}
              className="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 focus:outline-none"
              aria-label={showCurrent ? 'Hide password' : 'Show password'}
            >
              {showCurrent ? <EyeOff size={16} /> : <Eye size={16} />}
            </button>
          </div>
        </div>
        <div>
          <label className="label">New Password</label>
          <div className="relative">
            <input
              className="input pr-10"
              type={showNew ? 'text' : 'password'}
              value={pwForm.new_password}
              onChange={e => setPw('new_password', e.target.value)}
              required
              minLength={8}
            />
            <button
              type="button"
              onClick={() => setShowNew(s => !s)}
              className="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 focus:outline-none"
              aria-label={showNew ? 'Hide password' : 'Show password'}
            >
              {showNew ? <EyeOff size={16} /> : <Eye size={16} />}
            </button>
          </div>
        </div>
        <div>
          <label className="label">Confirm New Password</label>
          <div className="relative">
            <input
              className="input pr-10"
              type={showConfirm ? 'text' : 'password'}
              value={pwForm.confirm_password}
              onChange={e => setPw('confirm_password', e.target.value)}
              required
            />
            <button
              type="button"
              onClick={() => setShowConfirm(s => !s)}
              className="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 focus:outline-none"
              aria-label={showConfirm ? 'Hide password' : 'Show password'}
            >
              {showConfirm ? <EyeOff size={16} /> : <Eye size={16} />}
            </button>
          </div>
        </div>
        <button type="submit" disabled={pwSaving} className="btn-primary">
          <Lock size={15} /> {pwSaving ? 'Changing...' : 'Change Password'}
        </button>
      </form>
    </div>
  );
}
