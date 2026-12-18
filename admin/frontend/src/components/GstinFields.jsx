import { Plus, Trash2, Star, CheckCircle2 } from 'lucide-react';
import { gstinError, gstStateName, normalizeId } from '../utils/validators.js';

export const emptyGstin = () => ({ gstin: '', trade_name: '', is_primary: 0 });

/** Normalizes GSTIN rows coming back from the API into form state. */
export function normalizeGstins(source) {
  const rows = Array.isArray(source?.gstins) ? source.gstins : [];
  if (rows.length) {
    return rows.map(r => ({
      id: r.id,
      gstin: r.gstin || '',
      trade_name: r.trade_name || '',
      is_primary: Number(r.is_primary) ? 1 : 0,
    }));
  }
  // Fall back to the legacy single GST field
  if (source?.gst) return [{ gstin: source.gst, trade_name: '', is_primary: 1 }];
  return [];
}

/** Strips blank rows and guarantees exactly one primary before submitting. */
export function serializeGstins(rows) {
  const filled = (rows || []).filter(r => normalizeId(r.gstin));
  if (!filled.length) return [];
  const primaryIdx = Math.max(0, filled.findIndex(r => r.is_primary));
  return filled.map((r, i) => ({
    gstin: normalizeId(r.gstin),
    trade_name: r.trade_name?.trim() || null,
    is_primary: i === primaryIdx ? 1 : 0,
  }));
}

/**
 * Repeating GSTIN input — a company may hold one GST registration per state,
 * so any number of GSTINs can be attached, with one marked primary.
 */
export default function GstinFields({ value = [], onChange, errors = {} }) {
  const rows = value.length ? value : [emptyGstin()];

  const update = (idx, patch) =>
    onChange(rows.map((r, i) => (i === idx ? { ...r, ...patch } : r)));

  const add = () => onChange([...rows, emptyGstin()]);

  const remove = (idx) => {
    const next = rows.filter((_, i) => i !== idx);
    // Never leave the list without a primary
    if (next.length && !next.some(r => r.is_primary)) next[0].is_primary = 1;
    onChange(next.length ? next : [emptyGstin()]);
  };

  const setPrimary = (idx) =>
    onChange(rows.map((r, i) => ({ ...r, is_primary: i === idx ? 1 : 0 })));

  return (
    <div className="space-y-3">
      {rows.map((row, idx) => {
        const gst   = normalizeId(row.gstin);
        const err   = errors[`gstins.${idx}`] || (gst ? gstinError(gst) : '');
        const state = !err && gst ? gstStateName(gst) : '';
        const isPrimary = Boolean(row.is_primary) || (rows.length === 1 && Boolean(gst));

        return (
          <div key={idx} className="rounded-xl border border-outline bg-white p-3">
            <div className="flex flex-col gap-3 sm:flex-row sm:items-start">
              <div className="flex-1 min-w-0">
                <input
                  className={`input font-mono uppercase ${err ? 'border-red-300 bg-red-50' : ''}`}
                  maxLength={15}
                  value={row.gstin}
                  onChange={e => update(idx, { gstin: e.target.value.toUpperCase() })}
                  placeholder="22AAAAA0000A1Z5"
                  aria-label={`GST number ${idx + 1}`}
                  aria-invalid={Boolean(err)}
                />
                {err && <p className="mt-1 text-xs font-medium text-error">{err}</p>}
                {state && (
                  <p className="mt-1 flex items-center gap-1 text-xs text-emerald-600">
                    <CheckCircle2 size={12} /> Valid · {state}
                  </p>
                )}
              </div>

              <input
                className="input sm:w-44"
                value={row.trade_name}
                onChange={e => update(idx, { trade_name: e.target.value })}
                placeholder="Label (optional)"
                aria-label={`GST label ${idx + 1}`}
              />

              <div className="flex items-center gap-1 shrink-0">
                <button
                  type="button"
                  onClick={() => setPrimary(idx)}
                  title={isPrimary ? 'Primary GST number' : 'Set as primary'}
                  aria-pressed={isPrimary}
                  className={`flex h-9 w-9 items-center justify-center rounded-lg border transition-colors
                    ${isPrimary
                      ? 'border-amber-200 bg-amber-50 text-amber-500'
                      : 'border-outline text-slate-300 hover:text-amber-400 hover:border-amber-200'}`}
                >
                  <Star size={15} fill={isPrimary ? 'currentColor' : 'none'} />
                </button>
                <button
                  type="button"
                  onClick={() => remove(idx)}
                  title="Remove this GST number"
                  aria-label={`Remove GST number ${idx + 1}`}
                  className="flex h-9 w-9 items-center justify-center rounded-lg border border-outline text-slate-400 transition-colors hover:border-red-200 hover:bg-red-50 hover:text-error"
                >
                  <Trash2 size={15} />
                </button>
              </div>
            </div>
          </div>
        );
      })}

      <button type="button" onClick={add} className="btn-secondary text-sm">
        <Plus size={15} /> GST Number
      </button>
      <p className="text-xs text-slate-400">
        Add one GSTIN per state the company is registered in. The starred entry is used on invoices and quotations.
      </p>
    </div>
  );
}
