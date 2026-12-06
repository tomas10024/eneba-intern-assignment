import { subtractFromCart, type CartItem } from '../cart/cartStorage'
import { hasEnded, type Order } from './orders'
import type { PaymentMethod } from '../cart/useCartCheck'

// One tab, until the order ends: survives a reload and a lost answer.
const ATTEMPT_KEY = 'ameba.checkout'
// All tabs: orders whose games must leave the cart once they are paid.
export const AWAITING_KEY = 'ameba.awaiting'

const MAX_AWAITING = 10

// Used when storage is blocked.
const memory = new Map<string, string>()

/** The same cart and payment method keep their key, so sending them again never makes a second order. */
export function idempotencyKeyFor(items: CartItem[], method: PaymentMethod = 'simulated'): string {
  // Another method is another attempt: the server replaces the open order (decision 148).
  const cart = JSON.stringify({ items: [...items].sort((a, b) => a.offerId - b.offerId), method })
  const saved = readJson(sessionStorageOrNull, ATTEMPT_KEY) as { key?: unknown; cart?: unknown } | null

  if (saved && saved.cart === cart && typeof saved.key === 'string') return saved.key

  const key = crypto.randomUUID()
  write(sessionStorageOrNull, ATTEMPT_KEY, JSON.stringify({ key, cart }))
  return key
}

export function forgetIdempotencyKey() {
  remove(sessionStorageOrNull, ATTEMPT_KEY)
}

export function awaitOrder(orderId: string) {
  saveAwaiting([...awaiting().filter((id) => id !== orderId), orderId].slice(-MAX_AWAITING))
}

export function isAwaited(orderId: string): boolean {
  return awaiting().includes(orderId)
}

/** Call with every fresh order. Does something only once per order. */
export function settleOrder(order: Order) {
  if (!isAwaited(order.id) || !hasEnded(order.status)) return

  // Forgotten first: if the rest failed, the cart would keep too much, never lose too much.
  saveAwaiting(awaiting().filter((id) => id !== order.id))
  forgetIdempotencyKey()

  if (order.status === 'fulfilled') {
    subtractFromCart(order.items.map((item) => ({ offerId: item.offer_id, quantity: item.quantity })))
  }
}

/** On sign out. */
export function forgetCheckout() {
  forgetIdempotencyKey()
  remove(localStorageOrNull, AWAITING_KEY)
}

function awaiting(): string[] {
  const value = readJson(localStorageOrNull, AWAITING_KEY)
  return Array.isArray(value) ? value.filter((id): id is string => typeof id === 'string') : []
}

function saveAwaiting(ids: string[]) {
  write(localStorageOrNull, AWAITING_KEY, JSON.stringify(ids))
}

type Store = () => Storage | null

function sessionStorageOrNull(): Storage | null {
  try {
    return sessionStorage
  } catch {
    return null
  }
}

function localStorageOrNull(): Storage | null {
  try {
    return localStorage
  } catch {
    return null
  }
}

function readJson(store: Store, key: string): unknown {
  try {
    return JSON.parse(store()?.getItem(key) ?? memory.get(key) ?? 'null')
  } catch {
    return null
  }
}

function write(store: Store, key: string, value: string) {
  try {
    const storage = store()
    if (!storage) throw new Error('blocked')
    storage.setItem(key, value)
    memory.delete(key)
  } catch {
    memory.set(key, value)
  }
}

function remove(store: Store, key: string) {
  memory.delete(key)
  try {
    store()?.removeItem(key)
  } catch {
    // Blocked, nothing was saved there.
  }
}
