import { useState } from 'react';
import { Navigate } from 'react-router-dom';
import { useAuth } from '../context/AuthContext.jsx';
import logo from '../assets/logo_1.png';
import {
  AlertCircle,
  ArrowRight,
  Eye,
  EyeOff,
  Lock,
  Mail,
  Sparkles,
} from 'lucide-react';

export default function Login() {
  const { login, user, isSuperAdmin } = useAuth();

  const [form, setForm] = useState({ email: '', password: '' });
  const [show, setShow] = useState(false);
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState('');

  if (user) {
    return <Navigate to={isSuperAdmin ? '/super/dashboard' : '/dashboard'} replace />;
  }

  const handleSubmit = async (e) => {
    e.preventDefault();
    setError('');
    setLoading(true);
    try {
      await login(form.email, form.password);
      // Auth state update triggers the redirect above.
    } catch (err) {
      setError(err.message || 'Login failed');
    } finally {
      setLoading(false);
    }
  };

  return (
    <div className="min-h-screen overflow-hidden bg-[#f4f7fb] text-secondary">
      <div className="pointer-events-none absolute inset-0 bg-[linear-gradient(115deg,rgba(0,82,255,0.08),transparent_34%),linear-gradient(245deg,rgba(16,185,129,0.12),transparent_32%)]" />
      <div className="pointer-events-none absolute inset-0 bg-[radial-gradient(circle_at_1px_1px,rgba(30,41,59,0.09)_1px,transparent_0)] [background-size:28px_28px]" />

      <main className="relative grid min-h-screen lg:grid-cols-[1.05fr_0.95fr]">
        <section className="hidden min-h-screen flex-col overflow-hidden bg-secondary px-10 py-9 text-white lg:flex xl:px-14">
          <div className="absolute inset-y-0 left-0 w-2/3 bg-[linear-gradient(145deg,rgba(0,82,255,0.42),transparent_58%)]" />
          <div className="relative flex items-center gap-3">
            <div className="flex h-12 w-12 items-center justify-center rounded-2xl bg-white shadow-premium overflow-hidden">
              <img src={logo} alt="EnnKha logo" className="h-full w-full object-contain" />
            </div>
            <div>
              <h1 className="text-xl font-bold">EnnKha Admin</h1>
              <p className="text-sm text-slate-300">No.1 Audit Firm</p>
            </div>
          </div>

          <div className="relative flex flex-1 items-center">
            <div className="max-w-2xl py-12">
              <div className="mb-5 inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/10 px-3 py-1.5 text-sm text-slate-200 backdrop-blur">
                <Sparkles size={14} className="text-emerald-300" />
                Premium command center
              </div>
              <h2 className="max-w-xl text-5xl font-bold leading-tight tracking-normal xl:text-6xl">
                Manage every franchise workflow with calm precision.
              </h2>
              <p className="mt-5 max-w-lg text-base leading-7 text-slate-300">
                A focused workspace for clients, quotations, invoices, reports, and secure team access.
              </p>
            </div>
          </div>
        </section>

        <section className="flex min-h-screen items-center justify-center px-4 py-8 sm:px-6 lg:px-10">
          <div className="w-full max-w-[460px]">
            <div className="mb-8 flex items-center justify-between lg:hidden">
              <div className="flex items-center gap-3">
                <div className="flex h-11 w-11 items-center justify-center rounded-2xl border border-slate-100 bg-white shadow-medium overflow-hidden">
                  <img src={logo} alt="EnnKha logo" className="h-full w-full object-contain" />
                </div>
                <div>
                  <h1 className="text-lg font-bold text-secondary">EnnKha Admin</h1>
                  <p className="text-xs font-medium text-slate-500">No.1 Audit Firm</p>
                </div>
              </div>
              <div className="rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700">
                Secure
              </div>
            </div>

            <div className="rounded-[28px] border border-white/80 bg-white/90 p-6 shadow-premium backdrop-blur sm:p-8">
              <div className="mb-8">
                <div className="mb-6 flex justify-start">
                  <div className="flex h-24 w-56 items-center justify-center rounded-2xl border border-slate-100 bg-white px-0 py-3 shadow-medium">
                    <img
                      src={logo}
                      alt="EnnKha logo"
                      className="h-full w-full object-contain"
                    />
                  </div>
                </div>
                <h2 className="text-3xl font-bold tracking-normal text-secondary">Welcome back</h2>
                <p className="mt-2 text-sm leading-6 text-slate-500">
                  Sign in to continue to your EnnKha workspace.
                </p>
              </div>

              {error && (
                <div className="mb-5 flex items-start gap-3 rounded-2xl border border-red-200 bg-red-50 p-3.5 text-sm text-red-700">
                  <AlertCircle size={18} className="mt-0.5 shrink-0" />
                  <span>{error}</span>
                </div>
              )}

              <form onSubmit={handleSubmit} className="space-y-5">
                <div>
                  <label className="label" htmlFor="email">Email Address</label>
                  <div className="group relative">
                    <Mail size={17} className="absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 transition-colors group-focus-within:text-primary" />
                    <input
                      id="email"
                      type="email"
                      className="input h-12 rounded-xl border-slate-200 bg-slate-50/80 pl-11 pr-4 text-[15px] focus:bg-white"
                      placeholder="you@ennkha.com"
                      value={form.email}
                      onChange={e => setForm(f => ({ ...f, email: e.target.value }))}
                      required
                      autoFocus
                      autoComplete="email"
                    />
                  </div>
                </div>

                <div>
                  <label className="label" htmlFor="password">Password</label>
                  <div className="group relative">
                    <Lock size={17} className="absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 transition-colors group-focus-within:text-primary" />
                    <input
                      id="password"
                      type={show ? 'text' : 'password'}
                      className="input h-12 rounded-xl border-slate-200 bg-slate-50/80 pl-11 pr-12 text-[15px] focus:bg-white"
                      placeholder="Enter your password"
                      value={form.password}
                      onChange={e => setForm(f => ({ ...f, password: e.target.value }))}
                      required
                      autoComplete="current-password"
                    />
                    <button
                      type="button"
                      onClick={() => setShow(s => !s)}
                      className="absolute right-3 top-1/2 flex h-9 w-9 -translate-y-1/2 items-center justify-center rounded-lg text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-700 focus:outline-none focus:ring-2 focus:ring-primary/30"
                      aria-label={show ? 'Hide password' : 'Show password'}
                      title={show ? 'Hide password' : 'Show password'}
                    >
                      {show ? <EyeOff size={17} /> : <Eye size={17} />}
                    </button>
                  </div>
                </div>

                <button
                  type="submit"
                  disabled={loading}
                  className="btn-primary h-12 w-full justify-center rounded-xl text-base shadow-medium shadow-primary/20"
                >
                  {loading ? (
                    <>
                      <span className="h-5 w-5 rounded-full border-2 border-white/30 border-t-white animate-spin" />
                      Signing in...
                    </>
                  ) : (
                    <>
                      Sign In
                      <ArrowRight size={18} />
                    </>
                  )}
                </button>
              </form>

              <div className="mt-8 border-t border-slate-200 pt-5">
                <div className="flex items-center gap-3 rounded-2xl bg-slate-50 px-4 py-3">
                  <div className="flex h-9 w-9 items-center justify-center rounded-xl bg-white text-primary shadow-soft">
                    <Lock size={16} />
                  </div>
                  <div>
                    <p className="text-sm font-semibold text-secondary">Secure admin session</p>
                    <p className="text-xs text-slate-500">Role-based dashboard access</p>
                  </div>
                </div>
              </div>
            </div>

            <p className="mt-6 text-center text-xs font-medium text-slate-400">
              EnnKha No.1 Audit Firm - Franchise Management System
            </p>
          </div>
        </section>
      </main>
    </div>
  );
}
