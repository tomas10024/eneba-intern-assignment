import { QueryClientProvider, useQuery, type QueryClient } from '@tanstack/react-query'
import { act, render, screen, waitFor } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { createMemoryRouter, RouterProvider } from 'react-router'
import { beforeEach, expect, test, vi } from 'vitest'
import { createQueryClient } from '../../app/queryClient'
import { routes } from '../../app/routes'
import { api } from '../../lib/api'
import { CART_STORAGE_KEY } from '../cart/cartStorage'
import { USER_KEY } from './authCache'
import { AuthSync } from './AuthSync'
import { AUTH_CHANNEL } from './authChannel'

type Answer = () => Response | Promise<Response>

const guest: Answer = () => Response.json({ message: 'Unauthenticated.' }, { status: 401 })
const buyer: Answer = () => Response.json({ email: 'buyer@example.com' })

let answers: Record<string, Answer>
let calls: { path: string; method: string; body?: unknown }[]
let client: QueryClient

beforeEach(() => {
  calls = []
  answers = { '/api/user': guest, '/sanctum/csrf-cookie': () => new Response(null, { status: 204 }) }
  localStorage.clear()
  vi.stubGlobal('scrollTo', vi.fn())
  vi.stubGlobal(
    'fetch',
    vi.fn(async (path: string, options: RequestInit = {}) => {
      calls.push({ path, method: options.method ?? 'GET', body: options.body ? JSON.parse(String(options.body)) : undefined })
      const answer = answers[path]
      if (!answer) throw new Error(`Unexpected request: ${path}`)

      return new Promise<Response>((resolve, reject) => {
        options.signal?.addEventListener('abort', () => reject(new DOMException('Aborted', 'AbortError')))
        Promise.resolve(answer()).then(resolve, reject)
      })
    }),
  )
})

function open(path: string, entries = [path]) {
  client = createQueryClient()
  const router = createMemoryRouter(routes, { initialEntries: entries })
  render(
    <QueryClientProvider client={client}>
      <AuthSync />
      <RouterProvider router={router} />
    </QueryClientProvider>,
  )
  return router
}

async function signIn() {
  const user = userEvent.setup()
  await user.type(await screen.findByLabelText('Email'), 'buyer@example.com')
  await user.type(screen.getByLabelText('Password'), 'amoeba river 42')
  await user.click(screen.getByRole('button', { name: 'Sign in' }))
}

const heading = (name: string) => screen.findByRole('heading', { name })

test('signing in opens the remembered page and Back does not return to the form', async () => {
  answers['/api/login'] = buyer
  const router = open('/orders?page=2', ['/store', '/orders?page=2'])
  await heading('Sign in')
  await signIn()

  await heading('Orders')
  expect(router.state.location.search).toBe('?page=2')
  expect(calls.find((call) => call.path === '/api/login')?.body).toEqual({ email: 'buyer@example.com', password: 'amoeba river 42' })
  expect(screen.getByText('buyer@example.com')).toBeInTheDocument()

  // The answer of sign in is used as it is, nothing is asked again.
  expect(calls.filter((call) => call.path === '/api/user')).toHaveLength(1)

  await act(() => router.navigate(-1))
  await heading('Store')
})

test('the demo button signs in as the shared demo buyer and opens the remembered page', async () => {
  answers['/api/login/demo'] = () => Response.json({ email: 'demo@example.com' })
  open('/login?next=/orders')

  expect(await screen.findByText(/Email demo@example.com, password ameba-demo-2026/)).toBeInTheDocument()
  await userEvent.click(await screen.findByRole('button', { name: 'Sign in as demo buyer' }))

  await heading('Orders')
  expect(screen.getByText('demo@example.com')).toBeInTheDocument()
  expect(calls.find((call) => call.path === '/api/login/demo')?.body).toBeUndefined()
})

test('a demo sign in that fails says why', async () => {
  answers['/api/login/demo'] = () => Response.json({ message: 'Too many attempts. Try again in 60 seconds.' }, { status: 429 })
  open('/login')

  await userEvent.click(await screen.findByRole('button', { name: 'Sign in as demo buyer' }))

  expect(await screen.findByRole('alert')).toHaveTextContent('Too many attempts')
  expect(client.getQueryData(USER_KEY)).toBeNull()
})

test('a return address on another site is ignored', async () => {
  answers['/api/login'] = buyer
  const router = open(`/login?next=${encodeURIComponent('/..//example.com')}`)
  await signIn()
  await heading('Ameba: game keys, DLC and gift cards')
  expect(router.state.location.pathname).toBe('/')
})

test('someone already signed in does not see the form', async () => {
  answers['/api/user'] = buyer
  open('/login?next=/orders')
  await heading('Orders')
})

test('a wrong password is shown by the field and focused, and nobody is signed in', async () => {
  answers['/api/login'] = () =>
    Response.json({ message: 'x', errors: { email: ['The email or password is wrong.'] } }, { status: 422 })
  open('/login')
  await signIn()

  const email = await screen.findByLabelText('Email')
  await waitFor(() => expect(email).toHaveAccessibleDescription(/email or password is wrong/))
  expect(email).toHaveFocus()
  expect(email).toHaveValue('buyer@example.com')
  expect(client.getQueryData(USER_KEY)).toBeNull()
})

test('too many attempts and an unreachable server are explained', async () => {
  answers['/api/login'] = () => Response.json({ message: 'Too many attempts. Try again in 60 seconds.' }, { status: 429 })
  open('/login')
  await signIn()
  expect(await screen.findByRole('alert')).toHaveTextContent('Try again in 60 seconds')

  answers['/api/login'] = () => Promise.reject(new TypeError('Failed to fetch'))
  await userEvent.click(screen.getByRole('button', { name: 'Sign in' }))
  await waitFor(() => expect(screen.getByRole('alert')).toHaveTextContent('server cannot be reached'))
})

test('a double click sends one request', async () => {
  let answer!: (response: Response) => void
  answers['/api/login'] = () => new Promise((resolve) => (answer = resolve))
  open('/login')
  await signIn()
  await userEvent.click(screen.getByRole('button', { name: 'Please wait…' }))
  await act(async () => answer(Response.json({ email: 'buyer@example.com' })))

  await heading('Ameba: game keys, DLC and gift cards')
  expect(calls.filter((call) => call.path === '/api/login')).toHaveLength(1)
})

test('a slow guest answer cannot sign the visitor out again', async () => {
  let late!: (response: Response) => void
  answers['/api/user'] = () => new Promise((resolve) => (late = resolve))
  answers['/api/login'] = buyer
  open('/login?next=/orders')
  await signIn()
  await heading('Orders')

  await act(async () => late(Response.json({ message: 'Unauthenticated.' }, { status: 401 })))
  expect(client.getQueryData(USER_KEY)).toEqual({ email: 'buyer@example.com' })
  expect(screen.getByRole('heading', { name: 'Orders' })).toBeInTheDocument()
})

test('registering needs the same password twice and keeps the return address', async () => {
  answers['/api/register'] = buyer
  const user = userEvent.setup()
  open('/login?next=/orders')
  await user.click(await screen.findByRole('link', { name: 'Create account' }))

  await user.type(screen.getByLabelText('Email'), 'buyer@example.com')
  await user.type(screen.getByLabelText('Password'), 'amoeba river 42')
  await user.type(screen.getByLabelText('Repeat password'), 'amoeba river 43')
  await user.click(screen.getByRole('button', { name: 'Create account' }))
  expect(screen.getByLabelText('Repeat password')).toHaveAccessibleDescription(/different/)
  expect(calls.some((call) => call.path === '/api/register')).toBe(false)

  await user.clear(screen.getByLabelText('Repeat password'))
  await user.type(screen.getByLabelText('Repeat password'), 'amoeba river 42')
  await user.click(screen.getByRole('button', { name: 'Create account' }))
  await heading('Orders')
})

test('signing out clears the cart and personal data but keeps the catalogue', async () => {
  answers['/api/user'] = buyer
  answers['/api/logout'] = () => new Response(null, { status: 204 })
  localStorage.setItem(CART_STORAGE_KEY, '[]')
  open('/')
  await screen.findByText('buyer@example.com')
  client.setQueryData(['me', 'orders'], ['secret order'])
  client.setQueryData(['products'], ['game'])

  await userEvent.click(screen.getByRole('button', { name: 'Sign out' }))

  await screen.findByRole('link', { name: 'Sign in' })
  expect(localStorage.getItem(CART_STORAGE_KEY)).toBeNull()
  expect(client.getQueryData(['me', 'orders'])).toBeUndefined()
  expect(client.getQueryData(['products'])).toEqual(['game'])
})

test('a failed sign out does not pretend to have worked', async () => {
  answers['/api/user'] = buyer
  answers['/api/logout'] = () => new Response(null, { status: 500 })
  localStorage.setItem(CART_STORAGE_KEY, '[]')
  open('/')
  await screen.findByText('buyer@example.com')
  await userEvent.click(screen.getByRole('button', { name: 'Sign out' }))

  expect(await screen.findByRole('alert')).toHaveTextContent('Could not sign out')
  expect(screen.getByText('buyer@example.com')).toBeInTheDocument()
  expect(localStorage.getItem(CART_STORAGE_KEY)).toBe('[]')
})

test('signing in keeps the cart', async () => {
  answers['/api/login'] = buyer
  localStorage.setItem(CART_STORAGE_KEY, '[1]')
  open('/login')
  await signIn()
  await heading('Ameba: game keys, DLC and gift cards')
  expect(localStorage.getItem(CART_STORAGE_KEY)).toBe('[1]')
})

test('a session that ended sends the visitor to sign in and keeps the cart', async () => {
  answers['/api/user'] = buyer
  answers['/api/orders'] = guest
  localStorage.setItem(CART_STORAGE_KEY, '[1]')
  const router = open('/orders')
  await heading('Orders')
  client.setQueryData(['me', 'orders'], ['secret order'])

  await act(async () => {
    await client.fetchQuery({ queryKey: ['me', 'other'], queryFn: () => api('/orders') }).catch(() => {})
  })

  await heading('Sign in')
  expect(new URLSearchParams(router.state.location.search).get('next')).toBe('/orders')
  expect(client.getQueryData(['me', 'orders'])).toBeUndefined()
  expect(localStorage.getItem(CART_STORAGE_KEY)).toBe('[1]')
})

test('a failed background check does not throw a known user out', async () => {
  answers['/api/user'] = buyer
  open('/orders')
  await heading('Orders')
  answers['/api/user'] = () => new Response(null, { status: 403 })
  await act(() => client.refetchQueries({ queryKey: USER_KEY }))

  expect(client.getQueryState(USER_KEY)?.status).toBe('error')
  expect(screen.getByRole('heading', { name: 'Orders' })).toBeInTheDocument()
})

test('a failed first check can be tried again', async () => {
  answers['/api/user'] = () => new Response(null, { status: 403 })
  open('/orders')
  const again = await screen.findByRole('button', { name: 'Try again' })
  answers['/api/user'] = buyer
  await userEvent.click(again)
  await heading('Orders')
})

test('another account from another tab replaces the user and forgets personal data', async () => {
  answers['/api/user'] = buyer
  open('/')
  await screen.findByText('buyer@example.com')
  client.setQueryData(['me', 'orders'], ['secret order'])

  answers['/api/user'] = () => Response.json({ email: 'other@example.com' })
  const otherTab = new BroadcastChannel(AUTH_CHANNEL)
  otherTab.postMessage('changed')

  await screen.findByText('other@example.com')
  otherTab.close()
  expect(client.getQueryData(['me', 'orders'])).toBeUndefined()
})

test('personal data on screen is loaded again for the next visitor', async () => {
  const load = vi.fn(async () => (client.getQueryData(USER_KEY) ? 'mine' : 'for guests'))
  function Recent() {
    return <p>{useQuery({ queryKey: ['me', 'recent'], queryFn: load }).data}</p>
  }
  answers['/api/user'] = buyer
  answers['/api/logout'] = () => new Response(null, { status: 204 })
  open('/')
  await screen.findByText('buyer@example.com')
  render(
    <QueryClientProvider client={client}>
      <Recent />
    </QueryClientProvider>,
  )
  await screen.findByText('mine')

  await userEvent.click(screen.getByRole('button', { name: 'Sign out' }))
  await screen.findByText('for guests')
  expect(screen.queryByText('mine')).not.toBeInTheDocument()
})

test('Enter while signing in sends nothing more', async () => {
  let answer!: (response: Response) => void
  answers['/api/login'] = () => new Promise((resolve) => (answer = resolve))
  open('/login')
  await signIn()
  await userEvent.type(screen.getByLabelText('Password'), '{Enter}')
  await act(async () => answer(Response.json({ email: 'buyer@example.com' })))

  await heading('Ameba: game keys, DLC and gift cards')
  expect(calls.filter((call) => call.path === '/api/login')).toHaveLength(1)
})

test('registering while the server cannot be reached marks no field', async () => {
  answers['/api/register'] = () => Promise.reject(new TypeError('Failed to fetch'))
  const user = userEvent.setup()
  open('/register')
  await user.type(await screen.findByLabelText('Email'), 'buyer@example.com')
  await user.type(screen.getByLabelText('Password'), 'amoeba river 42')
  await user.type(screen.getByLabelText('Repeat password'), 'amoeba river 42')
  await user.click(screen.getByRole('button', { name: 'Create account' }))

  expect(await screen.findByRole('alert')).toHaveTextContent('server cannot be reached')
  expect(screen.getByLabelText('Email')).not.toHaveAttribute('aria-invalid', 'true')
})

test('the sign out button waits for the answer', async () => {
  let answer!: (response: Response) => void
  answers['/api/user'] = buyer
  answers['/api/logout'] = () => new Promise((resolve) => (answer = resolve))
  open('/')
  await screen.findByText('buyer@example.com')

  await userEvent.click(screen.getByRole('button', { name: 'Sign out' }))
  expect(screen.getByRole('button', { name: 'Signing out…' })).toBeDisabled()
  await act(async () => answer(new Response(null, { status: 204 })))
  await screen.findByRole('link', { name: 'Sign in' })
})
