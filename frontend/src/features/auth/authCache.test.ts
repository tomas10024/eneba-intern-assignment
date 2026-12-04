import { QueryClient, QueryObserver } from '@tanstack/react-query'
import { afterEach, expect, test, vi } from 'vitest'
import { setUser, stopPersonalRequests, USER_KEY } from './authCache'

const buyer = { email: 'buyer@example.com' }
const clients: QueryClient[] = []

afterEach(() => clients.splice(0).forEach((client) => client.clear()))

/** A page that is already asking "who am I?" as a guest, and gets the answer late. */
function waitingPage() {
  const client = new QueryClient()
  clients.push(client)
  const aborted = vi.fn()
  let answer!: (user: null) => void
  const queryFn = ({ signal }: { signal: AbortSignal }) => {
    signal.addEventListener('abort', aborted)
    return new Promise<typeof buyer | null>((resolve) => (answer = resolve))
  }
  new QueryObserver<typeof buyer | null>(client, { queryKey: USER_KEY, queryFn }).subscribe(() => {})
  return { client, aborted, answerLate: () => answer(null) }
}

const settle = () => new Promise((resolve) => setTimeout(resolve, 20))

test('a late guest answer does not overwrite the user', async () => {
  const { client, answerLate } = waitingPage()
  await setUser(client, buyer)
  answerLate()
  await settle()
  expect(client.getQueryData(USER_KEY)).toEqual(buyer)
})

test('requests with the old session are aborted before signing in, so their cookie never arrives', async () => {
  const { client, aborted } = waitingPage()
  await stopPersonalRequests(client)
  expect(aborted).toHaveBeenCalledOnce()
})

test('the same user again keeps their personal data', async () => {
  const client = new QueryClient()
  clients.push(client)
  await setUser(client, buyer)
  client.setQueryData(['me', 'orders'], ['order'])

  await setUser(client, { ...buyer })
  expect(client.getQueryData(['me', 'orders'])).toEqual(['order'])
})
