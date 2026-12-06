import { act, screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { beforeEach, expect, test, vi } from 'vitest'
import { fakeServer, openPage, problem } from '../../test/fakeServer'
import { clearCart, getCart, setQuantity } from '../cart/cartStorage'
import { awaitOrder, forgetCheckout } from './checkoutStorage'
import { openProviderPage, type Order } from './orders'

// Leaving for Stripe's page cannot happen in the test browser.
vi.mock('./orders', async (original) => ({ ...(await original<typeof import('./orders')>()), openProviderPage: vi.fn() }))

const product = {
  slug: 'game',
  title: 'Game EUROPE',
  platform: 'Steam',
  region: { name: 'Europe', is_usable: true },
  cover: { title: 'Game', color: '#112233', pattern: 'dots' },
}
const line = { offer_id: 1, quantity: 1, status: 'ok', available: 5, product, seller: 'Anna', price_cents: 1000, next_offer: null }
const cart = (lines: object[] = [line], total = 1000) => ({ lines, total_cents: total, can_be_bought: lines.every((one) => (one as typeof line).status === 'ok'), payment_methods: ['simulated'] })

const order = (changes: Partial<Order> = {}): Order => ({
  id: 'order-1',
  status: 'pending',
  close_reason: null,
  total_cents: 1000,
  created_at: '2026-12-03T10:00:00Z',
  seconds_left: 600,
  payment_url: '/pay/session-1',
  titles: ['Game EUROPE'],
  items: [{ offer_id: 1, title: 'Game EUROPE', product_slug: 'game', seller: 'Anna', quantity: 1, unit_price_cents: 1000, key_ids: [] }],
  ...changes,
})
const fulfilled = () => order({ status: 'fulfilled', seconds_left: 0, payment_url: null, items: [{ ...order().items[0], key_ids: ['key-1'] }] })
const payment = (changes: object = {}) => ({ status: 'open', amount_cents: 1000, is_answering: true, order: order(), ...changes })

let server: ReturnType<typeof fakeServer>

beforeEach(() => {
  clearCart()
  forgetCheckout()
  server = fakeServer({
    'GET /user': () => Response.json({ email: 'buyer@example.com' }),
    'POST /cart/validate': () => Response.json(cart()),
    'POST /orders': () => Response.json(order(), { status: 201 }),
    'GET /orders/order-1': () => Response.json(order()),
    'POST /orders/order-1/check-payment': () => Response.json(order()),
    'GET /simulated-payments/session-1': () => Response.json(payment()),
  })
})

const heading = (name: string) => screen.findByRole('heading', { name })
const button = (name: string | RegExp) => screen.findByRole('button', { name })

async function pressContinue() {
  expect(await screen.findByRole('radio', { name: /Simulated payment/ })).toBeChecked()
  const next = await button('Continue')
  await waitFor(() => expect(next).toBeEnabled())
  await userEvent.click(next)
}

const stripePage = 'https://checkout.stripe.com/c/pay/cs_test_1'

test('with Stripe, the checkout names it and sends the buyer to its page', async () => {
  server.answers['POST /cart/validate'] = () => Response.json({ ...cart(), payment_methods: ['simulated', 'stripe'] })
  server.answers['POST /orders'] = () => Response.json(order({ payment_url: stripePage }), { status: 201 })
  setQuantity(1, 1)
  openPage('/checkout')

  // The simulated page stays the first choice.
  expect(await screen.findByRole('radio', { name: /Simulated payment/ })).toBeChecked()
  await userEvent.click(await screen.findByRole('radio', { name: /Card, Stripe test mode/ }))
  const next = await button('Continue')
  await waitFor(() => expect(next).toBeEnabled())
  await userEvent.click(next)

  await waitFor(() => expect(openProviderPage).toHaveBeenCalledWith(stripePage))
  expect(server.to('POST', '/orders')[0].body!.payment_method).toBe('stripe')
})

test('a picked method that is no longer offered falls back to the simulated page', async () => {
  let methods = ['simulated', 'stripe']
  server.answers['POST /cart/validate'] = () => Response.json({ ...cart(), payment_methods: methods })
  setQuantity(1, 1)
  const { client } = openPage('/checkout')
  await userEvent.click(await screen.findByRole('radio', { name: /Card, Stripe test mode/ }))

  methods = ['simulated']
  await act(() => client.invalidateQueries())
  await waitFor(() => expect(screen.queryByRole('radio', { name: /Stripe/ })).toBeNull())
  await pressContinue()

  await heading('Simulated payment')
  expect(server.to('POST', '/orders')[0].body!.payment_method).toBe('simulated')
})

test('a Stripe order links back to Stripe, and coming back from it checks the payment a few times', async () => {
  vi.useFakeTimers({ shouldAdvanceTime: true })
  try {
    server.answers['GET /orders/order-1'] = () => Response.json(order({ payment_url: stripePage }))
    server.answers['POST /orders/order-1/check-payment'] = () => Response.json(order({ payment_url: stripePage }))
    // Stripe can only add "?returned=1" to the address.
    openPage('/orders/order-1?returned=1')

    expect(await screen.findByRole('link', { name: 'Continue payment' })).toHaveAttribute('href', stripePage)
    await act(() => vi.advanceTimersByTimeAsync(20_000))
    expect(server.to('POST', '/orders/order-1/check-payment')).toHaveLength(4)
  } finally {
    vi.useRealTimers()
  }
})

test('the whole way: cart, payment, key', async () => {
  server.answers['POST /simulated-payments/session-1/complete'] = () => Response.json(payment({ status: 'complete', order: fulfilled() }))
  server.answers['POST /orders/order-1/keys/key-1/reveal'] = () => Response.json({ code: 'FAKE-1234' })
  setQuantity(1, 1)
  setQuantity(2, 1)
  const { client, router } = openPage('/cart')

  await userEvent.click(await screen.findByRole('link', { name: 'Proceed to checkout' }))
  await pressContinue()

  await heading('Simulated payment')
  const sent = server.to('POST', '/orders')[0].body!
  expect(sent.items).toEqual([{ offer_id: 1, quantity: 1 }, { offer_id: 2, quantity: 1 }])
  expect(sent.shown_total_cents).toBe(1000)
  expect(sent.idempotency_key).toMatch(/^[0-9a-f-]{36}$/)

  // A game added meanwhile must stay in the cart.
  act(() => setQuantity(3, 1))
  server.answers['POST /orders/order-1/check-payment'] = () => Response.json(fulfilled())
  server.answers['GET /orders/order-1'] = () => Response.json(fulfilled())
  await userEvent.click(await button('Pay €10.00'))

  await heading('Get your product')
  expect(router.state.location.pathname).toBe('/orders/order-1')
  expect(getCart()).toEqual([{ offerId: 2, quantity: 1 }, { offerId: 3, quantity: 1 }])

  expect(screen.queryByText('FAKE-1234')).not.toBeInTheDocument()
  await userEvent.click(await button('Reveal key'))
  await screen.findByText('FAKE-1234')

  // The code is nowhere else.
  const caches = JSON.stringify([client.getQueryCache().getAll().map((query) => query.state), client.getMutationCache().getAll().map((mutation) => mutation.state)])
  expect(caches).not.toContain('FAKE-1234')
  expect(JSON.stringify({ ...localStorage, ...sessionStorage })).not.toContain('FAKE-1234')

  await act(() => router.navigate('/orders/order-1?again'))
  await act(() => router.navigate('/store').catch(() => {}))
  expect(screen.queryByText('FAKE-1234')).not.toBeInTheDocument()
})

test('the cart check asks for no token, so a guest gets no session', async () => {
  document.cookie = 'XSRF-TOKEN=; expires=Thu, 01 Jan 1970 00:00:00 GMT'
  setQuantity(1, 1)
  openPage('/cart')
  await screen.findByText('Game EUROPE')
  expect(server.calls.map((call) => call.path)).not.toContain('/sanctum/csrf-cookie')
})

test('a double click sends one order', async () => {
  let answer!: (response: Response) => void
  server.answers['POST /orders'] = () => new Promise((resolve) => (answer = resolve))
  setQuantity(1, 1)
  openPage('/checkout')
  await pressContinue()
  expect(await button('Reserving your keys…')).toBeDisabled()
  await userEvent.click(screen.getByRole('button', { name: 'Reserving your keys…' }))
  await act(async () => answer(Response.json(order())))

  await heading('Simulated payment')
  expect(server.to('POST', '/orders')).toHaveLength(1)
})

test('after a lost answer the same key is sent again', async () => {
  server.answers['POST /orders'] = () => Promise.reject(new TypeError('Failed to fetch'))
  setQuantity(1, 1)
  openPage('/checkout')
  await pressContinue()
  expect(await screen.findByRole('alert')).toHaveTextContent('cannot be reached')

  server.answers['POST /orders'] = () => Response.json(order())
  await userEvent.click(await button('Continue'))
  await heading('Simulated payment')
  const [first, second] = server.to('POST', '/orders')
  expect(second.body!.idempotency_key).toBe(first.body!.idempotency_key)
})

test('a changed price is shown and must be confirmed', async () => {
  server.answers['POST /orders'] = () => problem(409, { reason: 'cart_changed', message: 'A price has changed. Please check the new total.' })
  setQuantity(1, 1)
  openPage('/checkout')
  await screen.findByText('€10.00', { selector: '.text-offer-price' })
  server.answers['POST /cart/validate'] = () => Response.json(cart([{ ...line, price_cents: 1200 }], 1200))
  await pressContinue()

  expect(await screen.findByRole('alert')).toHaveTextContent('A price has changed')
  await screen.findByText('€12.00', { selector: '.text-offer-price' })
  expect(server.to('POST', '/orders')).toHaveLength(1)

  server.answers['POST /orders'] = () => Response.json(order({ total_cents: 1200 }))
  await userEvent.click(await button('Continue'))
  await heading('Simulated payment')
  expect(server.to('POST', '/orders')[1].body!.shown_total_cents).toBe(1200)
})

test('an ended attempt is started again with a new key, once', async () => {
  server.answers['POST /orders'] = () => problem(409, { reason: 'order_ended', message: 'The reservation has ended.' })
  setQuantity(1, 1)
  openPage('/checkout')
  await pressContinue()

  await screen.findByRole('alert')
  const keys = server.to('POST', '/orders').map((call) => call.body!.idempotency_key)
  expect(keys).toHaveLength(2)
  expect(keys[0]).not.toBe(keys[1])
})

test('an attempt that another tab already finished does not swallow a new purchase', async () => {
  // The old order was settled in another tab, so it is not awaited any more.
  let first = true
  server.answers['POST /orders'] = () => {
    const answer = first ? fulfilled() : order({ id: 'order-2', payment_url: '/pay/session-1' })
    first = false
    return Response.json(answer)
  }
  setQuantity(1, 1)
  openPage('/checkout')
  await pressContinue()

  await heading('Simulated payment')
  expect(server.to('POST', '/orders')).toHaveLength(2)
  expect(getCart()).toEqual([{ offerId: 1, quantity: 1 }])
})

test('a paid old order stops the checkout and is linked', async () => {
  server.answers['POST /orders'] = () => problem(409, { reason: 'old_order_paid', message: 'Your previous order was already paid.', order_id: 'order-0' })
  setQuantity(1, 1)
  openPage('/checkout')
  await pressContinue()

  expect(await screen.findByRole('link', { name: 'Open that order' })).toHaveAttribute('href', '/orders/order-0')
  expect(getCart()).toHaveLength(1)
})

test('sold out offers block the checkout and another seller can be taken', async () => {
  server.answers['POST /cart/validate'] = (call) =>
    Response.json(
      (call.body!.items as { offer_id: number }[])[0].offer_id === 1
        ? cart([{ ...line, status: 'sold_out', available: 0, next_offer: { offer_id: 2, price_cents: 1200, seller: 'Bob' } }], 0)
        : cart([{ ...line, offer_id: 2, seller: 'Bob', price_cents: 1200 }], 1200),
    )
  setQuantity(1, 1)
  openPage('/cart')
  await screen.findByText(/Sold out/)
  expect(screen.getByRole('button', { name: 'Proceed to checkout' })).toBeDisabled()

  await userEvent.click(await button('Buy from Bob for €12.00'))
  expect(getCart()).toEqual([{ offerId: 2, quantity: 1 }])
  await screen.findByRole('link', { name: 'Proceed to checkout' })
})

test('a region the buyer cannot use is said in words', async () => {
  server.answers['POST /cart/validate'] = () => Response.json(cart([{ ...line, product: { ...product, region: { name: 'United States', is_usable: false } } }]))
  setQuantity(1, 1)
  openPage('/checkout')
  const summary = await screen.findByRole('region', { name: 'Order summary' })
  expect(await within(summary).findByText(/not for Lithuania/)).toBeInTheDocument()
})

test('a declined card keeps the payment open', async () => {
  server.answers['POST /simulated-payments/session-1/complete'] = () => problem(402, { reason: 'declined', message: 'The card was declined.' })
  openPage('/pay/session-1')
  await userEvent.click(await button('Card declined'))

  expect(await screen.findByRole('alert')).toHaveTextContent('declined')
  expect(await button('Pay €10.00')).toBeEnabled()
})

test('a later webhook keeps the page open with two ways to finish', async () => {
  server.answers['POST /simulated-payments/session-1/complete'] = () => Response.json(payment({ status: 'complete' }))
  server.answers['POST /simulated-payments/session-1/webhook'] = () => Response.json(payment({ status: 'complete', order: fulfilled() }))
  openPage('/pay/session-1')
  await userEvent.click(await button('Pay, webhook later'))

  await button('Return to order')
  expect(server.to('POST', '/simulated-payments/session-1/complete')[0].body).toEqual({ outcome: 'webhook_later' })
  server.answers['GET /orders/order-1'] = () => Response.json(fulfilled())
  await userEvent.click(await button('Send webhook'))
  await heading('Get your product')
})

test('returning checks a few times with growing pauses, then stops', async () => {
  vi.useFakeTimers({ shouldAdvanceTime: true })
  try {
    openPage({ pathname: '/orders/order-1', state: { returned: true } })
    await screen.findByText(/Waiting for payment/)
    const checks = () => server.to('POST', '/orders/order-1/check-payment').length

    await waitFor(() => expect(checks()).toBe(1))
    await act(() => vi.advanceTimersByTimeAsync(20_000))
    expect(checks()).toBe(4)
    await act(() => vi.advanceTimersByTimeAsync(60_000))
    expect(checks()).toBe(4)
    expect(screen.getByRole('button', { name: 'Check again' })).toBeEnabled()
  } finally {
    vi.useRealTimers()
  }
})

test('the end of the countdown asks the server', async () => {
  vi.useFakeTimers({ shouldAdvanceTime: true })
  try {
    server.answers['GET /orders/order-1'] = () => Response.json(order({ seconds_left: 5 }))
    server.answers['POST /orders/order-1/check-payment'] = () => Response.json(order({ seconds_left: 5 }))
    openPage('/orders/order-1')
    await screen.findByText(/reserved for 0:0/)
    server.answers['POST /orders/order-1/check-payment'] = () => Response.json(order({ status: 'expired', seconds_left: 0 }))
    await act(() => vi.advanceTimersByTimeAsync(7000))

    await screen.findByText(/reservation ended before payment/)
    expect(screen.getByRole('link', { name: 'Go to cart' })).toBeInTheDocument()
  } finally {
    vi.useRealTimers()
  }
})

test('cancelling keeps the cart', async () => {
  server.answers['POST /orders/order-1/cancel'] = () => Response.json(order({ status: 'cancelled', close_reason: 'buyer_cancelled', seconds_left: 0 }))
  setQuantity(1, 1)
  awaitOrder('order-1')
  openPage('/orders/order-1')
  await userEvent.click(await button('Cancel order'))

  await screen.findByText(/You cancelled this order/)
  expect(getCart()).toEqual([{ offerId: 1, quantity: 1 }])
})

test('signing out on another account in another tab hides a revealed key', async () => {
  server.answers['GET /orders/order-1'] = () => Response.json(fulfilled())
  server.answers['POST /orders/order-1/keys/key-1/reveal'] = () => Response.json({ code: 'FAKE-1234' })
  const { client } = openPage('/orders/order-1')
  await userEvent.click(await button('Reveal key'))
  await screen.findByText('FAKE-1234')

  server.answers['GET /user'] = () => Response.json({ email: 'other@example.com' })
  server.answers['GET /orders/order-1'] = () => problem(404, { message: 'This was not found.' })
  await act(() => client.refetchQueries({ queryKey: ['user'] }))

  expect(await screen.findByRole('alert')).toHaveTextContent('not found')
  expect(screen.queryByText('FAKE-1234')).not.toBeInTheDocument()
})

test('a failed reveal can be tried again', async () => {
  server.answers['GET /orders/order-1'] = () => Response.json(fulfilled())
  server.answers['POST /orders/order-1/keys/key-1/reveal'] = () => problem(429, { message: 'Too Many Attempts.' })
  openPage('/orders/order-1')
  await userEvent.click(await button('Reveal key'))
  expect(await screen.findByRole('alert')).toHaveTextContent('Too Many')
  expect(await button('Reveal key')).toBeEnabled()
})

test('the order list shows every order and its status', async () => {
  server.answers['GET /orders?page=1'] = () => Response.json({ orders: [order(), { ...order(), id: 'order-2', status: 'refunded' }], has_more: false })
  openPage('/orders')
  expect(await screen.findByText('Waiting for payment')).toBeInTheDocument()
  expect(screen.getByText('Refunded')).toBeInTheDocument()
})

test('an empty cart and an empty checkout both point to the store', async () => {
  const { router } = openPage('/cart')
  expect(await heading('Your cart is empty')).toBeInTheDocument()
  await act(() => router.navigate('/checkout'))
  expect(await heading('Your cart is empty')).toBeInTheDocument()
  expect(screen.getByRole('link', { name: 'Go to the store' })).toHaveAttribute('href', '/store')
})

test('the cart changes quantities and removes a game', async () => {
  setQuantity(1, 2)
  openPage('/cart')
  await screen.findByText('Game EUROPE')

  await userEvent.click(await button('More: Game EUROPE'))
  expect(getCart()).toEqual([{ offerId: 1, quantity: 3 }])
  await userEvent.click(screen.getByRole('button', { name: 'Less: Game EUROPE' }))
  expect(getCart()).toEqual([{ offerId: 1, quantity: 2 }])

  await userEvent.click(screen.getByRole('button', { name: 'Remove: Game EUROPE' }))
  expect(getCart()).toEqual([])
  expect(await heading('Your cart is empty')).toBeInTheDocument()
})

test('when fewer keys are left, the buyer can take what is left', async () => {
  server.answers['POST /cart/validate'] = (call) => {
    const quantity = (call.body!.items as { quantity: number }[])[0].quantity
    return Response.json(cart([{ ...line, quantity, available: 2, status: quantity > 2 ? 'not_enough' : 'ok' }]))
  }
  setQuantity(1, 3)
  openPage('/cart')
  await screen.findByText(/Only 2 left/)

  await userEvent.click(await button('Take 2'))
  expect(getCart()).toEqual([{ offerId: 1, quantity: 2 }])
  await screen.findByRole('link', { name: 'Proceed to checkout' })
})

test('a failed cart check can be tried again, in the cart and at checkout', async () => {
  // A refusal is not retried on its own, so the button is the only way.
  const refused = () => problem(429, { message: 'Too Many Attempts.' })
  server.answers['POST /cart/validate'] = refused
  setQuantity(1, 1)
  const { router } = openPage('/cart')
  expect(await screen.findByRole('alert')).toHaveTextContent('Too Many Attempts')

  server.answers['POST /cart/validate'] = () => Response.json(cart())
  await userEvent.click(await button('Try again'))
  await screen.findByRole('link', { name: 'Proceed to checkout' })

  server.answers['POST /cart/validate'] = refused
  await act(() => router.navigate('/checkout?again'))
  await userEvent.click(await button('Try again'))
  server.answers['POST /cart/validate'] = () => Response.json(cart())
  await userEvent.click(await button('Try again'))
  expect(await button('Continue')).toBeEnabled()
})

test('an order whose payment could not be opened can try again', async () => {
  const withoutPayment = () => Response.json(order({ payment_url: null }))
  server.answers['GET /orders/order-1'] = withoutPayment
  server.answers['POST /orders/order-1/check-payment'] = withoutPayment
  server.answers['POST /orders/order-1/open-payment'] = () => Response.json(order())
  openPage('/orders/order-1')
  // The check on opening the page must be done first, or its answer would hide the button mid-click.
  await waitFor(() => expect(server.to('POST', '/orders/order-1/check-payment')).toHaveLength(1))

  await userEvent.click(await button('Try payment again'))
  expect(await screen.findByRole('link', { name: 'Continue payment' })).toHaveAttribute('href', '/pay/session-1')
  expect(server.to('POST', '/orders/order-1/open-payment')).toHaveLength(1)
})

test('an order waiting for the provider can be checked again by hand after the automatic checks', async () => {
  vi.useFakeTimers({ shouldAdvanceTime: true })
  try {
    const closing = () => Response.json(order({ status: 'closing', seconds_left: 0 }))
    server.answers['GET /orders/order-1'] = closing
    server.answers['POST /orders/order-1/check-payment'] = closing
    openPage('/orders/order-1')
    await screen.findByText(/has not confirmed yet/)
    await act(() => vi.advanceTimersByTimeAsync(80_000))
    const checks = server.to('POST', '/orders/order-1/check-payment').length

    await userEvent.click(screen.getByRole('button', { name: 'Check again' }))
    await waitFor(() => expect(server.to('POST', '/orders/order-1/check-payment')).toHaveLength(checks + 1))
  } finally {
    vi.useRealTimers()
  }
})

test('"Return to order" after paying opens the order', async () => {
  server.answers['POST /simulated-payments/session-1/complete'] = () => Response.json(payment({ status: 'complete' }))
  const { router } = openPage('/pay/session-1')
  await userEvent.click(await button('Pay, webhook later'))

  await userEvent.click(await button('Return to order'))
  await screen.findByText(/Waiting for payment/)
  expect(router.state.location.pathname).toBe('/orders/order-1')
  expect(router.state.location.state).toEqual({ returned: true })
})

test('a revealed key can be copied, and a refused copy says what to do', async () => {
  server.answers['GET /orders/order-1'] = () => Response.json(fulfilled())
  server.answers['POST /orders/order-1/keys/key-1/reveal'] = () => Response.json({ code: 'FAKE-1234' })
  const writeText = vi.fn().mockResolvedValue(undefined)
  Object.defineProperty(navigator, 'clipboard', { value: { writeText }, configurable: true })
  openPage('/orders/order-1')
  await userEvent.click(await button('Reveal key'))
  await screen.findByText('FAKE-1234')

  await userEvent.click(screen.getByRole('button', { name: 'Copy' }))
  expect(writeText).toHaveBeenCalledWith('FAKE-1234')
  expect(await button('Copied')).toBeInTheDocument()

  writeText.mockRejectedValue(new Error('Not allowed'))
  await userEvent.click(screen.getByRole('button', { name: 'Copied' }))
  expect(await screen.findByRole('alert')).toHaveTextContent('Could not copy')
})

test('a failed order list can be tried again', async () => {
  server.answers['GET /orders?page=1'] = () => problem(429, { message: 'Too Many Attempts.' })
  openPage('/orders')
  await userEvent.click(await button('Try again'))
  server.answers['GET /orders?page=1'] = () => Response.json({ orders: [order()], has_more: false })
  await userEvent.click(await button('Try again'))
  expect(await screen.findByText('Waiting for payment')).toBeInTheDocument()
})

test('the order list has pages, and a nonsense page number opens the first', async () => {
  server.answers['GET /orders?page=1'] = () => Response.json({ orders: [order()], has_more: true })
  server.answers['GET /orders?page=2'] = () => Response.json({ orders: [{ ...order(), id: 'order-2', status: 'refunded' }], has_more: false })
  const { router } = openPage('/orders?page=nonsense')

  await userEvent.click(await screen.findByRole('link', { name: 'Next' }))
  expect(await screen.findByText('Refunded')).toBeInTheDocument()
  expect(router.state.location.search).toBe('?page=2')
  expect(screen.getByRole('link', { name: 'Previous' })).toHaveAttribute('href', '/orders?page=1')
  expect(screen.queryByRole('link', { name: 'Next' })).not.toBeInTheDocument()
})

test('one page of orders shows no pager', async () => {
  server.answers['GET /orders?page=1'] = () => Response.json({ orders: [order()], has_more: false })
  openPage('/orders')
  await screen.findByText('Waiting for payment')
  expect(screen.queryByRole('navigation', { name: 'Pages' })).not.toBeInTheDocument()
})
