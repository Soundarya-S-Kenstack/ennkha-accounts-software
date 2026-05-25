export default function StatCard({ title, value, subtitle, icon: Icon, color = 'blue', trend }) {
  const colorMap = {
    blue:   { bg: 'bg-primary-50',   icon: 'text-primary',  border: 'border-primary-100', accent: 'border-l-primary' },
    green:  { bg: 'bg-emerald-50',   icon: 'text-emerald-600', border: 'border-emerald-100', accent: 'border-l-emerald-500' },
    amber:  { bg: 'bg-amber-50',     icon: 'text-amber-600',   border: 'border-amber-100', accent: 'border-l-amber-500' },
    red:    { bg: 'bg-red-50',       icon: 'text-red-600',     border: 'border-red-100', accent: 'border-l-red-500' },
    purple: { bg: 'bg-purple-50',    icon: 'text-purple-600',  border: 'border-purple-100', accent: 'border-l-purple-500' },
  };
  const c = colorMap[color] || colorMap.blue;

  return (
    <div className={`card border-l-4 ${c.accent} hover:shadow-medium transition-shadow duration-200`}>
      <div className="flex items-start justify-between">
        <div className="min-w-0 flex-1">
          <p className="label">{title}</p>
          <p className="text-3xl font-bold text-secondary mt-1 tracking-tight">{value ?? '—'}</p>
          {subtitle && (
            <p className="text-sm text-slate-500 mt-1">{subtitle}</p>
          )}
          {trend && (
            <div className={`inline-flex items-center gap-1 mt-2 text-xs font-semibold ${trend > 0 ? 'text-emerald-600' : 'text-red-500'}`}>
              <span>{trend > 0 ? '↑' : '↓'} {Math.abs(trend)}%</span>
              <span className="text-slate-400 font-normal">vs last month</span>
            </div>
          )}
        </div>
        {Icon && (
          <div className={`w-12 h-12 ${c.bg} ${c.border} border rounded-2xl flex items-center justify-center shrink-0 ml-4`}>
            <Icon size={22} className={c.icon} />
          </div>
        )}
      </div>
    </div>
  );
}
