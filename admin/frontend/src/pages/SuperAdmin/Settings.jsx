import { useEffect, useRef, useState } from 'react';
import { Eye, EyeOff, Lock, Mail, Save, ShieldCheck, Stamp, UserRound } from 'lucide-react';
import { api, BASE_URL } from '../../api/client.js';
import { useAuth } from '../../context/AuthContext.jsx';
import Avatar from '../../components/Avatar.jsx';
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

  const raw = await res.text();
  const cleanRaw = raw.replace(/^\uFEFF+/, '').trim();
  const data = cleanRaw ? JSON.parse(cleanRaw) : {};

  if (!res.ok || data.success === false) {
    throw new Error(data.error || 'Upload failed');
  }

  return data.data;
}

export default function SuperAdminSettings() {
  const { user, updateUser } = useAuth();
  const logoRef = useRef(null);
  const sealRef = useRef(null);

  const [form, setForm] = useState({ name: user?.name || '', email: user?.email || '' });
  const [passwords, setPasswords] = useState({
    current_password: '',
    new_password: '',
    confirm_password: '',
  });
  const [loading, setLoading] = useState(true);
  const [saving, setSaving] = useState(false);
  const [passwordSaving, setPasswordSaving] = useState(false);
  const [showCurrent, setShowCurrent] = useState(false);
  const [showNew, setShowNew] = useState(false);
  const [showConfirm, setShowConfirm] = useState(false);
  const [logoUploading, setLogoUploading] = useState(false);
  const [sealUploading, setSealUploading] = useState(false);
  const [logoUrl, setLogoUrl] = useState('');
  const [sealUrl, setSealUrl] = useState('');
  const [message, setMessage] = useState('');
  const [passwordMessage, setPasswordMessage] = useState('');
  const [error, setError] = useState('');
  const [passwordError, setPasswordError] = useState('');

  useEffect(() => {
    api.get('/auth/me')
      .then(res => {
        const profile = res.data;
        setForm({ name: profile.name || '', email: profile.email || '' });
        updateUser({
          id: profile.id,
          name: profile.name,
          email: profile.email,
          role: profile.role,
          franchise_id: profile.franchise_id,
          franchise_name: profile.co_name,
          alpha_code: profile.alpha_code,
          franchise_logo: profile.franchise_logo || profile.co_logo || null,
        });
        setLogoUrl(profile.franchise_logo || profile.co_logo || '');
        setSealUrl(profile.signed_seal || '');
      })
      .catch(err => setError(err.message))
      .finally(() => setLoading(false));
  }, [updateUser]);

  const setField = (key, value) => setForm(prev => ({ ...prev, [key]: value }));
  const setPasswordField = (key, value) => setPasswords(prev => ({ ...prev, [key]: value }));

  const handleProfileSave = async (event) => {
    event.preventDefault();
    setSaving(true);
    setMessage('');
    setError('');
    try {
      const res = await api.put('/auth/me', form);
      updateUser(res.data);
      setMessage('Profile updated successfully.');
    } catch (err) {
      setError(err.message);
    } finally {
      setSaving(false);
    }
  };

  const handleLogoChange = async event => {
    const file = event.target.files?.[0];
    if (!file) return;
    setLogoUploading(true);
    setMessage('');
    setError('');
    try {
      const result = await uploadFile(`/franchises/${user.franchise_id}/logo`, 'logo', file);
      setLogoUrl(result.logo_url);
      updateUser({ franchise_logo: result.logo_url });
      setMessage('Logo updated.');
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
    setMessage('');
    setError('');
    try {
      const result = await uploadFile(`/franchises/${user.franchise_id}/seal`, 'seal', file);
      setSealUrl(result.seal_url);
      setMessage('Seal updated.');
    } catch (err) {
      setError(err.message);
    } finally {
      setSealUploading(false);
      event.target.value = '';
    }
  };

  const handlePasswordSave = async (event) => {
    event.preventDefault();
    setPasswordMessage('');
    setPasswordError('');
    if (passwords.new_password !== passwords.confirm_password) {
      setPasswordError('Passwords do not match.');
      return;
    }
    if (passwords.new_password.length < 8) {
      setPasswordError('New password must be at least 8 characters.');
      return;
    }
    setPasswordSaving(true);
    try {
      await api.post('/auth/change-password', {
        current_password: passwords.current_password,
        new_password: passwords.new_password,
      });
      setPasswords({ current_password: '', new_password: '', confirm_password: '' });
      setPasswordMessage('Password changed successfully.');
    } catch (err) {
      setPasswordError(err.message);
    } finally {
      setPasswordSaving(false);
    }
  };

  if (loading) return <LoadingSpinner text="Loading settings..." />;

  return (
    <div className="max-w-3xl space-y-6">
      <div className="page-header">
        <div>
          <h2 className="page-title">Settings</h2>
          <p className="page-subtitle">Manage your super admin profile and account security</p>
        </div>
      </div>

      {/* Avatar card — logo + seal side by side */}
      <div className="card">
        <div className="flex flex-wrap gap-6">

          {/* Logo */}
          <div className="flex items-center gap-4 flex-1 min-w-0">
            <div className="relative shrink-0">
              <Avatar user={{ ...user, franchise_logo: logoUrl || user?.franchise_logo }} size={72} />
              <button
                type="button"
                onClick={() => logoRef.current?.click()}
                disabled={logoUploading}
                className="absolute -bottom-1 -right-1 flex h-7 w-7 items-center justify-center rounded-full bg-primary text-white shadow-md transition-colors hover:bg-primary/90 disabled:opacity-50"
                title="Change logo"
              >
                <Stamp size={13} />
              </button>
              <input
                ref={logoRef}
                type="file"
                accept="image/jpeg,image/png,image/webp"
                className="hidden"
                onChange={handleLogoChange}
              />
            </div>
            <div className="min-w-0">
              <div className="flex items-center gap-2">
                <h3 className="text-lg font-semibold text-secondary">{user?.name}</h3>
                <span className="inline-flex items-center gap-1 rounded-full bg-primary-50 px-2.5 py-1 text-xs font-semibold text-primary">
                  <ShieldCheck size={13} /> Super Admin
                </span>
              </div>
              <p className="mt-1 text-sm text-slate-500">{user?.email}</p>
              <p className="mt-0.5 text-xs text-slate-400">Company logo · used across the app</p>
              {logoUploading && <p className="mt-1 text-xs font-medium text-primary">Uploading...</p>}
            </div>
          </div>

          <div className="w-px bg-outline hidden sm:block" />

          {/* Seal */}
          <div className="flex items-center gap-4 flex-1 min-w-0">
            <div className="relative shrink-0">
              <Avatar
                user={{ franchise_logo: sealUrl, alpha_code: user?.alpha_code, name: user?.name }}
                size={72}
              />
              <button
                type="button"
                onClick={() => sealRef.current?.click()}
                disabled={sealUploading}
                className="absolute -bottom-1 -right-1 flex h-7 w-7 items-center justify-center rounded-full bg-primary text-white shadow-md transition-colors hover:bg-primary/90 disabled:opacity-50"
                title="Upload signed seal"
              >
                <Stamp size={13} />
              </button>
              <input
                ref={sealRef}
                type="file"
                accept="image/jpeg,image/png,image/webp"
                className="hidden"
                onChange={handleSealChange}
              />
            </div>
            <div className="min-w-0">
              <div className="font-semibold text-secondary">Signed Seal</div>
              <p className="mt-0.5 text-xs text-slate-400">Used in invoices & quotations</p>
              {sealUploading && <p className="mt-1 text-xs font-medium text-primary">Uploading...</p>}
            </div>
          </div>

        </div>
      </div>

      {/* Profile form */}
      <form onSubmit={handleProfileSave} className="card space-y-4">
        <div className="border-b border-outline pb-3">
          <h3 className="flex items-center gap-2 font-semibold text-secondary">
            <UserRound size={16} /> Profile Details
          </h3>
        </div>
        {message && <div className="rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-700">{message}</div>}
        {error && <div className="rounded-xl border border-red-200 bg-red-50 p-3 text-sm text-red-700">{error}</div>}
        <div className="grid gap-4 sm:grid-cols-2">
          <div>
            <label className="label" htmlFor="super-name">Name</label>
            <input id="super-name" className="input" value={form.name} onChange={e => setField('name', e.target.value)} required />
          </div>
          <div>
            <label className="label" htmlFor="super-email">Email Address</label>
            <div className="relative">
              <Mail size={15} className="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" />
              <input id="super-email" className="input pl-9" type="email" value={form.email} onChange={e => setField('email', e.target.value)} required />
            </div>
          </div>
        </div>
        <button type="submit" disabled={saving} className="btn-primary">
          <Save size={15} /> {saving ? 'Saving...' : 'Save Changes'}
        </button>
      </form>

      {/* Password form */}
      <form onSubmit={handlePasswordSave} className="card space-y-4">
        <div className="border-b border-outline pb-3">
          <h3 className="flex items-center gap-2 font-semibold text-secondary">
            <Lock size={16} /> Change Password
          </h3>
        </div>
        {passwordMessage && <div className="rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-700">{passwordMessage}</div>}
        {passwordError && <div className="rounded-xl border border-red-200 bg-red-50 p-3 text-sm text-red-700">{passwordError}</div>}
        <div>
          <label className="label" htmlFor="current-password">Current Password</label>
          <div className="relative">
            <input
              id="current-password"
              className="input pr-10"
              type={showCurrent ? 'text' : 'password'}
              value={passwords.current_password}
              onChange={e => setPasswordField('current_password', e.target.value)}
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
        <div className="grid gap-4 sm:grid-cols-2">
          <div>
            <label className="label" htmlFor="new-password">New Password</label>
            <div className="relative">
              <input
                id="new-password"
                className="input pr-10"
                type={showNew ? 'text' : 'password'}
                value={passwords.new_password}
                onChange={e => setPasswordField('new_password', e.target.value)}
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
            <label className="label" htmlFor="confirm-password">Confirm New Password</label>
            <div className="relative">
              <input
                id="confirm-password"
                className="input pr-10"
                type={showConfirm ? 'text' : 'password'}
                value={passwords.confirm_password}
                onChange={e => setPasswordField('confirm_password', e.target.value)}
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
        </div>
        <button type="submit" disabled={passwordSaving} className="btn-primary">
          <Lock size={15} /> {passwordSaving ? 'Changing...' : 'Change Password'}
        </button>
      </form>
    </div>
  );
}
