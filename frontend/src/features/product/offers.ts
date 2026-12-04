import type { Offer, ProductOffers } from '../catalogue/products'

/** Eneba's words for a seller rating out of 10. */
export function ratingWord(rating: number): string {
  if (rating >= 9.7) return 'Superb'
  if (rating >= 9) return 'Excellent'
  if (rating >= 8) return 'Very good'
  if (rating >= 7) return 'Good'
  return 'Fair'
}

export function discountOf(offer: Pick<Offer, 'price_cents' | 'old_price_cents'>): number {
  return offer.old_price_cents ? Math.round((1 - offer.price_cents / offer.old_price_cents) * 100) : 0
}

/** "+17 offers from €23.30": every offer except the featured one, and the cheapest of them. */
export function moreOffers(offers: ProductOffers): { count: number; fromCents: number } | null {
  const rest = [offers.top_rated, ...offers.others].filter((offer) => offer !== null)
  if (rest.length === 0) return null
  return { count: rest.length, fromCents: Math.min(...rest.map((offer) => offer.price_cents)) }
}
