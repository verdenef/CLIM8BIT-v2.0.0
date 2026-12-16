import { createContext, useContext, useState, useEffect, ReactNode } from 'react';
import { api, SESSION_EXPIRED_EVENT } from '@/Utils/api';

export interface User {
  id: number;
  email: string;
  name: string;
  temperature_unit?: 'C' | 'F';
}

interface AuthContextType {
  user: User | null;
  login: (email: string, password: string) => Promise<void>;
  signup: (email: string, username: string, password: string) => Promise<void>;
  logout: () => Promise<void>;
  updateEmail: (newEmail: string, password: string) => Promise<void>;
  updateUsername: (newUsername: string) => Promise<void>;
  changePassword: (currentPassword: string, newPassword: string) => Promise<void>;
  deleteAccount: (password: string) => Promise<void>;
  setTemperatureUnit: (unit: 'C' | 'F') => Promise<void>;
}

const AuthContext = createContext<AuthContextType | undefined>(undefined);

/** `initialUser` comes from the server session, so the page never shows an account that is signed out. */
export function AuthProvider({ initialUser, children }: { initialUser: User | null; children: ReactNode }) {
  const [user, setUser] = useState<User | null>(initialUser);

  useEffect(() => {
    localStorage.removeItem('clim8bit_user'); // Left behind by earlier versions.

    const signOut = () => setUser(null);
    window.addEventListener(SESSION_EXPIRED_EVENT, signOut);
    return () => window.removeEventListener(SESSION_EXPIRED_EVENT, signOut);
  }, []);

  const login = async (email: string, password: string) => {
    setUser((await api('POST', '/login', { email, password })).user);
  };

  const signup = async (email: string, username: string, password: string) => {
    const data = await api('POST', '/register', { email, name: username, password, password_confirmation: password });
    setUser(data.user);
  };

  const logout = async () => {
    await api('POST', '/logout');
    setUser(null);
  };

  const updateEmail = async (email: string, password: string) => {
    setUser((await api('PUT', '/user/email', { email, password })).user);
  };

  const updateUsername = async (username: string) => {
    setUser((await api('PUT', '/user/username', { username })).user);
  };

  const changePassword = async (currentPassword: string, newPassword: string) => {
    await api('PUT', '/user/password', {
      current_password: currentPassword,
      password: newPassword,
      password_confirmation: newPassword,
    });
  };

  const deleteAccount = async (password: string) => {
    await api('DELETE', '/user', { password });
    setUser(null);
  };

  const setTemperatureUnit = async (unit: 'C' | 'F') => {
    if (!user) return;
    setUser((await api('PUT', '/user/preferences', { temperature_unit: unit })).user);
  };

  return (
    <AuthContext.Provider value={{ user, login, signup, logout, updateEmail, updateUsername, changePassword, deleteAccount, setTemperatureUnit }}>
      {children}
    </AuthContext.Provider>
  );
}

export function useAuth() {
  const context = useContext(AuthContext);
  if (context === undefined) {
    throw new Error('useAuth must be used within an AuthProvider');
  }
  return context;
}
