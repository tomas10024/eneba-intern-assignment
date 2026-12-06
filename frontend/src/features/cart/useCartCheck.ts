import { keepPreviousData, useQuery } from '@tanstack/react-query'
import { api } from '../../lib/api'
import type { Product } from '../catalogue/products'
import type { CartItem } from './cartStorage'

export type CartLine = {
  offer_id: number
  quantity: number
  status: 'ok' | 'not_enough' | 'sold_out'
  available: number
  product: Product | null
  seller: string | null
  price_cents: number | null
  next_offer: { offer_id: number; price_cents: number; seller: string } | null
}

export type PaymentMethod = 'simulated' | 'stripe'

/** payment_methods: what the checkout may offer (decision 148). */
export type CartCheck = { lines: CartLine[]; total_cents: number; can_be_bought: boolean; payment_methods: PaymentMethod[] }

export const CART_CHECK_KEY = ['cart-check'] as const

/** Prices and stock always come from the server. Always asked again, so they are never old. */
export function useCartCheck(items: CartItem[]) {
  return useQuery({
    queryKey: [...CART_CHECK_KEY, items],
    queryFn: ({ signal }) =>
      api<CartCheck>('/cart/validate', { method: 'POST', body: { items: toRequest(items) }, isPublic: true, signal }),
    enabled: items.length > 0,
    placeholderData: keepPreviousData,
    staleTime: 0,
  })
}

export function toRequest(items: CartItem[]) {
  return items.map((item) => ({ offer_id: item.offerId, quantity: item.quantity }))
}
