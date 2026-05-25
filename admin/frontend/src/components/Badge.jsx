const variants = {
  active:    'badge-success',
  inactive:  'badge-error',
  paid:      'badge-success',
  unpaid:    'badge-error',
  partial:   'badge-warning',
  draft:     'badge-neutral',
  sent:      'badge-info',
  accepted:  'badge-success',
  rejected:  'badge-error',
  converted: 'badge-neutral',
  overdue:   'badge-error',
  super_admin:    'badge-info',
  franchise_admin:'badge-neutral',
  staff:          'badge-neutral',
};

const labels = {
  super_admin:    'Super Admin',
  franchise_admin:'Franchise Admin',
  staff:          'Staff',
};

export default function Badge({ value }) {
  const cls = variants[value] || 'badge-neutral';
  const label = labels[value] || (value ? value.charAt(0).toUpperCase() + value.slice(1) : '—');
  return <span className={cls}>{label}</span>;
}
