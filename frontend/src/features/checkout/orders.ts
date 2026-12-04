export type OrderStatus =
  | 'pending'
  | 'closing'
  | 'paid'
  | 'fulfilled'
  | 'expired'
  | 'cancelled'
  | 'late_payment'
  | 'refund_pending'
  | 'refunded'

export type ShortOrder = {
  id: string
  status: OrderStatus
  close_reason: string | null
  total_cents: number
  created_at: string
  seconds_left: number
  payment_session_id: string | null
  titles: string[]
}

export type OrderItem = {
  offer_id: number
  title: string
  product_slug: string
  seller: string
  quantity: number
  unit_price_cents: number
  key_ids: string[]
}

export type Order = ShortOrder & { items: OrderItem[] }

export const statusText: Record<OrderStatus, string> = {
  pending: 'Waiting for payment',
  closing: 'Being closed',
  paid: 'Paid, preparing your keys',
  fulfilled: 'Complete',
  expired: 'Reservation ended',
  cancelled: 'Cancelled',
  late_payment: 'Paid late, looking for keys',
  refund_pending: 'Refund in progress',
  refunded: 'Refunded',
}

/** Nothing happens to it any more. */
export function hasEnded(status: OrderStatus): boolean {
  return status === 'fulfilled' || status === 'expired' || status === 'cancelled' || status === 'refunded'
}
