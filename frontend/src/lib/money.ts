const euros = new Intl.NumberFormat('en-IE', { style: 'currency', currency: 'EUR' })

/** Money is whole cents everywhere. It becomes a decimal only here, as text. */
export function formatPrice(cents: number): string {
  return euros.format(cents / 100)
}
