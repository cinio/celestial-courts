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
  /** Sent as JSON, or as multipart when it is FormData. */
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

  // fetch sets the multipart Content-Type (with its boundary) itself.
  const isForm = body instanceof FormData;

  try {
    response = await fetch(buildUrl(path, query), {
      method,
      headers: {
        Accept: 'application/json',
        ...(body !== undefined && !isForm ? { 'Content-Type': 'application/json' } : {}),
        ...(token ? { Authorization: `Bearer ${token}` } : {}),
      },
      body: body === undefined ? undefined : isForm ? body : JSON.stringify(body),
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
  /** POST a picked photo as multipart field `image`. */
  upload: <T>(path: string, photo: PickedPhoto) => {
    const form = new FormData();
    // React Native's FormData takes a { uri, name, type } object for files.
    form.append('image', { uri: photo.uri, name: photo.name, type: photo.type } as unknown as Blob);

    return request<T>(path, { method: 'POST', body: form });
  },
};

export interface PickedPhoto {
  uri: string;
  name: string;
  type: string;
}

/** A message to show for any error. */
export function errorMessage(error: unknown): string {
  if (error instanceof ApiError) {
    const first = Object.values(error.errors)[0]?.[0];

    // Laravel's 422 message only says "invalid"; the first field message says why.
    return error.status === 422 && first ? first : error.message;
  }

  return error instanceof Error ? error.message : 'Something went wrong.';
}

/**
 * True when a booking failed because the time was taken in the meantime:
 * a 409 race, or a 422 on the time itself. Other refusals (too many
 * unconfirmed holds, too far ahead…) have their own message.
 */
export function isSlotTaken(error: unknown): boolean {
  return error instanceof ApiError && (error.status === 409 || (error.status === 422 && !!error.errors.start_at));
}

/** The first message per field from a 422, for showing under inputs. */
export function fieldErrors(error: unknown): Record<string, string> {
  if (!(error instanceof ApiError)) {
    return {};
  }

  return Object.fromEntries(Object.entries(error.errors).map(([field, messages]) => [field, messages[0]]));
}
