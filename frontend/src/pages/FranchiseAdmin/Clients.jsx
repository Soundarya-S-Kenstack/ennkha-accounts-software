import { useState } from 'react';
import { Link } from 'react-router-dom';
import { Plus, Search, ExternalLink, User } from 'lucide-react';
import { usePaginated } from '../../hooks/useApi.js';
import DataTable from '../../components/DataTable.jsx';

export default function Clients() {
  const [search, setSearch] = useState('');
  const { data, meta, loading, page, setPage } = usePaginated('/clients', { search });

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
    { key: 'type_of_org', label: 'Type', render: v => v || '—' },
    { key: 'pan', label: 'PAN', render: v => v ? <span className="font-mono text-xs">{v}</span> : '—' },
    { key: 'gst', label: 'GST', render: v => v ? <span className="font-mono text-xs">{v}</span> : '—' },
    { key: 'mobile', label: 'Mobile', render: v => v || '—' },
    { key: 'district', label: 'District', render: v => v || '—' },
    {
      key: 'id', label: '',
      render: (_, row) => (
        <Link to={`/clients/${row.id}`} className="btn-ghost text-xs py-1.5 px-3">
          <ExternalLink size={13} /> View
        </Link>
      ),
    },
  ];

  return (
    <div className="space-y-5">
      <div className="page-header">
        <div>
          <h2 className="page-title">Client Master File</h2>
          <p className="page-subtitle">{meta?.total ?? 0} clients registered</p>
        </div>
        <Link to="/clients/new" className="btn-primary">
          <Plus size={16} /> Add Client
        </Link>
      </div>

      <div className="relative w-full sm:max-w-sm">
        <Search size={16} className="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" />
        <input
          className="input pl-9"
          placeholder="Search by name, PAN, GST, ref no…"
          value={search}
          onChange={e => setSearch(e.target.value)}
        />
      </div>

      <DataTable
        columns={columns}
        data={data}
        loading={loading}
        pagination={meta}
        onPageChange={setPage}
        emptyMessage="No clients found. Add your first client to get started."
      />
    </div>
  );
}
