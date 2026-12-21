
import { useState } from 'react';
import { FileText, Download, Loader2 } from 'lucide-react';
import { openPdf, downloadPdf } from '../api/client.js';

export default function DocActions({ path, filename, children }) {
  const [busy, setBusy] = useState(null);

  const run = async (action, fn) => {
    setBusy(action);
    try {
      await fn();
    } catch (e) {
      alert(e.message);
    } finally {
      setBusy(null);
    }
  };

  const btn = (action, icon, title, fn) => (
    <button
      onClick={() => run(action, fn)}
      disabled={busy !== null}
      title={title}
      className="w-8 h-8 flex items-center justify-center rounded-lg text-slate-400 hover:text-primary hover:bg-primary-50 disabled:opacity-40 transition-colors"
    >
      {busy === action
        ? <Loader2 size={14} className="animate-spin" />
        : icon}
    </button>
  );

  return (
    <div className="flex items-center gap-0.5">
      {btn('view', <FileText size={14} />, 'View PDF', () => openPdf(path))}
      {btn('save', <Download size={14} />, 'Save as PDF', () => downloadPdf(path, filename))}
      {children}
    </div>
  );
}
