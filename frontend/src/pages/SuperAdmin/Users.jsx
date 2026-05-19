import { useEffect, useState } from 'react';
import { api } from '../../api/client.js';
import Badge from '../../components/Badge.jsx';
import LoadingSpinner from '../../components/LoadingSpinner.jsx';

export default function Users() {
  const [franchises, setFranchises] = useState([]);
  const [users, setUsers]           = useState([]);
  const [loading, setLoading]       = useState(true);

  useEffect(() => {
    api.get('/franchises/all').then(r => {
      setFranchises(r.data);
      return Promise.all(r.data.map(f => api.get(`/franchises/${f.id}/users`)));
    }).then(results => {
      const all = results.flatMap((r, i) => r.data.map(u => ({ ...u, franchise_name: franchises[i]?.co_name })));
      setUsers(all);
    }).catch(() => {}).finally(() => setLoading(false));
  }, []);

  if (loading) return <LoadingSpinner text="Loading users…" />;

  return (
    <div className="space-y-5">
      <div className="page-header">
        <div>
          <h2 className="page-title">User Management</h2>
          <p className="page-subtitle">All franchise users across the network</p>
        </div>
      </div>

      <div className="card p-0 overflow-hidden">
        <table className="w-full text-sm">
          <thead>
            <tr className="border-b border-outline bg-slate-50/60">
              {['Name','Email','Role','Franchise','Joined'].map(h => (
                <th key={h} className="px-4 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">{h}</th>
              ))}
            </tr>
          </thead>
          <tbody className="divide-y divide-slate-50">
            {users.map(u => (
              <tr key={u.id} className="hover:bg-slate-50/50">
                <td className="px-4 py-3.5 font-medium text-secondary">{u.name}</td>
                <td className="px-4 py-3.5 text-slate-500">{u.email}</td>
                <td className="px-4 py-3.5"><Badge value={u.role} /></td>
                <td className="px-4 py-3.5 text-slate-500">{u.franchise_name}</td>
                <td className="px-4 py-3.5 text-slate-400 text-xs">{new Date(u.created_at).toLocaleDateString('en-IN')}</td>
              </tr>
            ))}
            {users.length === 0 && (
              <tr><td colSpan={5} className="px-4 py-12 text-center text-slate-400">No users found</td></tr>
            )}
          </tbody>
        </table>
      </div>
    </div>
  );
}
