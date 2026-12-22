import { useEffect, useState } from 'react';
import { useParams, Link } from 'react-router-dom';
import { ArrowLeft, Edit3, Eye, EyeOff, Plus } from 'lucide-react';
import { api } from '../../api/client.js';
import Badge from '../../components/Badge.jsx';
import LoadingSpinner from '../../components/LoadingSpinner.jsx';

const fmt = n => '\u20B9' + Number(n || 0).toLocaleString('en-IN');

function InfoRow({ label, value }) {
  return (
    <div className="flex items-start gap-3 py-2 border-b border-slate-50 last:border-0">
      <span className="w-24 sm:w-36 text-xs text-slate-500 uppercase tracking-wide shrink-0 pt-0.5">{label}</span>
      <span className="text-sm font-medium text-secondary break-all">{value || '\u2014'}</span>
    </div>
  );
}

export default function ClientDetail() {
  const { id } = useParams();
  const [client, setClient]   = useState(null);
  const [history, setHistory] = useState({ quotations: [], invoices: [] });
  const [loading, setLoading] = useState(true);
  const [showPw, setShowPw]   = useState(false);

  useEffect(() => {
    Promise.all([
      api.get(`/clients/${id}`),
      api.get(`/clients/${id}/history`),
    ]).then(([c, h]) => {
      setClient(c?.data ?? null);
      setHistory(h?.data ?? { quotations: [], invoices: [] });
    }).catch(() => {}).finally(() => setLoading(false));
  }, [id]);

  if (loading) return <LoadingSpinner text="Loading clientÃ¢â‚¬Â¦" />;
  if (!client) return <div className="text-center py-12 text-slate-500">Client not found</div>;

  return (
    <div className="space-y-6 max-w-5xl">
      <div className="flex flex-wrap items-center gap-3">
        <Link to="/clients" className="btn-ghost py-2 px-3 shrink-0"><ArrowLeft size={16}/> Back</Link>
        <div className="flex-1 min-w-0">
          <h2 className="page-title">{client.name}</h2>
          <p className="text-sm font-mono text-slate-500">{client.client_ref_no}</p>
        </div>
        <div className="flex items-center gap-2 shrink-0">
          <Link to={`/clients/${id}/edit`} className="btn-secondary"><Edit3 size={15}/> Edit</Link>
          <Link to={`/invoices/new?client_id=${id}`} className="btn-primary"><Plus size={15}/> New Invoice</Link>
        </div>
      </div>

      <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {/* Basic Info */}
        <div className="card lg:col-span-2 space-y-0">
          <h3 className="font-semibold text-secondary pb-3 border-b border-outline mb-3">Client Information</h3>
          <InfoRow label="Type"          value={client.type_of_org} />
          <InfoRow
  label="Date of Birth"
  value={client.date_of_birth
    ? new Date(client.date_of_birth).toLocaleDateString('en-IN')
    : null}
/>
          <InfoRow label="PAN"           value={client.pan} />
          <InfoRow label="Aadhaar"       value={client.aadhaar} />
          <InfoRow label="TAN"           value={client.tan} />
          <InfoRow
            label={`GST Number${(client.gstins?.length ?? 0) > 1 ? 's' : ''}`}
            value={client.gstins?.length
              ? client.gstins.map(g => g.gstin + (Number(g.is_primary) ? ' (Primary)' : '')).join(', ')
              : client.gst}
          />
          <InfoRow label="Mobile"        value={client.mobile} />
          <InfoRow label="Email"         value={client.email} />
          <div className="flex items-start gap-3 py-2">
            <span className="w-24 sm:w-36 text-xs text-slate-500 uppercase tracking-wide shrink-0 pt-0.5">IT Password</span>
            <div className="flex items-center gap-2">
              <span className="text-sm font-mono text-secondary">
                {showPw ? (client.it_password || '\u2014') : (client.it_password ? '\u2022\u2022\u2022\u2022\u2022\u2022\u2022\u2022' : '\u2014')}
              </span>
              {client.it_password && (
                <button onClick={() => setShowPw(s=>!s)} className="text-slate-400 hover:text-slate-600">
                  {showPw ? <EyeOff size={14}/> : <Eye size={14}/>}
                </button>
              )}
            </div>
          </div>
        </div>

        {/* Address & Notes */}
        <div className="space-y-4">
          <div className="card">
            <h3 className="font-semibold text-secondary pb-3 border-b border-outline mb-3">Address</h3>
            <div className="text-sm text-secondary space-y-1">
              {[client.address_line1, client.address_line2, client.address_line3].filter(Boolean).map((l,i) => <div key={i}>{l}</div>)}
              {(client.district || client.state) && <div>{[client.district, client.state].filter(Boolean).join(', ')}</div>}
              {client.pin_code && <div>PIN: {client.pin_code}</div>}
              {client.country && <div>{client.country}</div>}
            </div>
          </div>
          {client.reference_note && (
            <div className="card">
              <h3 className="font-semibold text-secondary pb-3 border-b border-outline mb-3">Notes</h3>
              <p className="text-sm text-slate-600 whitespace-pre-line">{client.reference_note}</p>
            </div>
          )}
        </div>
      </div>

      {/* Invoices */}
      <div className="card p-0 overflow-hidden">
        <div className="px-5 py-4 border-b border-outline flex items-center justify-between">
          <h3 className="font-semibold text-secondary">Invoices ({history.invoices.length})</h3>
          <Link to={`/invoices/new?client_id=${id}`} className="btn-ghost text-xs py-1.5 px-3"><Plus size={13}/> New</Link>
        </div>
        <div className="overflow-x-auto">
        <table className="w-full text-sm">
          <thead><tr className="border-b border-outline bg-slate-50/60">
            {['Invoice No','Amount','Status','Due Date','Created'].map(h=>(
              <th key={h} className="px-4 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">{h}</th>
            ))}
          </tr></thead>
          <tbody className="divide-y divide-slate-50">
            {history.invoices.map(inv => (
              <tr key={inv.id} className="hover:bg-slate-50/50">
                <td className="px-4 py-3 font-mono text-xs text-primary">{inv.invoice_no}</td>
                <td className="px-4 py-3 font-semibold">{fmt(inv.total_amount)}</td>
                <td className="px-4 py-3"><Badge value={inv.payment_status}/></td>
                <td className="px-4 py-3 text-xs text-slate-500">{inv.due_date ? new Date(inv.due_date).toLocaleDateString('en-IN') : '\u2014'}</td>
                <td className="px-4 py-3 text-xs text-slate-400">{new Date(inv.created_at).toLocaleDateString('en-IN')}</td>
              </tr>
            ))}
            {history.invoices.length===0 && <tr><td colSpan={5} className="px-4 py-6 text-center text-slate-400">No invoices</td></tr>}
          </tbody>
        </table>
        </div>
      </div>

      {/* Quotations */}
      <div className="card p-0 overflow-hidden">
        <div className="px-5 py-4 border-b border-outline flex items-center justify-between">
          <h3 className="font-semibold text-secondary">Quotations ({history.quotations.length})</h3>
          <Link to={`/quotations/new?client_id=${id}`} className="btn-ghost text-xs py-1.5 px-3"><Plus size={13}/> New</Link>
        </div>
        <div className="overflow-x-auto">
        <table className="w-full text-sm">
          <thead><tr className="border-b border-outline bg-slate-50/60">
            {['Quotation No','Service','Amount','Status','Valid Until'].map(h=>(
              <th key={h} className="px-4 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">{h}</th>
            ))}
          </tr></thead>
          <tbody className="divide-y divide-slate-50">
            {history.quotations.map(qt => (
              <tr key={qt.id} className="hover:bg-slate-50/50">
                <td className="px-4 py-3 font-mono text-xs text-primary">{qt.quotation_no}</td>
                <td className="px-4 py-3">{qt.service_type || '\u2014'}</td>
                <td className="px-4 py-3 font-semibold">{fmt(qt.total_amount)}</td>
                <td className="px-4 py-3"><Badge value={qt.status}/></td>
                <td className="px-4 py-3 text-xs text-slate-500">{qt.valid_until ? new Date(qt.valid_until).toLocaleDateString('en-IN') : '\u2014'}</td>
              </tr>
            ))}
            {history.quotations.length===0 && <tr><td colSpan={5} className="px-4 py-6 text-center text-slate-400">No quotations</td></tr>}
          </tbody>
        </table>
        </div>
      </div>
    </div>
  );
}

