import { Plus, Trash2 } from 'lucide-react';

export const GST_OPTIONS = [0, 5, 12, 18, 28];

export function emptyServiceItem() {
  return {
    service_name: '',
    description: '',
    quantity: 1,
    rate: '',
    tax_percent: 18,
  };
}

const money = (value) => Number(value || 0).toLocaleString('en-IN', {
  minimumFractionDigits: 2,
  maximumFractionDigits: 2,
});

const toNumber = (value) => {
  const n = parseFloat(value);
  return Number.isFinite(n) ? n : 0;
};

export function normalizeServiceItems(doc = {}) {
  let raw = doc.service_items || [];
  if (typeof raw === 'string') {
    try {
      raw = JSON.parse(raw);
    } catch (_) {
      raw = [];
    }
  }

  if (Array.isArray(raw) && raw.length > 0) {
    return raw.map(item => ({
      service_name: item.service_name || item.name || '',
      description: item.description || '',
      quantity: item.quantity ?? 1,
      rate: item.rate ?? item.price ?? item.amount ?? '',
      tax_percent: item.tax_percent ?? item.tax ?? doc.tax_percent ?? 18,
    }));
  }

  if (doc.service_type || doc.description || doc.amount) {
    return [{
      service_name: doc.service_type || '',
      description: doc.description || '',
      quantity: 1,
      rate: doc.amount || '',
      tax_percent: doc.tax_percent ?? 18,
    }];
  }

  return [emptyServiceItem()];
}

export function calculateServiceTotals(items = [], discountAmount = 0) {
  const lineItems = items.map(item => {
    const quantity = Math.max(0, toNumber(item.quantity));
    const rate = Math.max(0, toNumber(item.rate));
    const taxPercent = Math.max(0, toNumber(item.tax_percent));
    const subtotal = quantity * rate;
    const taxAmount = subtotal * taxPercent / 100;

    return {
      service_name: item.service_name || '',
      description: item.description || '',
      quantity,
      rate,
      tax_percent: taxPercent,
      amount: subtotal,
      tax_amount: taxAmount,
      total_amount: subtotal + taxAmount,
    };
  });

  const subtotal = lineItems.reduce((sum, item) => sum + item.amount, 0);
  const taxTotal = lineItems.reduce((sum, item) => sum + item.tax_amount, 0);
  const discount = Math.max(0, toNumber(discountAmount));
  const grandTotal = Math.max(0, subtotal + taxTotal - discount);
  const taxPercent = subtotal > 0 ? (taxTotal / subtotal) * 100 : 0;

  return { lineItems, subtotal, taxTotal, discount, grandTotal, taxPercent };
}

export function buildBillingPayload(form) {
  const totals = calculateServiceTotals(form.service_items, form.discount_amount);
  const first = totals.lineItems.find(item => item.service_name || item.description) || totals.lineItems[0];
  const serviceNames = totals.lineItems
    .map(item => item.service_name)
    .filter(Boolean);

  return {
    ...form,
    service_type: serviceNames.length > 1 ? 'Multiple services' : (first?.service_name || ''),
    description: totals.lineItems
      .filter(item => item.description)
      .map(item => `${item.service_name || 'Service'}: ${item.description}`)
      .join('\n'),
    amount: totals.subtotal.toFixed(2),
    tax_percent: totals.taxPercent.toFixed(2),
    tax_amount: totals.taxTotal.toFixed(2),
    discount_amount: totals.discount.toFixed(2),
    total_amount: totals.grandTotal.toFixed(2),
    service_items: totals.lineItems.map(item => ({
      service_name: item.service_name,
      description: item.description,
      quantity: item.quantity,
      rate: item.rate,
      tax_percent: item.tax_percent,
      amount: Number(item.amount.toFixed(2)),
      tax_amount: Number(item.tax_amount.toFixed(2)),
      total_amount: Number(item.total_amount.toFixed(2)),
    })),
  };
}

export default function BillingServiceItems({
  items,
  onChange,
  services = [],
  discountAmount = '',
  onDiscountChange,
}) {
  const safeItems = items?.length ? items : [emptyServiceItem()];
  const totals = calculateServiceTotals(safeItems, discountAmount);
  const catalog = services.reduce((acc, service) => {
    acc[service.service_name] = service;
    return acc;
  }, {});

  const updateItem = (index, patch) => {
    const next = safeItems.map((item, i) => i === index ? { ...item, ...patch } : item);
    onChange(next);
  };

  const updateServiceName = (index, serviceName) => {
    const selected = catalog[serviceName];
    updateItem(index, {
      service_name: serviceName,
      ...(selected ? { rate: selected.default_price } : {}),
    });
  };

  const addItem = () => onChange([...safeItems, emptyServiceItem()]);
  const removeItem = (index) => {
    if (safeItems.length === 1) {
      onChange([emptyServiceItem()]);
      return;
    }
    onChange(safeItems.filter((_, i) => i !== index));
  };

  return (
    <div className="card space-y-4">
      <div className="flex flex-col gap-3 border-b border-outline pb-3 sm:flex-row sm:items-center sm:justify-between">
        <h3 className="font-semibold text-secondary">Add Services</h3>
        <button type="button" onClick={addItem} className="btn-secondary py-2 px-3">
          <Plus size={15} /> Add Service
        </button>
      </div>

      <div className="overflow-x-auto">
        <table className="min-w-[860px] w-full text-sm">
          <thead>
            <tr className="border-b border-outline text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
              <th className="w-[22%] px-2 py-2">Service Name</th>
              <th className="w-[26%] px-2 py-2">Description</th>
              <th className="w-[10%] px-2 py-2 text-right">Qty</th>
              <th className="w-[14%] px-2 py-2 text-right">Rate</th>
              <th className="w-[12%] px-2 py-2">GST</th>
              <th className="w-[14%] px-2 py-2 text-right">Total</th>
              <th className="w-[2%] px-2 py-2"></th>
            </tr>
          </thead>
          <tbody>
            {safeItems.map((item, index) => {
              const line = calculateServiceTotals([item]).lineItems[0];
              return (
                <tr key={index} className="border-b border-outline align-top last:border-0">
                  <td className="px-2 py-3">
                    <input
                      className="input"
                      list={`service-options-${index}`}
                      value={item.service_name}
                      onChange={e => updateServiceName(index, e.target.value)}
                      placeholder="Select or type service"
                      required
                    />
                    <datalist id={`service-options-${index}`}>
                      {services.map(service => (
                        <option key={service.id} value={service.service_name}>
                          {service.category} - Rs.{service.default_price}
                        </option>
                      ))}
                    </datalist>
                  </td>
                  <td className="px-2 py-3">
                    <textarea
                      className="input min-h-[42px] resize-y"
                      rows={1}
                      value={item.description}
                      onChange={e => updateItem(index, { description: e.target.value })}
                      placeholder="Scope or notes"
                    />
                  </td>
                  <td className="px-2 py-3">
                    <input
                      className="input text-right"
                      type="number"
                      min="0"
                      step="0.01"
                      value={item.quantity}
                      onChange={e => updateItem(index, { quantity: e.target.value })}
                      required
                    />
                  </td>
                  <td className="px-2 py-3">
                    <input
                      className="input text-right"
                      type="number"
                      min="0"
                      step="0.01"
                      value={item.rate}
                      onChange={e => updateItem(index, { rate: e.target.value })}
                      required
                      placeholder="0.00"
                    />
                  </td>
                  <td className="px-2 py-3">
                    <select
                      className="input"
                      value={item.tax_percent}
                      onChange={e => updateItem(index, { tax_percent: e.target.value })}
                    >
                      {GST_OPTIONS.map(option => (
                        <option key={option} value={option}>{option}%</option>
                      ))}
                    </select>
                  </td>
                  <td className="px-2 py-3 text-right font-semibold text-secondary">
                    Rs.{money(line.total_amount)}
                    {line.tax_amount > 0 && (
                      <div className="mt-1 text-xs font-normal text-slate-400">
                        GST Rs.{money(line.tax_amount)}
                      </div>
                    )}
                  </td>
                  <td className="px-2 py-3 text-right">
                    <button
                      type="button"
                      className="btn-ghost px-2 py-2 text-red-600 hover:bg-red-50"
                      onClick={() => removeItem(index)}
                      aria-label="Remove service"
                      title="Remove service"
                    >
                      <Trash2 size={15} />
                    </button>
                  </td>
                </tr>
              );
            })}
          </tbody>
        </table>
      </div>

      <div className="grid gap-4 lg:grid-cols-[1fr_320px]">
        <div>
          <label className="label">Discount (Rs.)</label>
          <input
            className="input max-w-xs"
            type="number"
            min="0"
            step="0.01"
            value={discountAmount}
            onChange={e => onDiscountChange(e.target.value)}
            placeholder="0.00"
          />
        </div>

        <div className="rounded-lg bg-slate-50 p-4 text-sm">
          <div className="flex justify-between py-1">
            <span className="text-slate-500">Sub Total</span>
            <span>Rs.{money(totals.subtotal)}</span>
          </div>
          <div className="flex justify-between py-1">
            <span className="text-slate-500">GST Total</span>
            <span>Rs.{money(totals.taxTotal)}</span>
          </div>
          {totals.discount > 0 && (
            <div className="flex justify-between py-1">
              <span className="text-slate-500">Discount</span>
              <span>- Rs.{money(totals.discount)}</span>
            </div>
          )}
          <div className="mt-2 flex justify-between border-t border-slate-200 pt-3 text-base font-bold">
            <span>Grand Total</span>
            <span className="text-primary">Rs.{money(totals.grandTotal)}</span>
          </div>
        </div>
      </div>
    </div>
  );
}
