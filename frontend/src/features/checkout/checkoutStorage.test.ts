import { beforeEach, expect, test, vi } from 'vitest'
import { clearCart, getCart, setQuantity } from '../cart/cartStorage'
import { awaitOrder, forgetCheckout, forgetIdempotencyKey, idempotencyKeyFor, isAwaited, settleOrder } from './checkoutStorage'
import type { Order, OrderStatus } from './orders'

beforeEach(() => {
  forgetCheckout()
  clearCart()
})

const order = (status: OrderStatus, id = 'a'): Order => ({
  id,
  status,
  close_reason: null,
  total_cents: 100,
  created_at: '2026-12-03T10:00:00Z',
  seconds_left: 0,
  payment_url: null,
  titles: ['Game'],
  items: [{ offer_id: 1, title: 'Game', product_slug: 'game', seller: 'Anna', quantity: 2, unit_price_cents: 50, key_ids: [] }],
})

test('the same cart keeps its key, in any order', () => {
  const key = idempotencyKeyFor([{ offerId: 1, quantity: 1 }, { offerId: 2, quantity: 1 }])
  expect(idempotencyKeyFor([{ offerId: 2, quantity: 1 }, { offerId: 1, quantity: 1 }])).toBe(key)
})

test('another cart and a finished order get a new key', () => {
  const key = idempotencyKeyFor([{ offerId: 1, quantity: 1 }])
  expect(idempotencyKeyFor([{ offerId: 1, quantity: 2 }])).not.toBe(key)
  // Another payment method is another attempt.
  expect(idempotencyKeyFor([{ offerId: 1, quantity: 2 }], 'stripe')).not.toBe(idempotencyKeyFor([{ offerId: 1, quantity: 2 }]))

  const second = idempotencyKeyFor([{ offerId: 1, quantity: 2 }])
  forgetIdempotencyKey()
  expect(idempotencyKeyFor([{ offerId: 1, quantity: 2 }])).not.toBe(second)
})

test('a paid order leaves the cart once', () => {
  setQuantity(1, 2)
  setQuantity(9, 1)
  awaitOrder('a')
  settleOrder(order('fulfilled'))
  expect(getCart()).toEqual([{ offerId: 9, quantity: 1 }])

  // The buyer wants the same again and opens the old order.
  setQuantity(1, 2)
  settleOrder(order('fulfilled'))
  expect(getCart()).toContainEqual({ offerId: 1, quantity: 2 })
})

test.each(['pending', 'closing', 'paid', 'late_payment', 'refund_pending'] as const)('%s changes nothing yet', (status) => {
  setQuantity(1, 2)
  awaitOrder('a')
  settleOrder(order(status))
  expect(getCart()).toEqual([{ offerId: 1, quantity: 2 }])
  expect(isAwaited('a')).toBe(true)
})

test.each(['expired', 'cancelled', 'refunded'] as const)('%s keeps the cart and ends the attempt', (status) => {
  setQuantity(1, 2)
  const key = idempotencyKeyFor(getCart())
  awaitOrder('a')
  settleOrder(order(status))
  expect(getCart()).toEqual([{ offerId: 1, quantity: 2 }])
  expect(isAwaited('a')).toBe(false)
  expect(idempotencyKeyFor(getCart())).not.toBe(key)
})

test('an order from another device does not touch this cart', () => {
  setQuantity(1, 2)
  settleOrder(order('fulfilled', 'other'))
  expect(getCart()).toEqual([{ offerId: 1, quantity: 2 }])
})

test('broken storage is ignored', () => {
  localStorage.setItem('ameba.awaiting', '{"x":1}')
  sessionStorage.setItem('ameba.checkout', 'null')
  expect(isAwaited('x')).toBe(false)
  expect(idempotencyKeyFor([])).toMatch(/^[0-9a-f-]{36}$/)
})

test('blocked storage keeps everything in memory while the page is open', () => {
  vi.spyOn(window, 'sessionStorage', 'get').mockImplementation(() => {
    throw new DOMException('blocked')
  })
  vi.spyOn(window, 'localStorage', 'get').mockImplementation(() => {
    throw new DOMException('blocked')
  })

  const key = idempotencyKeyFor([{ offerId: 1, quantity: 1 }])
  expect(idempotencyKeyFor([{ offerId: 1, quantity: 1 }])).toBe(key)
  awaitOrder('a')
  expect(isAwaited('a')).toBe(true)
  forgetCheckout()
  expect(isAwaited('a')).toBe(false)
})

test('unreadable storage counts as empty', () => {
  localStorage.setItem('ameba.awaiting', '{broken')
  expect(isAwaited('a')).toBe(false)
})
