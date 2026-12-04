const euros = new Intl.NumberFormat('en-IE', { style: 'currency', currency: 'EUR' })

/** Money is whole cents everywhere. It becomes a decimal only here, as text. */
export function formatPrice(cents: number): string {
  return euros.format(cents / 100)
}

type Prices = { price_cents: number; old_price_cents: number | null }

/** Whole percent off the old price. */
export function discountOf(offer: Prices): number {
  return offer.old_price_cents ? Math.round((1 - offer.price_cents / offer.old_price_cents) * 100) : 0
}

/** The old price is shown only with a real discount, never as "-0%". */
export function hasDiscount(offer: Prices): boolean {
  return discountOf(offer) >= 1
}
