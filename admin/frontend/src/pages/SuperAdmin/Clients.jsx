import { useState } from 'react';
import { Link } from 'react-router-dom';
import { Plus, Search, ExternalLink } from 'lucide-react';
import { usePaginated, useApi } from '../../hooks/useApi.js';
import { useAuth } from '../../context/AuthContext.jsx';
import DataTable from '../../components/DataTable.jsx';

export default function SuperAdminClients({ scope = 'my' }) {
  const { user } = useAuth();
  const isMyView = scope === 'my';
  const [franchiseId, setFranchiseId] = useState('');
  const [search, setSearch]           = useState('');

  const { data: franchises } = useApi('/franchises/all');

  // Only fetch once user is loaded to avoid sending undefined/null params.
  // For "My Clients": scope by the super admin's own franchise_id.
  // For "Franchise Clients": scope by the selected franchise filter.
  const queryParams = {
    ...(isMyView && user?.franchise_id ? { franchise_id: user.franchise_id } : {}),
    ...(!isMyView && franchiseId ? { franchise_id: franchiseId } : {}),
    ...(search ? { search } : {}),
  };

  const { data, meta, loading, page, setPage } = usePaginated('/clients', queryParams, { enabled: !!user });

  const columns = [
    {
      key: 'name', label: 'Client',
      render: (v, row) => (
        <div>
          <div className="font-medium text-secondary">{v}</div>
          <div className="text-xs text-slate-400 font-mono">{row.client_ref_no}</div>
        </div>
      ),
    },
    ...(!isMyView ? [{
      key: 'franchise_name', label: 'Franchise',
      render: v => <span className="text-xs font-medium text-slate-600">{v || '—'}</span>,
    }] : []),
    { key: 'type_of_org', label: 'Type',     render: v => v || '—' },
    { key: 'pan',         label: 'PAN',      render: v => v ? <span className="font-mono text-xs">{v}</span> : '—' },
    { key: 'mobile',      label: 'Mobile',   render: v => v || '—' },
    { key: 'district',    label: 'District', render: v => v || '—' },
    {
      key: 'id', label: '',
      render: (_, row) => (
        <Link to={`/super/clients/${row.id}`} className="btn-ghost text-xs py-1.5 px-3">
          <ExternalLink size={13} /> View
        </Link>
      ),
    },
  ];

  return (
    <div className="space-y-5">
      <div className="page-header">
        <div>
          <h2 className="page-title">{isMyView ? 'My Clients' : 'Franchise Clients'}</h2>
          <p className="page-subtitle">
            {meta?.total ?? 0} {isMyView ? 'clients in your franchise' : 'clients across all franchises'}
          </p>
        </div>
        {isMyView && (
          <Link to="/super/clients/new" className="btn-primary">
            <Plus size={16} /> Add Client
          </Link>
        )}
      </div>

      <div className="flex flex-wrap gap-3">
        <div className="relative w-full sm:w-56">
          <Search size={14} className="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" />
          <input
            className="input pl-9 text-sm"
            placeholder="Search by name, PAN, GST, ref no…"
            value={search}
            onChange={e => { setSearch(e.target.value); setPage(1); }}
          />
        </div>
        {!isMyView && (
          <select
            className="input w-full sm:w-52"
            value={franchiseId}
            onChange={e => { setFranchiseId(e.target.value); setPage(1); }}
          >
            <option value="">All Franchises</option>
            {(franchises ?? []).map(f => (
              <option key={f.id} value={f.id}>{f.co_name}</option>
            ))}
          </select>
        )}
      </div>

      <DataTable
        columns={columns}
        data={data}
        loading={loading}
        pagination={meta}
        onPageChange={setPage}
        emptyMessage="No clients found."
      />
    </div>
  );
}
