import { QueryClientProvider, type QueryClient } from '@tanstack/react-query'
import { render } from '@testing-library/react'
import { createMemoryRouter, RouterProvider } from 'react-router'
import { vi } from 'vitest'
import { createQueryClient } from '../app/queryClient'
import { routes } from '../app/routes'

export type Call = { method: string; path: string; body?: Record<string, unknown> }
type Answer = (call: Call) => Response | Promise<Response>

export const problem = (status: number, data: object) => Response.json(data, { status })

/** Answers by "POST /orders". Unknown requests fail the test. */
export function fakeServer(answers: Record<string, Answer>) {
  const calls: Call[] = []
  document.cookie = 'XSRF-TOKEN=token'
  vi.stubGlobal('scrollTo', vi.fn())
  vi.stubGlobal(
    'fetch',
    vi.fn(async (url: string, options: RequestInit = {}) => {
      const call: Call = {
        method: options.method ?? 'GET',
        path: url.replace('/api', ''),
        body: options.body ? JSON.parse(String(options.body)) : undefined,
      }
      calls.push(call)
      const answer = answers[`${call.method} ${call.path}`]
      if (!answer) throw new Error(`Unexpected request: ${call.method} ${call.path}`)
      return answer(call)
    }),
  )

  return {
    answers,
    calls,
    to: (method: string, path: string) => calls.filter((call) => call.method === method && call.path === path),
  }
}

export function openPage(entry: string | { pathname: string; state: unknown }) {
  const client: QueryClient = createQueryClient()
  const router = createMemoryRouter(routes, { initialEntries: [entry] })
  render(
    <QueryClientProvider client={client}>
      <RouterProvider router={router} />
    </QueryClientProvider>,
  )
  return { client, router }
}
