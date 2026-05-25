import { useEffect, useRef, useState } from 'react';
import { Lock, Mail, Save, ShieldCheck, UserRound } from 'lucide-react';
import { api } from '../../api/client.js';
import { useAuth } from '../../context/AuthContext.jsx';
import Avatar from '../../components/Avatar.jsx';
import LoadingSpinner from '../../components/LoadingSpinner.jsx';

export default function SuperAdminSettings() {
  const { user, updateUser } = useAuth();
  const logoRef = useRef(null);

  const [form, setForm] = useState({ name: user?.name || '', email: user?.email || '' });
  const [passwords, setPasswords] = useState({
    current_password: '',
    new_password: '',
    confirm_password: '',
  });
  const [loading, setLoading] = useState(true);
  const [saving, setSaving] = useState(false);
  const [passwordSaving, setPasswordSaving] = useState(false);
  const [logoUploading, setLogoUploading] = useState(false);
  const [logoUrl, setLogoUrl] = useState('');
  const [message, setMessage] = useState('');
  const [passwordMessage, setPasswordMessage] = useState('');
  const [error, setError] = useState('');
  const [passwordError, setPasswordError] = useState('');

  useEffect(() => {
    api.get('/auth/me')
      .then(res => {
        const profile = res.data;
        setForm({
          name: profile.name || '',
          email: profile.email || '',
        });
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
      })
      .catch(err => setError(err.message))
      .finally(() => setLoading(false));
  }, [updateUser]);

  const setField = (key, value) => {
    setForm(prev => ({ ...prev, [key]: value }));
  };

  const setPasswordField = (key, value) => {
    setPasswords(prev => ({ ...prev, [key]: value }));
  };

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
      const token = localStorage.getItem('ennkha_token');
      const formData = new FormData();
      formData.append('logo', file);
      const response = await fetch(`/api/franchises/${user.franchise_id}/logo`, {
        method: 'POST',
        headers: token ? { Authorization: `Bearer ${token}` } : {},
        body: formData,
      });
      const payload = await response.json();
      if (!response.ok) throw new Error(payload.error || 'Logo upload failed');
      const nextLogo = payload?.data?.logo_url || '';
      setLogoUrl(nextLogo);
      updateUser({ franchise_logo: nextLogo });
      setMessage('Logo updated.');
    } catch (err) {
      setError(err.message);
    } finally {
      setLogoUploading(false);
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

      <div className="card">
        <div className="flex flex-wrap items-center gap-5">
          <div className="relative shrink-0">
            <Avatar user={{ ...user, franchise_logo: logoUrl || user?.franchise_logo }} size={80} />
            <button
              type="button"
              onClick={() => logoRef.current?.click()}
              disabled={logoUploading}
              className="absolute -bottom-1 -right-1 flex h-7 w-7 items-center justify-center rounded-full bg-primary text-white shadow-md transition-colors hover:bg-primary-700 disabled:opacity-50"
              title="Change logo"
            >
              <ShieldCheck size={13} />
            </button>
            <input
              ref={logoRef}
              type="file"
              accept="image/jpeg,image/png,image/webp,image/svg+xml"
              className="hidden"
              onChange={handleLogoChange}
            />
          </div>
          <div className="min-w-0 flex-1">
            <div className="flex items-center gap-2">
              <h3 className="text-lg font-semibold text-secondary">{user?.name}</h3>
              <span className="inline-flex items-center gap-1 rounded-full bg-primary-50 px-2.5 py-1 text-xs font-semibold text-primary">
                <ShieldCheck size={13} />
                Super Admin
              </span>
            </div>
            <p className="mt-1 text-sm text-slate-500">{user?.email}</p>
            <p className="mt-1 text-xs text-slate-400">Full platform access</p>
            {logoUploading && <p className="mt-2 text-xs font-medium text-primary">Uploading logo...</p>}
          </div>
        </div>
      </div>

      <form onSubmit={handleProfileSave} className="card space-y-4">
        <div className="border-b border-outline pb-3">
          <h3 className="flex items-center gap-2 font-semibold text-secondary">
            <UserRound size={16} />
            Profile Details
          </h3>
        </div>

        {message && <div className="rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-700">{message}</div>}
        {error && <div className="rounded-xl border border-red-200 bg-red-50 p-3 text-sm text-red-700">{error}</div>}

        <div className="grid gap-4 sm:grid-cols-2">
          <div>
            <label className="label" htmlFor="super-name">Name</label>
            <input
              id="super-name"
              className="input"
              value={form.name}
              onChange={event => setField('name', event.target.value)}
              required
            />
          </div>
          <div>
            <label className="label" htmlFor="super-email">Email Address</label>
            <div className="relative">
              <Mail size={15} className="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" />
              <input
                id="super-email"
                className="input pl-9"
                type="email"
                value={form.email}
                onChange={event => setField('email', event.target.value)}
                required
              />
            </div>
          </div>
        </div>

        <button type="submit" disabled={saving} className="btn-primary">
          <Save size={15} />
          {saving ? 'Saving...' : 'Save Changes'}
        </button>
      </form>

      <form onSubmit={handlePasswordSave} className="card space-y-4">
        <div className="border-b border-outline pb-3">
          <h3 className="flex items-center gap-2 font-semibold text-secondary">
            <Lock size={16} />
            Change Password
          </h3>
        </div>

        {passwordMessage && <div className="rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-700">{passwordMessage}</div>}
        {passwordError && <div className="rounded-xl border border-red-200 bg-red-50 p-3 text-sm text-red-700">{passwordError}</div>}

        <div>
          <label className="label" htmlFor="current-password">Current Password</label>
          <input
            id="current-password"
            className="input"
            type="password"
            value={passwords.current_password}
            onChange={event => setPasswordField('current_password', event.target.value)}
            required
          />
        </div>
        <div className="grid gap-4 sm:grid-cols-2">
          <div>
            <label className="label" htmlFor="new-password">New Password</label>
            <input
              id="new-password"
              className="input"
              type="password"
              value={passwords.new_password}
              onChange={event => setPasswordField('new_password', event.target.value)}
              required
              minLength={8}
            />
          </div>
          <div>
            <label className="label" htmlFor="confirm-password">Confirm New Password</label>
            <input
              id="confirm-password"
              className="input"
              type="password"
              value={passwords.confirm_password}
              onChange={event => setPasswordField('confirm_password', event.target.value)}
              required
            />
          </div>
        </div>

        <button type="submit" disabled={passwordSaving} className="btn-primary">
          <Lock size={15} />
          {passwordSaving ? 'Changing...' : 'Change Password'}
        </button>
      </form>
    </div>
  );
}
