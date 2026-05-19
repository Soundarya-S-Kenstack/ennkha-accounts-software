import { useEffect, useState } from 'react';
import { Save, Lock } from 'lucide-react';
import { useAuth } from '../../context/AuthContext.jsx';
import { api } from '../../api/client.js';
import LoadingSpinner from '../../components/LoadingSpinner.jsx';

export default function Profile() {
  const { user } = useAuth();
  const [franchise, setFranchise]   = useState(null);
  const [form, setForm]             = useState({});
  const [pwForm, setPwForm]         = useState({ current_password:'', new_password:'', confirm_password:'' });
  const [loading, setLoading]       = useState(true);
  const [saving, setSaving]         = useState(false);
  const [pwSaving, setPwSaving]     = useState(false);
  const [msg, setMsg]               = useState('');
  const [pwMsg, setPwMsg]           = useState('');
  const [error, setError]           = useState('');
  const [pwError, setPwError]       = useState('');

  const set   = (k,v) => setForm(f=>({...f,[k]:v}));
  const setPw = (k,v) => setPwForm(f=>({...f,[k]:v}));

  useEffect(() => {
    api.get(`/franchises/${user.franchise_id}`).then(r => {
      const d = r?.data;
      if (!d) return;
      setFranchise(d);
      setForm({
        co_name:         d.co_name        ?? '',
        email_preferred: d.email_preferred ?? '',
        bank_account_no: d.bank_account_no ?? '',
        account_type:    d.account_type    ?? '',
        ifsc:            d.ifsc            ?? '',
        branch:          d.branch          ?? '',
        mobile_for_pay:  d.mobile_for_pay  ?? '',
      });
    }).catch(() => {}).finally(() => setLoading(false));
  }, [user.franchise_id]);

  const handleSave = async (e) => {
    e.preventDefault(); setSaving(true); setMsg(''); setError('');
    try {
      await api.put(`/franchises/${user.franchise_id}`, form);
      setMsg('Profile updated successfully!');
    } catch(err) { setError(err.message); }
    finally { setSaving(false); }
  };

  const handlePwChange = async (e) => {
    e.preventDefault();
    if (pwForm.new_password !== pwForm.confirm_password) { setPwError('Passwords do not match'); return; }
    if (pwForm.new_password.length < 8) { setPwError('Minimum 8 characters'); return; }
    setPwSaving(true); setPwMsg(''); setPwError('');
    try {
      await api.post('/auth/change-password', { current_password: pwForm.current_password, new_password: pwForm.new_password });
      setPwMsg('Password changed successfully!');
      setPwForm({ current_password:'', new_password:'', confirm_password:'' });
    } catch(err) { setPwError(err.message); }
    finally { setPwSaving(false); }
  };

  if (loading) return <LoadingSpinner text="Loading profile…" />;

  return (
    <div className="max-w-3xl space-y-6">
      <div>
        <h2 className="page-title">Profile & Settings</h2>
        <p className="page-subtitle">{franchise?.franchise_code}</p>
      </div>

      {/* Franchise Info */}
      <form onSubmit={handleSave} className="card space-y-4">
        <h3 className="font-semibold text-secondary border-b border-outline pb-3">Franchise Information</h3>
        {msg && <div className="p-3 bg-emerald-50 text-emerald-700 text-sm rounded-xl border border-emerald-200">{msg}</div>}
        {error && <div className="p-3 bg-red-50 text-red-700 text-sm rounded-xl border border-red-200">{error}</div>}
        <div className="grid grid-cols-2 gap-4">
          <div><label className="label">Company Name</label><input className="input" value={form.co_name||''} onChange={e=>set('co_name',e.target.value)} required /></div>
          <div><label className="label">Email</label><input className="input" type="email" value={form.email_preferred||''} onChange={e=>set('email_preferred',e.target.value)} /></div>
        </div>
        <div className="border-t border-outline pt-4">
          <p className="label mb-3">Bank Details</p>
          <div className="grid grid-cols-2 gap-4">
            <div><label className="label">Account No</label><input className="input" value={form.bank_account_no||''} onChange={e=>set('bank_account_no',e.target.value)} /></div>
            <div><label className="label">Account Type</label>
              <select className="input" value={form.account_type||''} onChange={e=>set('account_type',e.target.value)}>
                <option value="">Select</option><option>Savings</option><option>Current</option>
              </select>
            </div>
            <div><label className="label">IFSC</label><input className="input font-mono uppercase" value={form.ifsc||''} onChange={e=>set('ifsc',e.target.value.toUpperCase())} /></div>
            <div><label className="label">Branch</label><input className="input" value={form.branch||''} onChange={e=>set('branch',e.target.value)} /></div>
            <div><label className="label">UPI / Mobile</label><input className="input" value={form.mobile_for_pay||''} onChange={e=>set('mobile_for_pay',e.target.value)} /></div>
          </div>
        </div>
        <button type="submit" disabled={saving} className="btn-primary">
          <Save size={15}/> {saving ? 'Saving…' : 'Save Changes'}
        </button>
      </form>

      {/* Change Password */}
      <form onSubmit={handlePwChange} className="card space-y-4">
        <h3 className="font-semibold text-secondary border-b border-outline pb-3 flex items-center gap-2">
          <Lock size={16}/> Change Password
        </h3>
        {pwMsg && <div className="p-3 bg-emerald-50 text-emerald-700 text-sm rounded-xl border border-emerald-200">{pwMsg}</div>}
        {pwError && <div className="p-3 bg-red-50 text-red-700 text-sm rounded-xl border border-red-200">{pwError}</div>}
        <div>
          <label className="label">Current Password</label>
          <input className="input" type="password" value={pwForm.current_password} onChange={e=>setPw('current_password',e.target.value)} required />
        </div>
        <div>
          <label className="label">New Password</label>
          <input className="input" type="password" value={pwForm.new_password} onChange={e=>setPw('new_password',e.target.value)} required minLength={8} />
        </div>
        <div>
          <label className="label">Confirm New Password</label>
          <input className="input" type="password" value={pwForm.confirm_password} onChange={e=>setPw('confirm_password',e.target.value)} required />
        </div>
        <button type="submit" disabled={pwSaving} className="btn-primary">
          <Lock size={15}/> {pwSaving ? 'Changing…' : 'Change Password'}
        </button>
      </form>
    </div>
  );
}
