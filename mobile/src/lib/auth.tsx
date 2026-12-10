import { useQueryClient } from '@tanstack/react-query';
import * as SecureStore from 'expo-secure-store';
import { createContext, useCallback, useContext, useEffect, useMemo, useState, type ReactNode } from 'react';

import { api, ApiError, setApiToken, setUnauthorizedHandler } from './api';
import type { Role, User } from './types';

const TOKEN_KEY = 'celestial_courts_token';

interface RegisterInput {
  name: string;
  email: string;
  phone?: string;
  password: string;
  password_confirmation: string;
}

interface AuthContextValue {
  user: User | null;
  isLoading: boolean;
  signIn: (email: string, password: string) => Promise<void>;
  register: (input: RegisterInput) => Promise<void>;
  signOut: () => Promise<void>;
  setUser: (user: User) => void;
}

const AuthContext = createContext<AuthContextValue | null>(null);

export function AuthProvider({ children }: { children: ReactNode }) {
  const queryClient = useQueryClient();
  const [user, setUser] = useState<User | null>(null);
  const [isLoading, setIsLoading] = useState(true);

  const clearSession = useCallback(async () => {
    setApiToken(null);
    setUser(null);
    queryClient.clear();
    await SecureStore.deleteItemAsync(TOKEN_KEY).catch(() => undefined);
  }, [queryClient]);

  // Restore the saved session on launch.
  useEffect(() => {
    setUnauthorizedHandler(() => void clearSession());

    (async () => {
      try {
        const token = await SecureStore.getItemAsync(TOKEN_KEY);

        if (token) {
          setApiToken(token);
          const { data } = await api.get<User>('/auth/me');
          setUser(data);
        }
      } catch (error) {
        // A revoked token signs out; a network error keeps the token for next launch.
        if (error instanceof ApiError && error.status === 401) {
          await clearSession();
        } else {
          setApiToken(null);
        }
      } finally {
        setIsLoading(false);
      }
    })();

    return () => setUnauthorizedHandler(null);
  }, [clearSession]);

  const startSession = useCallback(async (data: { user: User; token: string }) => {
    await SecureStore.setItemAsync(TOKEN_KEY, data.token);
    setApiToken(data.token);
    setUser(data.user);
  }, []);

  const value = useMemo<AuthContextValue>(
    () => ({
      user,
      isLoading,
      signIn: async (email, password) => {
        const { data } = await api.post<{ user: User; token: string }>('/auth/login', { email, password });
        await startSession(data);
      },
      register: async (input) => {
        const { data } = await api.post<{ user: User; token: string }>('/auth/register', input);
        await startSession(data);
      },
      signOut: async () => {
        await api.post('/auth/logout').catch(() => undefined);
        await clearSession();
      },
      setUser,
    }),
    [user, isLoading, startSession, clearSession],
  );

  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>;
}

export function useAuth(): AuthContextValue {
  const context = useContext(AuthContext);

  if (!context) {
    throw new Error('useAuth must be used inside <AuthProvider>.');
  }

  return context;
}

export function hasRole(user: User | null, ...roles: Role[]): boolean {
  return !!user?.roles?.some((role) => roles.includes(role));
}

/** Owners, staff and admins get the Manage tab. */
export function isManager(user: User | null): boolean {
  return hasRole(user, 'facility-owner', 'facility-staff', 'admin');
}
