import { expect, test } from 'vitest'
import { discountOf, formatPrice, hasDiscount } from './money'

test.each([
  [1, '€0.01'],
  [1999, '€19.99'],
  [100000, '€1,000.00'],
])('%i cents are %s', (cents, text) => {
  expect(formatPrice(cents)).toBe(text)
})

test.each([
  [1997, 2000, 0, false],
  [1980, 2000, 1, true],
  [1000, 2000, 50, true],
  [1000, null, 0, false],
])('%i cents instead of %s: %i%% off, shown: %s', (price, old, percent, shown) => {
  const offer = { price_cents: price, old_price_cents: old }
  expect(discountOf(offer)).toBe(percent)
  expect(hasDiscount(offer)).toBe(shown)
})
