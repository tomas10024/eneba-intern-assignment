import { keepPreviousData, useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useEffect } from 'react'
import { api, ApiError } from '../../lib/api'
import { PERSONAL_KEY } from '../auth/authCache'
import { getCart, type CartItem } from '../cart/cartStorage'
import { toRequest, type PaymentMethod } from '../cart/useCartCheck'
import { awaitOrder, forgetIdempotencyKey, idempotencyKeyFor, isAwaited, settleOrder } from './checkoutStorage'
import { hasEnded, type Order, type ShortOrder } from './orders'

const ORDERS_KEY = [...PERSONAL_KEY, 'orders'] as const
const orderKey = (id: string) => [...ORDERS_KEY, id] as const

export function useOrderList(page: number) {
  return useQuery({
    queryKey: [...ORDERS_KEY, { page }],
    queryFn: ({ signal }) => api<{ orders: ShortOrder[]; has_more: boolean }>(`/orders?page=${page}`, { signal }),
    placeholderData: keepPreviousData,
    staleTime: 0,
  })
}

export function useOrder(id: string) {
  const query = useQuery({
    queryKey: orderKey(id),
    queryFn: ({ signal }) => api<Order>(`/orders/${encodeURIComponent(id)}`, { signal }),
    staleTime: 0,
  })
  const order = query.data

  useEffect(() => {
    if (order) settleOrder(order)
  }, [order])

  return query
}

/** Starting, checking and cancelling all answer with the whole order. */
function useOrderAction<Values>(send: (values: Values) => Promise<Order>) {
  const client = useQueryClient()

  return useMutation({
    mutationFn: send,
    onSuccess: async (order) => {
      // An older answer that is still on its way must not replace this one.
      await client.cancelQueries({ queryKey: ORDERS_KEY })
      client.setQueryData(orderKey(order.id), order)
      settleOrder(order)
      void client.invalidateQueries({ queryKey: ORDERS_KEY, refetchType: 'none' })
    },
  })
}

export function useCheckPayment(id: string) {
  return useOrderAction(() => api<Order>(`/orders/${id}/check-payment`, { method: 'POST' }))
}

export function useOpenPayment(id: string) {
  return useOrderAction(() => api<Order>(`/orders/${id}/open-payment`, { method: 'POST' }))
}

export function useCancelOrder(id: string) {
  return useOrderAction(() => api<Order>(`/orders/${id}/cancel`, { method: 'POST' }))
}

export function useStartOrder() {
  return useOrderAction(async ({ shownTotalCents, method }: { shownTotalCents: number; method: PaymentMethod }) => {
    const items = getCart()

    try {
      const order = await start(items, shownTotalCents, method)
      // Another tab finished that attempt and already took it out of the cart.
      if (!hasEnded(order.status) || isAwaited(order.id)) return order
    } catch (error) {
      if (!(error instanceof ApiError) || error.reason !== 'order_ended') throw error
    }

    // The earlier attempt is over, so this click is a new one. Once only.
    forgetIdempotencyKey()
    return start(items, shownTotalCents, method)
  })
}

async function start(items: CartItem[], shownTotalCents: number, method: PaymentMethod): Promise<Order> {
  const order = await api<Order>('/orders', {
    method: 'POST',
    body: {
      items: toRequest(items),
      shown_total_cents: shownTotalCents,
      idempotency_key: idempotencyKeyFor(items, method),
      payment_method: method,
    },
  })
  if (!hasEnded(order.status)) awaitOrder(order.id)
  return order
}
