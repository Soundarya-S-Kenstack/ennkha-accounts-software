import { useState, useEffect } from 'react';
import { Outlet, useLocation } from 'react-router-dom';
import Sidebar from './Sidebar.jsx';
import Header from './Header.jsx';
import PageBanner from './PageBanner.jsx';
import { useAuth } from '../context/AuthContext.jsx';

function resolveAssetUrl(url, fallback = './logo_1.png') {
  const value = (url || fallback || '').trim();
  if (!value) return fallback;
  if (/^https?:\/\//i.test(value) || value.startsWith('data:')) return value;
  if (value.startsWith('/')) return `${window.location.origin}${value}`;
  return `${window.location.origin}/${value.replace(/^\.?\//, '')}`;
}

export default function AppShell() {
  const [sidebarOpen, setSidebarOpen] = useState(false);
  const location = useLocation();
  const { user } = useAuth();

  useEffect(() => { setSidebarOpen(false); }, [location.pathname]);

  useEffect(() => {
    const iconEl = document.querySelector('link[rel="icon"]');
    if (!iconEl) return;
    const defaultHref = iconEl.getAttribute('href') || './logo_1.png';
    iconEl.setAttribute('href', resolveAssetUrl(user?.franchise_logo || user?.avatar_url, defaultHref));
  }, [user?.franchise_logo, user?.avatar_url]);

  return (
    <div className="flex h-screen overflow-hidden bg-surface">
      {sidebarOpen && (
        <div
          className="fixed inset-0 z-40 bg-black/40 lg:hidden"
          onClick={() => setSidebarOpen(false)}
        />
      )}

      <div className={`
        fixed inset-y-0 left-0 z-50
        lg:static lg:z-auto
        transition-transform duration-300 ease-in-out
        ${sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'}
      `}>
        <Sidebar onClose={() => setSidebarOpen(false)} />
      </div>

      <div className="flex flex-col flex-1 overflow-hidden min-w-0">
        <Header onMenuToggle={() => setSidebarOpen(o => !o)} />
        <main className="flex-1 overflow-y-auto p-4 sm:p-6 space-y-6">
          <PageBanner />
          <Outlet />
        </main>
      </div>
    </div>
  );
}
