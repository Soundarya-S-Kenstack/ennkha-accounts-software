import { useLocation } from 'react-router-dom';
import { Bell } from 'lucide-react';
import { useAuth } from '../context/AuthContext.jsx';
import Avatar from './Avatar.jsx';

const pageNames = {
  '/super/dashboard': 'Dashboard',
  '/super/franchises': 'Franchise Management',
  '/super/reports': 'Reports & Analytics',
  '/super/users': 'User Management',
  '/super/settings': 'Settings',
  '/dashboard': 'Dashboard',
  '/clients': 'Client Master File',
  '/clients/new': 'Add New Client',
  '/quotations': 'Quotations',
  '/quotations/new': 'New Quotation',
  '/invoices': 'Invoices & Billing',
  '/invoices/new': 'New Invoice',
  '/profile': 'Profile & Settings',
};

export default function Header() {
  const location = useLocation();
  const { user } = useAuth();

  const pageName = Object.entries(pageNames).find(([path]) =>
    location.pathname.startsWith(path)
  )?.[1] ?? 'EnnKha Admin';

  return (
    <header className="h-16 bg-white/80 backdrop-blur-md border-b border-outline sticky top-0 z-10 flex items-center px-6 gap-4">
      <div className="flex-1">
        <h1 className="text-lg font-semibold text-secondary">{pageName}</h1>
      </div>

      <div className="flex items-center gap-2">
        <button className="w-9 h-9 flex items-center justify-center rounded-xl hover:bg-surface text-slate-500 transition-colors relative">
          <Bell size={18} />
        </button>
        <div className="ml-1">
          <Avatar user={user} size={36} />
        </div>
      </div>
    </header>
  );
}
