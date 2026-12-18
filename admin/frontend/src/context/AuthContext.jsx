import { createContext, useContext, useState, useCallback, useEffect } from 'react';
import { api } from '../api/client.js';

const AuthContext = createContext(null);

function normalizeUser(profile) {
  if (!profile) return null;
  const franchiseLogo = profile.franchise_logo || profile.co_logo || null;
  return {
    ...profile,
    franchise_name: profile.franchise_name || profile.co_name || '',
    franchise_logo: franchiseLogo,
  };
}

export function AuthProvider({ children }) {
  const [user, setUser] = useState(() => {
    try {
      const stored = localStorage.getItem('ennkha_user');
      return stored ? JSON.parse(stored) : null;
    } catch {
      return null;
    }
  });

  const login = useCallback(async (email, password) => {
    const res = await api.post('/auth/login', { email, password });
    console.log('LOGIN RESPONSE:', res);

    if (!res?.data?.token) {
      throw new Error('Invalid response from server');
    }

    localStorage.setItem('ennkha_token', res.data.token);
    const normalized = normalizeUser(res.data.user);
    localStorage.setItem('ennkha_user', JSON.stringify(normalized));
    setUser(normalized);
    return normalized;
  }, []);

  const logout = useCallback(() => {
    localStorage.removeItem('ennkha_token');
    localStorage.removeItem('ennkha_user');
    setUser(null);
  }, []);

  const updateUser = useCallback((patch) => {
    setUser(prev => {
      const next = { ...prev, ...patch };
      localStorage.setItem('ennkha_user', JSON.stringify(next));
      return next;
    });
  }, []);

  useEffect(() => {
    const token = localStorage.getItem('ennkha_token');
    if (!token || !user) return;

    api.get('/auth/me')
      .then(res => {
        const normalized = normalizeUser(res?.data);
        if (!normalized) return;
        setUser(prev => {
          const merged = { ...prev, ...normalized };
          localStorage.setItem('ennkha_user', JSON.stringify(merged));
          return merged;
        });
      })
      .catch(() => {});
  }, []);

  const isSuperAdmin    = user?.role === 'super_admin';
  const isFranchiseAdmin = user?.role === 'franchise_admin';
  const isStaff         = user?.role === 'staff';

  return (
    <AuthContext.Provider value={{ user, login, logout, updateUser, isSuperAdmin, isFranchiseAdmin, isStaff }}>
      {children}
    </AuthContext.Provider>
  );
}

export const useAuth = () => {
  const ctx = useContext(AuthContext);
  if (!ctx) throw new Error('useAuth must be used inside AuthProvider');
  return ctx;
};
