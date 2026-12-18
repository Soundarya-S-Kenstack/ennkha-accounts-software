import { useEffect, useState } from 'react';
import { NavLink, useLocation, useNavigate } from 'react-router-dom';
import { useAuth } from '../context/AuthContext.jsx';
import Avatar from './Avatar.jsx';
import logo from '../assets/logo_1.png';
import {
  LayoutDashboard, Building2, Users, FileText, Receipt,
  BarChart3, Settings, LogOut, ChevronDown, ChevronRight, Shield, X,
} from 'lucide-react';

const superAdminNav = [
  { to: '/super/dashboard',  icon: LayoutDashboard, label: 'Dashboard' },
  { to: '/super/franchises', icon: Building2,        label: 'Franchises' },
  {
    base: '/super/clients',
    icon: Users,
    label: 'Clients',
    children: [
      { to: '/super/clients/my',        label: 'My Clients' },
      { to: '/super/clients/franchise', label: 'Franchise Clients' },
    ],
  },
  {
    base: '/super/quotations',
    icon: FileText,
    label: 'Quotations',
    children: [
      { to: '/super/quotations/my',       label: 'My Quotation' },
      { to: '/super/quotations/franchise', label: 'Franchise Quotations' },
    ],
  },
  {
    base: '/super/invoices',
    icon: Receipt,
    label: 'Invoices',
    children: [
      { to: '/super/invoices/my',       label: 'My Invoice' },
      { to: '/super/invoices/franchise', label: 'Franchise Invoices' },
    ],
  },
  {
    base: '/super/reports',
    icon: BarChart3,
    label: 'Reports',
    children: [
      { to: '/super/reports',           label: 'Analytics', end: true },
      { to: '/super/reports/downloads', label: 'Download Reports' },
    ],
  },
  { to: '/super/users',     icon: Users,     label: 'User Management' },
  { to: '/super/settings',  icon: Settings,  label: 'Settings' },
];

const franchiseNav = [
  { to: '/dashboard', icon: LayoutDashboard, label: 'Dashboard' },
  { to: '/clients', icon: Users, label: 'Clients' },
  { to: '/quotations', icon: FileText, label: 'Quotations' },
  { to: '/invoices', icon: Receipt, label: 'Invoices' },
  { to: '/reports', icon: BarChart3, label: 'Reports' },
  { to: '/profile', icon: Settings, label: 'Settings' },
];

function resolveLogoUrl(url) {
  if (!url) return '';
  if (/^https?:\/\//i.test(url) || url.startsWith('data:')) return url;
  if (url.startsWith('/')) return `${window.location.origin}${url}`;
  return `${window.location.origin}/${url.replace(/^\.?\//, '')}`;
}

function NavItem({ to, icon: Icon, label }) {
  return (
    <NavLink
      to={to}
      className={({ isActive }) =>
        `flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all duration-150 group
        ${isActive
          ? 'bg-primary text-white shadow-soft'
          : 'text-slate-600 hover:bg-slate-100 hover:text-secondary'}`
      }
    >
      <Icon size={18} className="shrink-0" />
      <span>{label}</span>
      <ChevronRight size={14} className="ml-auto opacity-0 group-hover:opacity-60 transition-opacity" />
    </NavLink>
  );
}

function NavGroup({ item }) {
  const location = useLocation();
  const isGroupActive = location.pathname.startsWith(item.base);
  const [open, setOpen] = useState(isGroupActive);
  const Icon = item.icon;

  useEffect(() => {
    if (isGroupActive) setOpen(true);
  }, [isGroupActive]);

  return (
    <div>
      <button
        type="button"
        onClick={() => setOpen(value => !value)}
        className={`flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition-all duration-150
        ${isGroupActive
          ? 'bg-primary-50 text-primary'
          : 'text-slate-600 hover:bg-slate-100 hover:text-secondary'}`}
      >
        <Icon size={18} className="shrink-0" />
        <span>{item.label}</span>
        {open ? (
          <ChevronDown size={14} className="ml-auto opacity-70" />
        ) : (
          <ChevronRight size={14} className="ml-auto opacity-50" />
        )}
      </button>

      {open && (
        <div className="ml-5 mt-1 space-y-1 border-l border-slate-200 pl-3">
          {item.children.map(child => (
            <NavLink
              key={child.to}
              to={child.to}
              end={child.end}
              className={({ isActive }) =>
                `block rounded-lg px-3 py-2 text-sm font-medium transition-colors
                ${isActive
                  ? 'bg-primary text-white shadow-soft'
                  : 'text-slate-500 hover:bg-slate-100 hover:text-secondary'}`
              }
            >
              {child.label}
            </NavLink>
          ))}
        </div>
      )}
    </div>
  );
}

export default function Sidebar({ onClose }) {
  const { user, isSuperAdmin, logout } = useAuth();
  const navigate = useNavigate();
  const navItems = isSuperAdmin ? superAdminNav : franchiseNav;
  const [brandBroken, setBrandBroken] = useState(false);
  const brandLogo = resolveLogoUrl(user?.franchise_logo);

  const handleLogout = () => {
    logout();
    navigate('/login');
  };

  return (
    <aside className="w-64 h-full bg-white border-r border-outline flex flex-col shrink-0">
      {/* Logo */}
      <div className="p-5 border-b border-outline flex items-center justify-between gap-2">
        <div className="flex items-center gap-3 min-w-0">
          <div className="flex h-12 w-16 shrink-0 items-center justify-center rounded-xl border border-slate-100 bg-white shadow-soft">
            <img
              src={brandLogo && !brandBroken ? brandLogo : logo}
              alt="Brand logo"
              className="h-full w-full object-contain"
              onError={() => setBrandBroken(true)}
            />
          </div>
          <div className="min-w-0">
            <div className="font-bold text-secondary text-sm leading-tight truncate">EnnKha</div>
            <div className="text-xs text-slate-500">Admin Portal</div>
          </div>
        </div>
        <button
          onClick={onClose}
          className="lg:hidden w-8 h-8 flex items-center justify-center rounded-xl hover:bg-slate-100 text-slate-400 shrink-0"
          aria-label="Close sidebar"
        >
          <X size={16} />
        </button>
      </div>

      {/* Role badge */}
      {isSuperAdmin && (
        <div className="mx-4 mt-4">
          <div className="flex items-center gap-2 px-3 py-2 bg-primary-50 rounded-xl border border-primary-100">
            <Shield size={14} className="text-primary" />
            <span className="text-xs font-semibold text-primary">Super Admin</span>
          </div>
        </div>
      )}

      {/* Navigation */}
      <nav className="flex-1 p-4 space-y-1 overflow-y-auto">
        {navItems.map((item) => (
          item.children ? (
            <NavGroup key={item.base} item={item} />
          ) : (
            <NavItem key={item.to} {...item} />
          )
        ))}
      </nav>

      {/* User footer */}
      <div className="p-4 border-t border-outline">
        <div className="flex items-center gap-3 mb-3">
          <Avatar user={user} size={36} />
          <div className="min-w-0">
            <div className="text-sm font-semibold text-secondary truncate">{user?.name}</div>
            <div className="text-xs text-slate-500 truncate">{user?.franchise_name || 'EnnKha'}</div>
          </div>
        </div>
        <button
          onClick={handleLogout}
          className="w-full flex items-center gap-2 px-3 py-2 text-sm text-slate-600 hover:text-error hover:bg-red-50 rounded-xl transition-all duration-150"
        >
          <LogOut size={16} />
          Sign out
        </button>
      </div>
    </aside>
  );
}
