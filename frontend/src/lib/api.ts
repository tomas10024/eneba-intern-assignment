import { trackRequest } from './pendingRequests'

export class ApiError extends Error {
  readonly status: number
  /** Laravel validation messages by field name. */
  readonly fields: Record<string, string[]>

  constructor(status: number, message: string, fields: Record<string, string[]> = {}) {
    super(message)
    this.name = 'ApiError'
    this.status = status
    this.fields = fields
  }
}

type Method = 'GET' | 'POST' | 'PUT' | 'PATCH' | 'DELETE'
type Options = { method?: Method; body?: unknown; signal?: AbortSignal }

const SESSION_EXPIRED = 419

function readCookie(name: string): string | undefined {
  const pair = document.cookie.split('; ').find((cookie) => cookie.startsWith(`${name}=`))
  return pair && decodeURIComponent(pair.slice(name.length + 1))
}

async function refreshCsrfCookie(signal?: AbortSignal) {
  await fetch('/sanctum/csrf-cookie', { credentials: 'same-origin', signal })
}

async function send(path: string, { method = 'GET', body, signal }: Options) {
  const headers: Record<string, string> = { Accept: 'application/json' }
  if (body !== undefined) headers['Content-Type'] = 'application/json'

  if (method !== 'GET') {
    if (!readCookie('XSRF-TOKEN')) await refreshCsrfCookie(signal)
    const token = readCookie('XSRF-TOKEN')
    if (token) headers['X-XSRF-TOKEN'] = token
  }

  return fetch(`/api${path}`, {
    method,
    headers,
    body: body === undefined ? undefined : JSON.stringify(body),
    credentials: 'same-origin',
    signal,
  })
}

export async function api<T>(path: string, options: Options = {}): Promise<T> {
  const finished = trackRequest()

  try {
    let response = await send(path, options)

    // The token is checked before anything runs, so repeating the request is safe.
    if (response.status === SESSION_EXPIRED) {
      await refreshCsrfCookie(options.signal)
      response = await send(path, options)
    }

    if (response.status === 204) return undefined as T

    const data = await response.json().catch(() => undefined)

    if (!response.ok) {
      throw new ApiError(response.status, data?.message ?? 'Something went wrong.', data?.errors)
    }
    if (data === undefined) throw new ApiError(response.status, 'The server sent an unexpected answer.')

    return data as T
  } finally {
    finished()
  }
}
