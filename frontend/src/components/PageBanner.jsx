import { useLocation } from 'react-router-dom';
import { getPageName } from './pageNames.js';

export default function PageBanner() {
  const location = useLocation();
  const pageName = getPageName(location.pathname);

  return (
    <section className="relative overflow-hidden rounded-xl bg-gradient-to-br from-primary-600 via-primary-700 to-violet-600 px-6 py-6 text-white shadow-medium sm:px-8">
      <div className="pointer-events-none absolute -right-14 -top-24 h-72 w-72 rounded-full bg-white/20" />
      <div className="pointer-events-none absolute bottom-[-7.5rem] right-24 h-56 w-56 rounded-full bg-cyan-300/15" />
      <div className="pointer-events-none absolute bottom-[-5rem] left-1/2 h-40 w-40 rounded-full bg-white/10" />

      <div className="relative max-w-3xl">
        <p className="text-sm font-semibold text-white/75">EnnKha Admin</p>
        <h1 className="mt-3 text-3xl font-bold leading-tight tracking-normal sm:text-4xl">
          {pageName}
        </h1>
      </div>
    </section>
  );
}
