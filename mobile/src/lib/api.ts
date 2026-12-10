import { API_URL } from './config';
import type { Envelope } from './types';

/**
 * An API failure. status 0 means the server could not be reached.
 * errors holds Laravel's field messages on a 422.
 */
export class ApiError extends Error {
  constructor(
    message: string,
    public status: number,
    public errors: Record<string, string[]> = {},
  ) {
    super(message);
    this.name = 'ApiError';
  }
}

let token: string | null = null;
let onUnauthorized: (() => void) | null = null;

export function setApiToken(value: string | null) {
  token = value;
}

/** Called when a signed-in request gets 401 (token revoked or expired). */
export function setUnauthorizedHandler(handler: (() => void) | null) {
  onUnauthorized = handler;
}

type Query = Record<string, string | number | boolean | null | undefined>;

interface RequestOptions {
  method?: 'GET' | 'POST' | 'PUT' | 'DELETE';
  body?: unknown;
  query?: Query;
}

function buildUrl(path: string, query?: Query): string {
  const params = Object.entries(query ?? {})
    .filter(([, value]) => value !== undefined && value !== null && value !== '')
    .map(([key, value]) => `${encodeURIComponent(key)}=${encodeURIComponent(String(value))}`)
    .join('&');

  return `${API_URL}${path}${params ? `?${params}` : ''}`;
}

export async function request<T>(path: string, { method = 'GET', body, query }: RequestOptions = {}): Promise<Envelope<T>> {
  let response: Response;

  try {
    response = await fetch(buildUrl(path, query), {
      method,
      headers: {
        Accept: 'application/json',
        ...(body !== undefined ? { 'Content-Type': 'application/json' } : {}),
        ...(token ? { Authorization: `Bearer ${token}` } : {}),
      },
      body: body !== undefined ? JSON.stringify(body) : undefined,
    });
  } catch {
    throw new ApiError(`Can't reach the server at ${API_URL}. Check your connection.`, 0);
  }

  const json = await response.json().catch(() => null);

  if (!response.ok) {
    if (response.status === 401 && token) {
      onUnauthorized?.();
    }

    throw new ApiError(json?.message ?? `Request failed (${response.status}).`, response.status, json?.errors ?? {});
  }

  return json as Envelope<T>;
}

export const api = {
  get: <T>(path: string, query?: Query) => request<T>(path, { query }),
  post: <T>(path: string, body?: unknown) => request<T>(path, { method: 'POST', body: body ?? {} }),
  put: <T>(path: string, body?: unknown) => request<T>(path, { method: 'PUT', body: body ?? {} }),
  delete: <T>(path: string) => request<T>(path, { method: 'DELETE' }),
};

/** A message to show for any error. */
export function errorMessage(error: unknown): string {
  if (error instanceof ApiError) {
    const first = Object.values(error.errors)[0]?.[0];

    // Laravel's 422 message only says "invalid"; the first field message says why.
    return error.status === 422 && first ? first : error.message;
  }

  return error instanceof Error ? error.message : 'Something went wrong.';
}

/** The first message per field from a 422, for showing under inputs. */
export function fieldErrors(error: unknown): Record<string, string> {
  if (!(error instanceof ApiError)) {
    return {};
  }

  return Object.fromEntries(Object.entries(error.errors).map(([field, messages]) => [field, messages[0]]));
}
