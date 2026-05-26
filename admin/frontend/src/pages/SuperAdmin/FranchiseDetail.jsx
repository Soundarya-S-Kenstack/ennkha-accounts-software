import { useEffect, useRef, useState } from 'react';
import { useParams, Link } from 'react-router-dom';
import { ArrowLeft, Users, Receipt, TrendingUp, Plus, Edit3, Save, X, ImagePlus, Stamp } from 'lucide-react';
import { api } from '../../api/client.js';
import StatCard from '../../components/StatCard.jsx';
import Badge from '../../components/Badge.jsx';
import LoadingSpinner from '../../components/LoadingSpinner.jsx';
import Modal from '../../components/Modal.jsx';
import { compressImageToWebp } from '../../utils/imageCompression.js';

function LogoBadge({ logoUrl, alphaCode, size = 64 }) {
  const [broken, setBroken] = useState(false);
  if (logoUrl && !broken) {
    return (
      <img
        src={logoUrl}
        alt="logo"
        className="rounded-xl object-contain border border-outline bg-white"
        style={{ width: size, height: size }}
        onError={() => setBroken(true)}
      />
    );
  }
  const code = (alphaCode || '??').toUpperCase().slice(0, 3);
  return (
    <div
      className="rounded-xl flex items-center justify-center shrink-0 font-bold text-white bg-primary"
      style={{ width: size, height: size, fontSize: Math.round(size * 0.28) }}
    >
      {code}
    </div>
  );
}

const fmt = n => '₹' + Number(n||0).toLocaleString('en-IN');

function AddUserModal({ franchiseId, onSave, onClose }) {
  const [form, setForm] = useState({ name:'', email:'', password:'', role:'franchise_admin' });
  const [saving, setSaving] = useState(false);
  const [error, setError] = useState('');
  const set = (k,v) => setForm(f=>({...f,[k]:v}));

  const handleSubmit = async (e) => {
    e.preventDefault(); setSaving(true); setError('');
    try {
      await api.post(`/franchises/${franchiseId}/users`, form);
      onSave();
    } catch(err) { setError(err.message); }
    finally { setSaving(false); }
  };

  return (
    <form onSubmit={handleSubmit} className="space-y-4">
      {error && <div className="p-3 bg-red-50 text-red-700 text-sm rounded-xl border border-red-200">{error}</div>}
      <div><label className="label">Name</label><input className="input" value={form.name} onChange={e=>set('name',e.target.value)} required /></div>
      <div><label className="label">Email</label><input className="input" type="email" value={form.email} onChange={e=>set('email',e.target.value)} required /></div>
      <div><label className="label">Password</label><input className="input" type="password" value={form.password} onChange={e=>set('password',e.target.value)} required minLength={8} /></div>
      <div>
        <label className="label">Role</label>
        <select className="input" value={form.role} onChange={e=>set('role',e.target.value)}>
          <option value="franchise_admin">Franchise Admin</option>
          <option value="staff">Staff</option>
        </select>
      </div>
      <div className="flex gap-3 pt-2">
        <button type="button" onClick={onClose} className="btn-secondary flex-1 justify-center">Cancel</button>
        <button type="submit" disabled={saving} className="btn-primary flex-1 justify-center">{saving ? 'Creating…':'Create User'}</button>
      </div>
    </form>
  );
}

export default function FranchiseDetail() {
  const { id } = useParams();
  const logoRef = useRef(null);
  const sealRef = useRef(null);
  const [franchise, setFranchise]         = useState(null);
  const [users, setUsers]                 = useState([]);
  const [loading, setLoading]             = useState(true);
  const [editing, setEditing]             = useState(false);
  const [form, setForm]                   = useState({});
  const [saving, setSaving]               = useState(false);
  const [userModal, setUserModal]         = useState(false);
  const [logoUploading, setLogoUploading] = useState(false);
  const [sealUploading, setSealUploading] = useState(false);
  const [logoError, setLogoError]         = useState('');
  const [sealError, setSealError]         = useState('');

  const load = () => {
    Promise.all([
      api.get(`/franchises/${id}`),
      api.get(`/franchises/${id}/users`),
    ]).then(([f, u]) => {
      setFranchise(f?.data ?? null);
      setForm(f?.data ?? {});
      setUsers(u?.data ?? []);
    }).catch(() => {}).finally(() => setLoading(false));
  };
  useEffect(() => { load(); }, [id]);

  const handleSave = async () => {
    setSaving(true);
    try {
      await api.put(`/franchises/${id}`, form);
      setEditing(false);
      load();
    } finally { setSaving(false); }
  };

  const handleLogoChange = async (e) => {
    const file = e.target.files?.[0];
    if (!file) return;
    setLogoUploading(true); setLogoError('');
    try {
      const token = localStorage.getItem('ennkha_token');
      const fd = new FormData();
      fd.append('logo', await compressImageToWebp(file));
      const res = await fetch(`/api/franchises/${id}/logo`, {
        method: 'POST',
        headers: token ? { Authorization: `Bearer ${token}` } : {},
        body: fd,
      });
      const data = await res.json();
      if (!res.ok) throw new Error(data.error || 'Upload failed');
      setFranchise(prev => ({ ...prev, co_logo: data.data.logo_url }));
    } catch (err) { setLogoError(err.message); }
    finally { setLogoUploading(false); e.target.value = ''; }
  };

  const handleSealChange = async (e) => {
    const file = e.target.files?.[0];
    if (!file) return;
    setSealUploading(true); setSealError('');
    try {
      const token = localStorage.getItem('ennkha_token');
      const fd = new FormData();
      fd.append('seal', await compressImageToWebp(file));
      const res = await fetch(`/api/franchises/${id}/seal`, {
        method: 'POST',
        headers: token ? { Authorization: `Bearer ${token}` } : {},
        body: fd,
      });
      const data = await res.json();
      if (!res.ok) throw new Error(data.error || 'Upload failed');
      setFranchise(prev => ({ ...prev, signed_seal: data.data.seal_url }));
    } catch (err) { setSealError(err.message); }
    finally { setSealUploading(false); e.target.value = ''; }
  };

  if (loading) return <LoadingSpinner text="Loading franchise…" />;
  if (!franchise) return <div className="text-center py-12 text-slate-500">Franchise not found</div>;

  return (
    <div className="space-y-6">
      <div className="flex flex-col gap-3 sm:flex-row sm:items-center">
        {/* Identity: Back + Logo + Name */}
        <div className="flex items-center gap-3 flex-1 min-w-0">
          <Link to="/super/franchises" className="btn-ghost py-2 px-3 shrink-0">
            <ArrowLeft size={16} /> Back
          </Link>

          <div className="relative shrink-0">
            <LogoBadge logoUrl={franchise.co_logo} alphaCode={franchise.alpha_code} size={52} />
            <button
              onClick={() => logoRef.current?.click()}
              disabled={logoUploading}
              className="absolute -bottom-1 -right-1 w-5 h-5 rounded-full bg-primary text-white flex items-center justify-center shadow-md hover:bg-primary/90 transition-colors"
              title="Upload logo"
            >
              <ImagePlus size={10} />
            </button>
            <input ref={logoRef} type="file" accept="image/jpeg,image/png,image/webp" className="hidden" onChange={handleLogoChange} />
          </div>

          <div className="relative shrink-0">
            <LogoBadge logoUrl={franchise.signed_seal} alphaCode={franchise.alpha_code} size={52} />
            <button
              onClick={() => sealRef.current?.click()}
              disabled={sealUploading}
              className="absolute -bottom-1 -right-1 w-5 h-5 rounded-full bg-primary text-white flex items-center justify-center shadow-md hover:bg-primary/90 transition-colors"
              title="Upload signed seal"
            >
              <Stamp size={10} />
            </button>
            <input ref={sealRef} type="file" accept="image/jpeg,image/png,image/webp" className="hidden" onChange={handleSealChange} />
          </div>

          <div className="min-w-0">
            <h2 className="page-title truncate">{franchise.co_name}</h2>
            <p className="text-sm text-slate-500 font-mono">{franchise.franchise_code}</p>
            {logoUploading && <p className="text-xs text-primary">Uploading logo…</p>}
            {logoError    && <p className="text-xs text-error">{logoError}</p>}
            {sealUploading && <p className="text-xs text-primary">Uploading seal...</p>}
            {sealError    && <p className="text-xs text-error">{sealError}</p>}
          </div>
        </div>

        {/* Actions: Badge + Edit */}
        <div className="flex items-center gap-2 shrink-0 sm:ml-0 pl-1 sm:pl-0">
          <Badge value={franchise.status} />
          {!editing ? (
            <button onClick={() => setEditing(true)} className="btn-secondary">
              <Edit3 size={15} /> Edit
            </button>
          ) : (
            <div className="flex gap-2">
              <button onClick={() => setEditing(false)} className="btn-secondary"><X size={15} /> Cancel</button>
              <button onClick={handleSave} disabled={saving} className="btn-primary"><Save size={15} /> {saving ? 'Saving…' : 'Save'}</button>
            </div>
          )}
        </div>
      </div>

      <div className="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <StatCard title="Total Clients"       value={franchise.client_count}           icon={Users}     color="blue" />
        <StatCard title="Total Revenue"       value={fmt(franchise.total_revenue)}     icon={TrendingUp} color="green" />
        <StatCard title="Unpaid Invoices"     value={franchise.unpaid_invoices}         icon={Receipt}   color="amber" />
      </div>

      <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {/* Franchise Info */}
        <div className="card">
          <h3 className="font-semibold text-secondary mb-4">Franchise Details</h3>
          <div className="space-y-3 text-sm">
            {[
              ['Company Name', 'co_name'],
              ['Email', 'email_preferred'],
              ['Address', 'address'],
              ['District Code', 'district_code'],
              ['Alpha Code', 'alpha_code'],
              ['Year-Month', 'year_month'],
            ].map(([label, key]) => (
              <div key={key} className="flex items-center gap-4">
                <span className="w-36 text-slate-500 shrink-0">{label}</span>
                {editing && ['co_name','email_preferred','address'].includes(key) ? (
                  <input className="input flex-1 py-1.5" value={form[key]||''} onChange={e => setForm(f=>({...f,[key]:e.target.value}))} />
                ) : (
                  <span className="font-medium text-secondary">{franchise[key] || '—'}</span>
                )}
              </div>
            ))}
            <div className="flex items-center gap-4">
              <span className="w-36 text-slate-500 shrink-0">Status</span>
              {editing ? (
                <select className="input flex-1 py-1.5" value={form.status} onChange={e => setForm(f=>({...f,status:e.target.value}))}>
                  <option value="active">Active</option>
                  <option value="inactive">Inactive</option>
                </select>
              ) : <Badge value={franchise.status} />}
            </div>
          </div>
        </div>

        {/* Bank Info */}
        <div className="card">
          <h3 className="font-semibold text-secondary mb-4">Bank & Payment Details</h3>
          <div className="space-y-3 text-sm">
            {[
              ['Account No', 'bank_account_no'],
              ['Account Type', 'account_type'],
              ['IFSC', 'ifsc'],
              ['Branch', 'branch'],
              ['UPI / Mobile', 'mobile_for_pay'],
            ].map(([label, key]) => (
              <div key={key} className="flex items-center gap-4">
                <span className="w-36 text-slate-500 shrink-0">{label}</span>
                {editing ? (
                  <input className="input flex-1 py-1.5" value={form[key]||''} onChange={e => setForm(f=>({...f,[key]:e.target.value}))} />
                ) : (
                  <span className="font-medium text-secondary">{franchise[key] || '—'}</span>
                )}
              </div>
            ))}
          </div>
        </div>
      </div>

      {/* Users */}
      <div className="card p-0 overflow-hidden">
        <div className="px-5 py-4 border-b border-outline flex items-center justify-between">
          <h3 className="font-semibold text-secondary">Franchise Users ({users.length})</h3>
          <button onClick={() => setUserModal(true)} className="btn-primary text-xs py-2 px-3">
            <Plus size={14} /> Add User
          </button>
        </div>
        <table className="w-full text-sm">
          <thead><tr className="border-b border-outline bg-slate-50/60">
            {['Name','Email','Role','Joined'].map(h => (
              <th key={h} className="px-4 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">{h}</th>
            ))}
          </tr></thead>
          <tbody className="divide-y divide-slate-50">
            {users.map(u => (
              <tr key={u.id} className="hover:bg-slate-50/50">
                <td className="px-4 py-3 font-medium">{u.name}</td>
                <td className="px-4 py-3 text-slate-500">{u.email}</td>
                <td className="px-4 py-3"><Badge value={u.role} /></td>
                <td className="px-4 py-3 text-slate-400 text-xs">{new Date(u.created_at).toLocaleDateString('en-IN')}</td>
              </tr>
            ))}
            {users.length === 0 && (
              <tr><td colSpan={4} className="px-4 py-8 text-center text-slate-400">No users yet</td></tr>
            )}
          </tbody>
        </table>
      </div>

      <Modal open={userModal} onClose={() => setUserModal(false)} title="Add Franchise User">
        <AddUserModal franchiseId={id} onSave={() => { setUserModal(false); load(); }} onClose={() => setUserModal(false)} />
      </Modal>
    </div>
  );
}
