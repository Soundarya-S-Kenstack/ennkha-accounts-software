import { useState } from 'react';

const COLORS = [
  ['#dbeafe', '#1d4ed8'],
  ['#fce7f3', '#be185d'],
  ['#d1fae5', '#065f46'],
  ['#fef3c7', '#92400e'],
  ['#ede9fe', '#5b21b6'],
  ['#ffedd5', '#9a3412'],
];

function colorFor(name = '') {
  const idx = name.charCodeAt(0) % COLORS.length;
  return COLORS[idx];
}

export default function Avatar({ user, size = 36, className = '' }) {
  const [broken, setBroken] = useState(false);

  const name    = user?.name || '';
  const initial = name[0]?.toUpperCase() || 'U';
  const [bg, fg] = colorFor(name);
  const imageSrc = user?.franchise_logo || user?.co_logo || user?.logo_url || '';

  const initials = (
    <div
      className={`rounded-full flex items-center justify-center shrink-0 font-semibold select-none ${className}`}
      style={{ width: size, height: size, background: bg, color: fg, fontSize: Math.round(size * 0.38) }}
    >
      {initial}
    </div>
  );

  if (!imageSrc || broken) return initials;

  return (
    <img
      src={imageSrc}
      alt={name}
      className={`rounded-full object-cover shrink-0 ${className}`}
      style={{ width: size, height: size }}
      onError={() => setBroken(true)}
    />
  );
}
