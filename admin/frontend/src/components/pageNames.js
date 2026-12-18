export const pageNames = {
  '/super/dashboard': 'Dashboard',
  '/super/franchises': 'Franchise Management',
  '/super/quotations/my': 'My Quotations',
  '/super/quotations/franchise': 'Franchise Quotations',
  '/super/invoices/my': 'My Invoices',
  '/super/invoices/franchise': 'Franchise Invoices',
  '/super/reports/downloads': 'Download Reports',
  '/super/reports': 'Reports & Analytics',
  '/super/users': 'User Management',
  '/super/settings': 'Settings',
  '/dashboard': 'Dashboard',
  '/clients/new': 'Add New Client',
  '/clients': 'Client Master File',
  '/quotations/new': 'New Quotation',
  '/quotations': 'Quotations',
  '/invoices/new': 'New Invoice',
  '/invoices': 'Invoices & Billing',
  '/reports': 'Reports',
  '/profile': 'Profile & Settings',
};

export function getPageName(pathname) {
  const match = Object.keys(pageNames)
    .sort((a, b) => b.length - a.length)
    .find(path => pathname.startsWith(path));

  return match ? pageNames[match] : 'EnnKha Admin';
}
