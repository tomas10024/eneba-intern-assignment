import type { ProductOffers } from '../catalogue/products'

/** Eneba's words for a seller rating out of 10. */
export function ratingWord(rating: number): string {
  if (rating >= 9.7) return 'Superb'
  if (rating >= 9) return 'Excellent'
  if (rating >= 8) return 'Very good'
  if (rating >= 7) return 'Good'
  return 'Fair'
}

/** "+17 offers from €23.30": every offer except the featured one, and the cheapest of them. */
export function moreOffers(offers: ProductOffers): { count: number; fromCents: number } | null {
  const rest = [offers.top_rated, ...offers.others].filter((offer) => offer !== null)
  if (rest.length === 0) return null
  return { count: rest.length, fromCents: Math.min(...rest.map((offer) => offer.price_cents)) }
}
