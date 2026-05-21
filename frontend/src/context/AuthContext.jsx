import { createContext, useContext, useState, useCallback } from 'react';
import { api } from '../api/client.js';

const AuthContext = createContext(null);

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

    if (!res?.data?.token) {
      throw new Error('Invalid response from server');
    }

    localStorage.setItem('ennkha_token', res.data.token);
    localStorage.setItem('ennkha_user', JSON.stringify(res.data.user));
    setUser(res.data.user);
    return res.data.user;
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
