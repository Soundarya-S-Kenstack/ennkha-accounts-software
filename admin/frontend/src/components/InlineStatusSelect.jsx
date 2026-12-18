import { useState } from 'react';
import { Loader2 } from 'lucide-react';
import Badge from './Badge.jsx';

const badgeClass = {
  paid: 'badge-success', unpaid: 'badge-error', partial: 'badge-warning',
  draft: 'badge-neutral', sent: 'badge-info', accepted: 'badge-success',
  rejected: 'badge-error', converted: 'badge-neutral',
};

/**
 * Inline-editable status cell. Renders a read-only Badge when `disabled`,
 * otherwise a select styled like the badge that saves on change.
 *
 * Props:
 *   value    – current status
 *   options  – [{ value, label }] choices offered in the dropdown
 *   disabled – true to render read-only (locked record / no permission)
 *   onSave   – async (newValue) => void; rejecting reverts the selection
 */
export default function InlineStatusSelect({ value, options, disabled, onSave }) {
  const [saving, setSaving] = useState(false);

  if (disabled) return <Badge value={value} />;

  const handleChange = async (e) => {
    const next = e.target.value;
    if (next === value) return;
    setSaving(true);
    try {
      await onSave(next);
    } catch (err) {
      alert(err.message);
    } finally {
      setSaving(false);
    }
  };

  return (
    <div className="flex items-center gap-1.5">
      <select
        value={value}
        onChange={handleChange}
        disabled={saving}
        className={`text-xs font-semibold rounded-lg border-0 py-1 pl-2 pr-6 cursor-pointer disabled:opacity-50 disabled:cursor-wait ${badgeClass[value] || 'badge-neutral'}`}
      >
        {options.map(o => (
          <option key={o.value} value={o.value}>{o.label}</option>
        ))}
      </select>
      {saving && <Loader2 size={12} className="animate-spin text-slate-400" />}
    </div>
  );
}
