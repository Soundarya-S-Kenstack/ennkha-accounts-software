import { useState } from 'react';
import { useLocation } from 'react-router-dom';
import { Menu } from 'lucide-react';
import { useAuth } from '../context/AuthContext.jsx';
import { getPageName } from './pageNames.js';

function resolveLogoUrl(url) {
  if (!url) return '';
  if (/^https?:\/\//i.test(url) || url.startsWith('data:')) return url;
  if (url.startsWith('/')) return `${window.location.origin}${url}`;
  return `${window.location.origin}/${url.replace(/^\.?\//, '')}`;
}

function FranchiseLogo({ user, size = 34 }) {
  const [broken, setBroken] = useState(false);
  const code = (user?.alpha_code || user?.name || 'U').toUpperCase().slice(0, 2);
  const logoSrc = resolveLogoUrl(user?.franchise_logo || user?.avatar_url);

  if (logoSrc && !broken) {
    return (
      <img
        src={logoSrc}
        alt={user.franchise_name}
        className="rounded-xl object-contain border border-slate-100 bg-white shrink-0"
        style={{ width: size, height: size }}
        onError={() => setBroken(true)}
      />
    );
  }

  return (
    <div
      className="rounded-xl flex items-center justify-center shrink-0 font-bold text-white bg-primary text-xs"
      style={{ width: size, height: size }}
    >
      {code}
    </div>
  );
}

export default function Header({ onMenuToggle }) {
  const location = useLocation();
  const { user } = useAuth();
  const pageName = getPageName(location.pathname);

  return (
    <header className="h-16 bg-white/80 backdrop-blur-md border-b border-outline sticky top-0 z-10 flex items-center px-4 sm:px-6 gap-3">
      <button
        onClick={onMenuToggle}
        className="lg:hidden w-9 h-9 flex items-center justify-center rounded-xl hover:bg-surface text-slate-500 transition-colors shrink-0"
        aria-label="Toggle sidebar"
      >
        <Menu size={20} />
      </button>

      <div className="flex-1 min-w-0">
        <h1 className="text-base sm:text-lg font-semibold text-secondary truncate">{pageName}</h1>
      </div>

      <div className="flex items-center gap-2 shrink-0">
        <FranchiseLogo user={user} size={34} />
        <div className="hidden sm:block leading-tight">
          <p className="text-xs font-semibold text-secondary truncate max-w-[120px]">{user?.franchise_name}</p>
          <p className="text-[11px] text-slate-400 truncate max-w-[120px]">{user?.name}</p>
        </div>
      </div>
    </header>
  );
}
