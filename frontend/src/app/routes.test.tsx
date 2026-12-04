import { QueryClientProvider } from '@tanstack/react-query'
import { render, screen } from '@testing-library/react'
import { createMemoryRouter, RouterProvider } from 'react-router'
import { beforeEach, expect, test, vi } from 'vitest'
import { createQueryClient } from './queryClient'
import { routes } from './routes'

function open(path: string) {
  const router = createMemoryRouter(routes, { initialEntries: [path] })
  render(
    <QueryClientProvider client={createQueryClient()}>
      <RouterProvider router={router} />
    </QueryClientProvider>,
  )
  return router
}

beforeEach(() => {
  vi.stubGlobal('scrollTo', vi.fn())
})

test('the home page shows the study project note', () => {
  open('/')
  expect(screen.getByRole('heading', { name: 'Ameba: game keys, DLC and gift cards' })).toBeInTheDocument()
  expect(screen.getByText(/not affiliated with Eneba/)).toBeInTheDocument()
})

test('a guest is sent to sign in and the page is remembered', async () => {
  vi.stubGlobal('fetch', vi.fn(async () => Response.json({ message: 'Unauthenticated.' }, { status: 401 })))
  const router = open('/orders/abc?from=mail')

  expect(await screen.findByRole('heading', { name: 'Sign in' })).toBeInTheDocument()
  expect(new URLSearchParams(router.state.location.search).get('next')).toBe('/orders/abc?from=mail')
})

test('a signed-in user can open orders', async () => {
  vi.stubGlobal('fetch', vi.fn(async () => Response.json({ email: 'test@example.com' })))
  open('/orders')
  expect(await screen.findByRole('heading', { name: 'Orders' })).toBeInTheDocument()
})

test('an unknown address says so and offers a way on', () => {
  open('/no/such/page')
  expect(screen.getByRole('heading', { name: 'Page not found' })).toBeInTheDocument()
  expect(screen.getByRole('link', { name: 'Go to the store' })).toHaveAttribute('href', '/store')
  expect(screen.getByRole('link', { name: 'Go to the home page' })).toHaveAttribute('href', '/')
})
