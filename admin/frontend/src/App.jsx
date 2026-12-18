import { BrowserRouter, Routes, Route, Navigate } from 'react-router-dom';
import { AuthProvider, useAuth } from './context/AuthContext.jsx';
import Login from './pages/Login.jsx';
import AppShell from './components/AppShell.jsx';

// Super Admin
import SuperAdminDashboard from './pages/SuperAdmin/Dashboard.jsx';
import Franchises from './pages/SuperAdmin/Franchises.jsx';
import FranchiseDetail from './pages/SuperAdmin/FranchiseDetail.jsx';
import Reports from './pages/SuperAdmin/Reports.jsx';
import ReportsModule from './pages/Reports/ReportsModule.jsx';
import Users from './pages/SuperAdmin/Users.jsx';
import SuperClients from './pages/SuperAdmin/Clients.jsx';
import SuperClientForm from './pages/SuperAdmin/ClientForm.jsx';
import SuperClientDetail from './pages/SuperAdmin/ClientDetail.jsx';
import SuperInvoices from './pages/SuperAdmin/Invoices.jsx';
import SuperInvoiceForm from './pages/SuperAdmin/InvoiceForm.jsx';
import SuperQuotations from './pages/SuperAdmin/Quotations.jsx';
import SuperQuotationForm from './pages/SuperAdmin/QuotationForm.jsx';
import SuperAdminSettings from './pages/SuperAdmin/Settings.jsx';

// Franchise Admin
import FranchiseDashboard from './pages/FranchiseAdmin/Dashboard.jsx';
import Clients from './pages/FranchiseAdmin/Clients.jsx';
import ClientForm from './pages/FranchiseAdmin/ClientForm.jsx';
import ClientDetail from './pages/FranchiseAdmin/ClientDetail.jsx';
import Quotations from './pages/FranchiseAdmin/Quotations.jsx';
import QuotationForm from './pages/FranchiseAdmin/QuotationForm.jsx';
import Invoices from './pages/FranchiseAdmin/Invoices.jsx';
import InvoiceForm from './pages/FranchiseAdmin/InvoiceForm.jsx';
import Profile from './pages/FranchiseAdmin/Profile.jsx';

function ProtectedRoute({ children, superAdminOnly = false }) {
  const { user, isSuperAdmin } = useAuth();
  if (!user) return <Navigate to="/login" replace />;
  if (superAdminOnly && !isSuperAdmin) return <Navigate to="/dashboard" replace />;
  return children;
}

function RootRedirect() {
  const { user, isSuperAdmin } = useAuth();
  if (!user) return <Navigate to="/login" replace />;
  return <Navigate to={isSuperAdmin ? '/super/dashboard' : '/dashboard'} replace />;
}

const getBasename = () => {
  return window.location.pathname.includes('/admin') 
    ? window.location.pathname.split('/admin')[0] + '/admin'
    : '';
};

export default function App() {
  return (
    <AuthProvider>
      <BrowserRouter basename={getBasename()}>
        <Routes>
          <Route path="/login" element={<Login />} />

          {/* Super Admin Routes */}
          <Route path="/super" element={
            <ProtectedRoute superAdminOnly>
              <AppShell />
            </ProtectedRoute>
          }>
            <Route path="dashboard"        element={<SuperAdminDashboard />} />
            <Route path="franchises"       element={<Franchises />} />
            <Route path="franchises/:id"   element={<FranchiseDetail />} />
            <Route path="clients"              element={<Navigate to="/super/clients/my" replace />} />
            <Route path="clients/my"           element={<SuperClients scope="my" />} />
            <Route path="clients/franchise"    element={<SuperClients scope="franchise" />} />
            <Route path="clients/new"          element={<SuperClientForm />} />
            <Route path="clients/:id"          element={<SuperClientDetail />} />
            <Route path="clients/:id/edit"     element={<SuperClientForm />} />
            <Route path="reports"          element={<Reports />} />
            <Route path="reports/downloads" element={<ReportsModule />} />
            <Route path="users"            element={<Users />} />
            <Route path="invoices"              element={<Navigate to="/super/invoices/franchise" replace />} />
            <Route path="invoices/my"           element={<SuperInvoices scope="my" />} />
            <Route path="invoices/franchise"    element={<SuperInvoices scope="franchise" />} />
            <Route path="invoices/new"          element={<SuperInvoiceForm />} />
            {/* Created invoices are finalized documents and cannot be edited */}
            <Route path="invoices/:id/edit"     element={<Navigate to="/super/invoices/my" replace />} />
            <Route path="quotations"            element={<Navigate to="/super/quotations/franchise" replace />} />
            <Route path="quotations/my"         element={<SuperQuotations scope="my" />} />
            <Route path="quotations/franchise"  element={<SuperQuotations scope="franchise" />} />
            <Route path="quotations/new"        element={<SuperQuotationForm />} />
            <Route path="quotations/:id/edit"   element={<SuperQuotationForm />} />
            <Route path="settings"              element={<SuperAdminSettings />} />
          </Route>

          {/* Franchise Admin / Staff Routes */}
          <Route path="/" element={
            <ProtectedRoute>
              <AppShell />
            </ProtectedRoute>
          }>
            <Route path="dashboard"           element={<FranchiseDashboard />} />
            <Route path="clients"             element={<Clients />} />
            <Route path="clients/new"         element={<ClientForm />} />
            <Route path="clients/:id"         element={<ClientDetail />} />
            <Route path="clients/:id/edit"    element={<ClientForm />} />
            <Route path="quotations"          element={<Quotations />} />
            <Route path="quotations/new"      element={<QuotationForm />} />
            <Route path="quotations/:id/edit" element={<QuotationForm />} />
            <Route path="reports"             element={<ReportsModule />} />
            <Route path="invoices"            element={<Invoices />} />
            <Route path="invoices/new"        element={<InvoiceForm />} />
            {/* Created invoices are finalized documents and cannot be edited */}
            <Route path="invoices/:id/edit"   element={<Navigate to="/invoices" replace />} />
            <Route path="profile"             element={<Profile />} />
          </Route>

          <Route path="*" element={<RootRedirect />} />
        </Routes>
      </BrowserRouter>
    </AuthProvider>
  );
}
