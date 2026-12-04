import { useSyncExternalStore } from 'react'

export type CartItem = { offerId: number; quantity: number }

export const CART_STORAGE_KEY = 'ameba.cart'

/** The same limits as on the server, which decides. Here they only avoid a useless click. */
export const MAX_PER_OFFER = 5
export const MAX_PER_ORDER = 10

const EMPTY: CartItem[] = []

// Used when storage is blocked, for example in a private window.
let memory: string | null = null
let last: { raw: string | null; items: CartItem[] } = { raw: null, items: EMPTY }
const listeners = new Set<() => void>()

export function getCart(): CartItem[] {
  const raw = read()
  // The same list until something changes, as useSyncExternalStore needs.
  if (raw !== last.raw) last = { raw, items: parse(raw) }
  return last.items
}

export function useCart(): CartItem[] {
  return useSyncExternalStore(subscribe, getCart)
}

export function countOf(items: CartItem[]): number {
  return items.reduce((sum, item) => sum + item.quantity, 0)
}

/** @returns what to tell the visitor */
export function addToCart(offerId: number): string {
  const items = getCart()
  const quantity = items.find((item) => item.offerId === offerId)?.quantity ?? 0

  if (quantity >= MAX_PER_OFFER) return `At most ${MAX_PER_OFFER} of one offer.`
  if (countOf(items) >= MAX_PER_ORDER) return `At most ${MAX_PER_ORDER} keys in one order.`

  setQuantity(offerId, quantity + 1)
  return 'Added to cart.'
}

export function setQuantity(offerId: number, quantity: number) {
  const items = getCart()
  const isNew = !items.some((item) => item.offerId === offerId)

  save(isNew ? [...items, { offerId, quantity }] : items.map((item) => (item.offerId === offerId ? { offerId, quantity } : item)))
}

export function removeFromCart(offerId: number) {
  save(getCart().filter((item) => item.offerId !== offerId))
}

/** Takes the suggested offer instead. If it is in the cart already, the quantities are added up. */
export function replaceOffer(offerId: number, nextOfferId: number) {
  const items = getCart()
  const old = items.find((item) => item.offerId === offerId)
  if (!old) return

  const there = items.find((item) => item.offerId === nextOfferId)?.quantity ?? 0
  const quantity = Math.min(there + old.quantity, MAX_PER_OFFER)
  const rest = items.filter((item) => item.offerId !== nextOfferId)

  save(rest.map((item) => (item.offerId === offerId ? { offerId: nextOfferId, quantity } : item)))
}

/** After payment: only what was bought, so games added meanwhile stay. */
export function subtractFromCart(bought: CartItem[]) {
  const left = getCart().map((item) => ({
    ...item,
    quantity: item.quantity - (bought.find((other) => other.offerId === item.offerId)?.quantity ?? 0),
  }))

  save(left.filter((item) => item.quantity > 0))
}

/** On sign out, so the next person on a shared computer does not see it. */
export function clearCart() {
  memory = null
  try {
    localStorage.removeItem(CART_STORAGE_KEY)
  } catch {
    // Storage is blocked, the copy in memory is already gone.
  }
  tellListeners()
}

function read(): string | null {
  try {
    return localStorage.getItem(CART_STORAGE_KEY) ?? memory
  } catch {
    return memory
  }
}

function save(items: CartItem[]) {
  const raw = JSON.stringify(items)
  try {
    localStorage.setItem(CART_STORAGE_KEY, raw)
    memory = null
  } catch {
    memory = raw
  }
  tellListeners()
}

/** Anyone can edit their browser storage, so broken entries are left out. */
function parse(raw: string | null): CartItem[] {
  try {
    const value: unknown = JSON.parse(raw ?? '[]')
    if (!Array.isArray(value)) return EMPTY

    const items = new Map<number, CartItem>()
    for (const { offerId, quantity } of value.filter((item) => typeof item === 'object' && item !== null)) {
      if (!Number.isSafeInteger(offerId) || offerId < 1 || !Number.isSafeInteger(quantity) || quantity < 1) continue
      if (items.size < MAX_PER_ORDER) items.set(offerId, { offerId, quantity: Math.min(quantity, MAX_PER_OFFER) })
    }
    return [...items.values()]
  } catch {
    return EMPTY
  }
}

function subscribe(listener: () => void) {
  listeners.add(listener)
  // Fired by changes in other tabs.
  window.addEventListener('storage', listener)

  return () => {
    listeners.delete(listener)
    window.removeEventListener('storage', listener)
  }
}

function tellListeners() {
  listeners.forEach((listener) => listener())
}
