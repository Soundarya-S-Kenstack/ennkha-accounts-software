import { useEffect, useState } from 'react';
import { Eye, Trash2, X, AlertTriangle, Users as UsersIcon } from 'lucide-react';
import { api } from '../../api/client.js';
import Avatar from '../../components/Avatar.jsx';
import Badge from '../../components/Badge.jsx';
import LoadingSpinner from '../../components/LoadingSpinner.jsx';

function DetailModal({ user, franchise, onClose }) {
  return (
    <div className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/40 backdrop-blur-sm">
      <div className="bg-white rounded-2xl shadow-xl w-full max-w-md">
        <div className="flex items-center justify-between px-5 py-4 border-b border-outline">
          <h3 className="font-semibold text-secondary">User Details</h3>
          <button onClick={onClose} className="w-8 h-8 flex items-center justify-center rounded-lg hover:bg-slate-100 text-slate-500">
            <X size={16} />
          </button>
        </div>

        <div className="p-5 space-y-5">
          {/* Avatar + name */}
          <div className="flex items-center gap-4">
            <Avatar user={user} size={56} />
            <div>
              <div className="font-semibold text-secondary text-base">{user.name}</div>
              <div className="text-sm text-slate-500">{user.email}</div>
              <div className="mt-1"><Badge value={user.role} /></div>
            </div>
          </div>

          {/* Details grid */}
          <div className="bg-slate-50 rounded-xl divide-y divide-slate-100">
            <Row label="Franchise" value={franchise?.co_name || user.franchise_name || '—'} />
            <Row label="Franchise Code" value={franchise?.franchise_code || '—'} mono />
            <Row label="Alpha Code" value={franchise?.alpha_code || '—'} mono />
            <Row label="Joined" value={new Date(user.created_at).toLocaleDateString('en-IN', { day: 'numeric', month: 'long', year: 'numeric' })} />
          </div>

          {/* Franchise bank info if available */}
          {franchise && (franchise.bank_account_no || franchise.ifsc) && (
            <div className="bg-blue-50 rounded-xl px-4 py-3 space-y-1">
              <div className="text-xs font-semibold text-blue-700 uppercase tracking-wider mb-2">Franchise Bank Details</div>
              {franchise.bank_account_no && <Row label="Account No" value={franchise.bank_account_no} mono />}
              {franchise.ifsc          && <Row label="IFSC"       value={franchise.ifsc}            mono />}
              {franchise.branch        && <Row label="Branch"     value={franchise.branch}                />}
            </div>
          )}
        </div>

        <div className="px-5 pb-5">
          <button onClick={onClose} className="btn-secondary w-full">Close</button>
        </div>
      </div>
    </div>
  );
}

function Row({ label, value, mono = false }) {
  return (
    <div className="flex justify-between items-center px-4 py-2.5 text-sm">
      <span className="text-slate-500">{label}</span>
      <span className={`font-medium text-secondary ${mono ? 'font-mono text-xs' : ''}`}>{value || '—'}</span>
    </div>
  );
}

function DeleteAlert({ user, onConfirm, onCancel, deleting }) {
  return (
    <div className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/40 backdrop-blur-sm">
      <div className="bg-white rounded-2xl shadow-xl w-full max-w-sm">
        <div className="p-6 text-center space-y-4">
          <div className="w-14 h-14 rounded-full bg-red-100 flex items-center justify-center mx-auto">
            <AlertTriangle size={24} className="text-error" />
          </div>
          <div>
            <h3 className="font-semibold text-secondary text-lg">Delete User?</h3>
            <p className="text-sm text-slate-500 mt-1">
              This will permanently remove <span className="font-semibold text-secondary">{user.name}</span> ({user.email}) from the system. This cannot be undone.
            </p>
          </div>
          <div className="flex gap-3 pt-2">
            <button onClick={onCancel} disabled={deleting} className="btn-secondary flex-1">Cancel</button>
            <button onClick={onConfirm} disabled={deleting} className="flex-1 btn-primary !bg-error hover:!bg-red-700">
              {deleting ? 'Deleting…' : 'Yes, Delete'}
            </button>
          </div>
        </div>
      </div>
    </div>
  );
}

export default function Users() {
  const [franchises, setFranchises]   = useState([]);
  const [franchiseMap, setFranchiseMap] = useState({});
  const [users, setUsers]             = useState([]);
  const [loading, setLoading]         = useState(true);
  const [search, setSearch]           = useState('');
  const [detailUser, setDetailUser]   = useState(null);
  const [deleteTarget, setDeleteTarget] = useState(null);
  const [deleting, setDeleting]       = useState(false);

  const load = () => {
    setLoading(true);
    api.get('/franchises/all').then(r => {
      const fList = r.data ?? r ?? [];
      setFranchises(fList);
      const map = {};
      fList.forEach(f => { map[f.id] = f; });

      return Promise.all(fList.map(f =>
        api.get(`/franchises/${f.id}/users`).then(res =>
          (res.data ?? []).map(u => ({
            ...u,
            franchise_name: f.co_name,
            franchise_id: f.id,
            franchise_logo: f.co_logo || '',
          }))
        ).catch(() => [])
      )).then(results => {
        setFranchiseMap(map);
        setUsers(results.flat());
      });
    }).catch(() => {}).finally(() => setLoading(false));
  };

  useEffect(() => { load(); }, []);

  const handleDelete = async () => {
    setDeleting(true);
    try {
      await api.delete(`/users/${deleteTarget.id}`);
      setUsers(prev => prev.filter(u => u.id !== deleteTarget.id));
      setDeleteTarget(null);
    } catch (err) {
      alert(err.message);
    } finally {
      setDeleting(false);
    }
  };

  const filtered = search
    ? users.filter(u =>
        u.name.toLowerCase().includes(search.toLowerCase()) ||
        u.email.toLowerCase().includes(search.toLowerCase()) ||
        u.franchise_name?.toLowerCase().includes(search.toLowerCase())
      )
    : users;

  if (loading) return <LoadingSpinner text="Loading users…" />;

  return (
    <>
      <div className="space-y-5">
        <div className="page-header">
          <div>
            <h2 className="page-title">User Management</h2>
            <p className="page-subtitle">{users.length} users across {franchises.length} franchises</p>
          </div>
        </div>

        {/* Search */}
        <div className="relative w-72">
          <UsersIcon size={14} className="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" />
          <input
            className="input pl-9 text-sm"
            placeholder="Search name, email, franchise…"
            value={search}
            onChange={e => setSearch(e.target.value)}
          />
        </div>

        <div className="card p-0 overflow-hidden">
          <table className="w-full text-sm">
            <thead>
              <tr className="border-b border-outline bg-slate-50/60">
                {['User', 'Role', 'Franchise', 'Joined', ''].map(h => (
                  <th key={h} className="px-4 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">{h}</th>
                ))}
              </tr>
            </thead>
            <tbody className="divide-y divide-slate-100">
              {filtered.map(u => (
                <tr key={u.id} className="hover:bg-slate-50/50">
                  <td className="px-4 py-3">
                    <div className="flex items-center gap-3">
                      <Avatar user={u} size={34} />
                      <div>
                        <div className="font-medium text-secondary">{u.name}</div>
                        <div className="text-xs text-slate-400">{u.email}</div>
                      </div>
                    </div>
                  </td>
                  <td className="px-4 py-3"><Badge value={u.role} /></td>
                  <td className="px-4 py-3 text-slate-500 text-xs">{u.franchise_name}</td>
                  <td className="px-4 py-3 text-slate-400 text-xs">{new Date(u.created_at).toLocaleDateString('en-IN')}</td>
                  <td className="px-4 py-3">
                    <div className="flex items-center gap-1">
                      <button
                        onClick={() => setDetailUser(u)}
                        className="w-8 h-8 flex items-center justify-center rounded-lg hover:bg-slate-100 text-slate-500 hover:text-primary transition-colors"
                        title="View details"
                      >
                        <Eye size={15} />
                      </button>
                      <button
                        onClick={() => setDeleteTarget(u)}
                        className="w-8 h-8 flex items-center justify-center rounded-lg hover:bg-red-50 text-slate-400 hover:text-error transition-colors"
                        title="Delete user"
                      >
                        <Trash2 size={15} />
                      </button>
                    </div>
                  </td>
                </tr>
              ))}
              {filtered.length === 0 && (
                <tr>
                  <td colSpan={5} className="px-4 py-12 text-center text-slate-400">No users found</td>
                </tr>
              )}
            </tbody>
          </table>
        </div>
      </div>

      {detailUser && (
        <DetailModal
          user={detailUser}
          franchise={franchiseMap[detailUser.franchise_id]}
          onClose={() => setDetailUser(null)}
        />
      )}

      {deleteTarget && (
        <DeleteAlert
          user={deleteTarget}
          onConfirm={handleDelete}
          onCancel={() => setDeleteTarget(null)}
          deleting={deleting}
        />
      )}
    </>
  );
}
