import { beforeEach, expect, test, vi } from 'vitest'
import { api, ApiError } from './api'

beforeEach(() => {
  document.cookie = 'XSRF-TOKEN=; expires=Thu, 01 Jan 1970 00:00:00 GMT'
})

test('a change request fetches the token first and sends it', async () => {
  const fetchMock = vi.fn(async (url: string, _init?: RequestInit) => {
    if (url === '/sanctum/csrf-cookie') {
      document.cookie = 'XSRF-TOKEN=a%3Db'
      return new Response(null, { status: 204 })
    }
    return Response.json({ ok: true })
  })
  vi.stubGlobal('fetch', fetchMock)

  await api('/orders', { method: 'POST', body: {} })

  expect(fetchMock.mock.calls.map(([url]) => url)).toEqual(['/sanctum/csrf-cookie', '/api/orders'])
  expect(fetchMock.mock.calls[1][1]?.headers).toMatchObject({ 'X-XSRF-TOKEN': 'a=b' })
})

test('an expired token is refreshed once', async () => {
  document.cookie = 'XSRF-TOKEN=old'
  const urls: string[] = []
  vi.stubGlobal('fetch', vi.fn(async (url: string) => {
    urls.push(url)
    if (url === '/sanctum/csrf-cookie') return new Response(null, { status: 204 })
    return Response.json({}, { status: urls.length === 1 ? 419 : 200 })
  }))

  await api('/orders', { method: 'POST', body: {} })

  expect(urls).toEqual(['/api/orders', '/sanctum/csrf-cookie', '/api/orders'])
})

test('validation messages reach the caller', async () => {
  vi.stubGlobal('fetch', vi.fn(async () =>
    Response.json({ message: 'Invalid.', errors: { email: ['Taken.'] } }, { status: 422 })))

  const error = await api('/user').catch((reason: unknown) => reason)

  expect(error).toBeInstanceOf(ApiError)
  expect(error).toMatchObject({ status: 422, fields: { email: ['Taken.'] } })
})

test('an answer that is not JSON is explained', async () => {
  vi.stubGlobal('fetch', vi.fn(async () => new Response('<html>Proxy page</html>', { status: 200 })))

  const error = await api('/home/layout').catch((reason: unknown) => reason)

  expect(error).toMatchObject({ status: 200, message: 'The server sent an unexpected answer.' })
})
