import { NavLink, useNavigate } from 'react-router-dom';
import { useAuth } from '../context/AuthContext.jsx';
import {
  LayoutDashboard, Building2, Users, FileText, Receipt,
  BarChart3, Settings, LogOut, ChevronRight, Shield
} from 'lucide-react';

const superAdminNav = [
  { to: '/super/dashboard', icon: LayoutDashboard, label: 'Dashboard' },
  { to: '/super/franchises', icon: Building2, label: 'Franchises' },
  { to: '/super/quotations', icon: FileText, label: 'Quotations' },
  { to: '/super/invoices', icon: Receipt, label: 'Invoices' },
  { to: '/super/reports', icon: BarChart3, label: 'Reports' },
  { to: '/super/users', icon: Users, label: 'User Management' },
];

const franchiseNav = [
  { to: '/dashboard', icon: LayoutDashboard, label: 'Dashboard' },
  { to: '/clients', icon: Users, label: 'Clients' },
  { to: '/quotations', icon: FileText, label: 'Quotations' },
  { to: '/invoices', icon: Receipt, label: 'Invoices' },
  { to: '/profile', icon: Settings, label: 'Settings' },
];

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

export default function Sidebar() {
  const { user, isSuperAdmin, logout } = useAuth();
  const navigate = useNavigate();
  const navItems = isSuperAdmin ? superAdminNav : franchiseNav;

  const handleLogout = () => {
    logout();
    navigate('/login');
  };

  return (
    <aside className="w-64 h-full bg-white border-r border-outline flex flex-col shrink-0">
      {/* Logo */}
      <div className="p-5 border-b border-outline">
        <div className="flex items-center gap-3">
          <div className="w-9 h-9 bg-primary rounded-xl flex items-center justify-center shrink-0">
            <span className="text-white font-bold text-sm">EK</span>
          </div>
          <div>
            <div className="font-bold text-secondary text-sm leading-tight">EnnKha</div>
            <div className="text-xs text-slate-500">Admin Portal</div>
          </div>
        </div>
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
          <NavItem key={item.to} {...item} />
        ))}
      </nav>

      {/* User footer */}
      <div className="p-4 border-t border-outline">
        <div className="flex items-center gap-3 mb-3">
          <div className="w-9 h-9 bg-primary-100 rounded-full flex items-center justify-center shrink-0">
            <span className="text-primary font-semibold text-sm">
              {user?.name?.[0]?.toUpperCase() || 'U'}
            </span>
          </div>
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
