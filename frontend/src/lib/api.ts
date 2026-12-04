import { guestId } from './guest'
import { trackRequest } from './pendingRequests'

export class ApiError extends Error {
  readonly status: number
  /** Laravel validation messages by field name. */
  readonly fields: Record<string, string[]>
  /** Why a checkout was refused, for example "cart_changed". */
  readonly reason?: string
  readonly orderId?: string

  constructor(status: number, message: string, data: { errors?: Record<string, string[]>; reason?: string; order_id?: string } = {}) {
    super(message)
    this.name = 'ApiError'
    this.status = status
    this.fields = data.errors ?? {}
    this.reason = data.reason
    this.orderId = data.order_id
  }
}

type Method = 'GET' | 'POST' | 'PUT' | 'PATCH' | 'DELETE'
type Options = {
  method?: Method
  body?: unknown
  signal?: AbortSignal
  /** An address that changes nothing and needs no session. Asking for a token would create one. */
  isPublic?: boolean
}

const SESSION_EXPIRED = 419

function readCookie(name: string): string | undefined {
  const pair = document.cookie.split('; ').find((cookie) => cookie.startsWith(`${name}=`))
  return pair && decodeURIComponent(pair.slice(name.length + 1))
}

async function refreshCsrfCookie(signal?: AbortSignal) {
  await fetch('/sanctum/csrf-cookie', { credentials: 'same-origin', signal })
}

async function send(path: string, { method = 'GET', body, signal, isPublic = false }: Options) {
  const headers: Record<string, string> = { Accept: 'application/json', 'X-Guest-Id': guestId() }
  if (body !== undefined) headers['Content-Type'] = 'application/json'

  if (method !== 'GET' && !isPublic) {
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
      throw new ApiError(response.status, data?.message || 'Something went wrong.', data)
    }
    if (data === undefined) throw new ApiError(response.status, 'The server sent an unexpected answer.')

    return data as T
  } finally {
    finished()
  }
}
