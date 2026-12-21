import { useEffect, useMemo, useState } from 'react';
import { Loader2, Trash2, IndianRupee, History } from 'lucide-react';
import Modal from './Modal.jsx';
import { api } from '../api/client.js';

const fmt = n => '₹' + Number(n || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
const PAYMENT_METHODS = ['Cash', 'UPI', 'Bank Transfer', 'Cheque', 'Card', 'Other'];

/**
 * Records a payment against an invoice and shows its receipt history.
 * Total Received and Outstanding recalculate live as an amount is typed.
 */
export default function PaymentModal({ open, invoice, mode = 'partial', onClose, onSaved }) {
  const [form, setForm] = useState({
    amount: '', payment_method: 'Cash', reference_no: '',
    paid_on: new Date().toISOString().split('T')[0], note: '',
  });
  const [payments, setPayments] = useState([]);
  const [loading, setLoading]   = useState(false);
  const [saving, setSaving]     = useState(false);
  const [error, setError]       = useState('');

  const isFull = mode === 'paid';
const total = Number(invoice?.total_amount || 0);
const received = Number(invoice?.amount_received || 0);
const dueNow = Math.max(0, Number((total - received).toFixed(2)));
const isHistory = mode === 'history' || dueNow <= 0;

  const set = (k, v) => setForm(f => ({ ...f, [k]: v }));

  // Live projection of what the invoice looks like after this entry
  const entered = isFull ? dueNow : Number(form.amount || 0);
  const projected = useMemo(() => {
    const amt = Number.isFinite(entered) ? Math.max(0, entered) : 0;
    const newReceived = Number((received + amt).toFixed(2));
    return {
      amount: amt,
      totalReceived: newReceived,
      outstanding: Number(Math.max(0, total - newReceived).toFixed(2)),
      settles: newReceived >= total - 0.009,
    };
  }, [entered, received, total]);

  useEffect(() => {
    if (!open || !invoice?.id) return;
    setForm({
      amount: isFull ? String(dueNow.toFixed(2)) : '',
      payment_method: invoice.payment_method || 'Cash',
      reference_no: '',
      paid_on: new Date().toISOString().split('T')[0],
      note: '',
    });
    setError('');
    setLoading(true);
    api.get(`/invoices/${invoice.id}/payments`)
      .then(r => setPayments(r?.data?.payments ?? []))
      .catch(() => setPayments([]))
      .finally(() => setLoading(false));
  }, [open, invoice?.id, mode]);

  const validate = () => {
    if (isFull) return '';
    const amt = Number(form.amount);
    if (!form.amount || !Number.isFinite(amt) || amt <= 0) return 'Enter an amount greater than zero';
    if (amt > dueNow) return `Amount cannot exceed the outstanding amount of ${fmt(dueNow)}`;
    if (!form.paid_on) return 'Select the payment date';
    if (new Date(form.paid_on) > new Date()) return 'Payment date cannot be in the future';
    return '';
  };

  const handleSubmit = async (e) => {
    e.preventDefault();
    const invalid = validate();
    if (invalid) { setError(invalid); return; }

    setSaving(true);
    setError('');
    try {
      await api.post(`/invoices/${invoice.id}/pay`, {
        full_payment: isFull,
        amount: isFull ? dueNow : Number(form.amount),
        payment_method: form.payment_method,
        reference_no: form.reference_no || null,
        paid_on: form.paid_on,
        note: form.note || null,
      });
      onSaved?.();
      onClose?.();
    } catch (err) {
      setError(err.message);
    } finally {
      setSaving(false);
    }
  };

  const handleDelete = async (paymentId) => {
    if (!window.confirm('Remove this payment entry? The invoice status will be recalculated.')) return;
    try {
      const r = await api.delete(`/invoices/${invoice.id}/payments/${paymentId}`);
      setPayments(r?.data?.payments ?? []);
      onSaved?.();
    } catch (err) {
      setError(err.message);
    }
  };

  if (!invoice) return null;

  return (
    <Modal
      open={open}
      onClose={onClose}
      size="lg"
title={
  isHistory
    ? `Payment History — ${invoice.invoice_no}`
    : isFull
      ? `Record Full Payment — ${invoice.invoice_no}`
      : `Partial Payment — ${invoice.invoice_no}`
}
    >
      <form onSubmit={handleSubmit} className="space-y-5">
        {error && <div className="rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700">{error}</div>}

        {/* Running totals */}
        <div className="grid grid-cols-2 gap-3 sm:grid-cols-4">
          <div className="rounded-xl border border-outline bg-surface p-3">
            <div className="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Invoice Total</div>
            <div className="mt-1 text-sm font-bold text-secondary">{fmt(total)}</div>
          </div>
          <div className="rounded-xl border border-outline bg-surface p-3">
            <div className="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Already Received</div>
            <div className="mt-1 text-sm font-bold text-secondary">{fmt(received)}</div>
          </div>
          <div className="rounded-xl border border-emerald-100 bg-emerald-50 p-3">
            <div className="text-[11px] font-semibold uppercase tracking-wide text-emerald-600">Total Received</div>
            <div className="mt-1 text-sm font-bold text-emerald-700">{fmt(projected.totalReceived)}</div>
          </div>
          <div className={`rounded-xl border p-3 ${projected.outstanding > 0 ? 'border-amber-100 bg-amber-50' : 'border-emerald-100 bg-emerald-50'}`}>
            <div className={`text-[11px] font-semibold uppercase tracking-wide ${projected.outstanding > 0 ? 'text-amber-600' : 'text-emerald-600'}`}>
              Outstanding
            </div>
            <div className={`mt-1 text-sm font-bold ${projected.outstanding > 0 ? 'text-amber-700' : 'text-emerald-700'}`}>
              {fmt(projected.outstanding)}
            </div>
          </div>
        </div>

        {projected.settles && !isFull && projected.amount > 0 && (
          <div className="rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-xs text-emerald-800">
            This payment settles the invoice in full — its status will change to <strong>Paid</strong>.
          </div>
        )}

        
{!isHistory && (
  <>
    <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
      <div>
        <label className="label">Amount Received *</label>
        <div className="relative">
          <IndianRupee
            size={14}
            className="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"
          />
          <input
            className="input pl-9"
            type="number"
            step="0.01"
            min="0.01"
            max={dueNow}
            value={form.amount}
            onChange={e => set('amount', e.target.value)}
            disabled={isFull}
            autoFocus={!isFull}
            placeholder="0.00"
          />
        </div>
        <p className="mt-1 text-xs text-slate-400">
          Maximum {fmt(dueNow)}
        </p>
      </div>

      <div>
        <label className="label">Payment Date *</label>
        <input
          className="input"
          type="date"
          max={new Date().toISOString().split('T')[0]}
          value={form.paid_on}
          onChange={e => set('paid_on', e.target.value)}
        />
      </div>

      <div>
        <label className="label">Payment Mode</label>
        <select
          className="input"
          value={form.payment_method}
          onChange={e => set('payment_method', e.target.value)}
        >
          {PAYMENT_METHODS.map(m => (
            <option key={m} value={m}>{m}</option>
          ))}
        </select>
      </div>

      <div>
        <label className="label">Reference No</label>
        <input
          className="input font-mono"
          value={form.reference_no}
          onChange={e => set('reference_no', e.target.value)}
          placeholder="UTR / cheque / txn no."
        />
      </div>
    </div>

    <div>
      <label className="label">Note</label>
      <input
        className="input"
        value={form.note}
        onChange={e => set('note', e.target.value)}
        placeholder="Optional remark"
      />
    </div>
  </>
)}

        {/* Payment history */}
        <div className="rounded-xl border border-outline">
          <div className="flex items-center gap-2 border-b border-outline px-4 py-3">
            <History size={14} className="text-slate-400" />
            <h4 className="text-sm font-semibold text-secondary">Payment History</h4>
            <span className="ml-auto text-xs text-slate-400">{payments.length} entr{payments.length === 1 ? 'y' : 'ies'}</span>
          </div>

          {loading ? (
            <div className="flex items-center justify-center gap-2 p-6 text-sm text-slate-400">
              <Loader2 size={14} className="animate-spin" /> Loading history…
            </div>
          ) : payments.length === 0 ? (
            <p className="p-6 text-center text-sm text-slate-400">No payments recorded yet.</p>
          ) : (
            <div className="overflow-x-auto">
              <table className="w-full text-sm">
                <thead>
                  <tr className="bg-surface text-left text-[11px] uppercase tracking-wide text-slate-400">
                    <th className="px-4 py-2 font-semibold">Date</th>
                    <th className="px-4 py-2 font-semibold">Amount</th>
                    <th className="px-4 py-2 font-semibold">Mode</th>
                    <th className="px-4 py-2 font-semibold">Reference</th>
                    <th className="px-4 py-2 font-semibold">By</th>
                    <th className="px-4 py-2" />
                  </tr>
                </thead>
                <tbody className="divide-y divide-slate-50">
                  {payments.map(p => (
                    <tr key={p.id}>
                      <td className="whitespace-nowrap px-4 py-2 text-slate-600">
                        {p.paid_on ? new Date(p.paid_on).toLocaleDateString('en-IN') : '—'}
                      </td>
                      <td className="whitespace-nowrap px-4 py-2 font-semibold text-emerald-600">{fmt(p.amount)}</td>
                      <td className="px-4 py-2 text-slate-600">{p.payment_method || '—'}</td>
                      <td className="px-4 py-2 font-mono text-xs text-slate-500">{p.reference_no || '—'}</td>
                      <td className="px-4 py-2 text-xs text-slate-500">{p.recorded_by || '—'}</td>
                      <td className="px-4 py-2 text-right">
                        <button
                          type="button"
                          onClick={() => handleDelete(p.id)}
                          title="Remove this payment entry"
                          className="text-slate-300 transition-colors hover:text-error"
                        >
                          <Trash2 size={14} />
                        </button>
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          )}
        </div>

        <div className="flex justify-end gap-3">
  <button
    type="button"
    onClick={onClose}
    className="btn-secondary"
  >
    Cancel
  </button>

  {!isHistory && (
    <button
      type="submit"
      disabled={saving}
      className="btn-primary"
    >
      {saving ? (
        <Loader2 size={15} className="animate-spin" />
      ) : (
        <IndianRupee size={15} />
      )}
      {saving
        ? 'Saving…'
        : isFull
          ? 'Record Full Payment'
          : 'Record Payment'}
    </button>
  )}
</div>
      </form>
    </Modal>
  );
}
