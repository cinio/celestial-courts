import { useQueryClient } from '@tanstack/react-query';
import * as SecureStore from 'expo-secure-store';
import { Platform } from 'react-native';
import { createContext, useCallback, useContext, useEffect, useMemo, useState, type ReactNode } from 'react';

import { api, ApiError, setApiToken, setUnauthorizedHandler } from './api';
import type { Role, User } from './types';

const TOKEN_KEY = 'celestial_courts_token';

// expo-secure-store has no web implementation, so the browser build (used for
// quick testing in Chrome) keeps the token in localStorage instead.
const tokenStore =
  Platform.OS === 'web'
    ? {
        get: async () => globalThis.localStorage?.getItem(TOKEN_KEY) ?? null,
        set: async (token: string) => globalThis.localStorage?.setItem(TOKEN_KEY, token),
        remove: async () => globalThis.localStorage?.removeItem(TOKEN_KEY),
      }
    : {
        get: () => SecureStore.getItemAsync(TOKEN_KEY),
        set: (token: string) => SecureStore.setItemAsync(TOKEN_KEY, token),
        remove: () => SecureStore.deleteItemAsync(TOKEN_KEY),
      };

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
  /** login is an email, or a username for staff accounts an owner created. */
  signIn: (login: string, password: string) => Promise<void>;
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
    await tokenStore.remove().catch(() => undefined);
  }, [queryClient]);

  // Restore the saved session on launch.
  useEffect(() => {
    setUnauthorizedHandler(() => void clearSession());

    (async () => {
      try {
        const token = await tokenStore.get();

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
    await tokenStore.set(data.token);
    setApiToken(data.token);
    setUser(data.user);
  }, []);

  const value = useMemo<AuthContextValue>(
    () => ({
      user,
      isLoading,
      signIn: async (login, password) => {
        const { data } = await api.post<{ user: User; token: string }>('/auth/login', { login, password });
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

/**
 * Owners and staff (not also customers or admins) only see the facilities
 * they own or work at, as the API limits them. They get Bookings (customers'
 * bookings there), Manage and Profile; no Explore.
 */
export function seesOnlyOwnFacilities(user: User | null): boolean {
  return hasRole(user, 'facility-owner', 'facility-staff') && !hasRole(user, 'admin', 'customer');
}

/** Owners, staff and admins get the Manage tab. */
export function isManager(user: User | null): boolean {
  return hasRole(user, 'facility-owner', 'facility-staff', 'admin');
}
