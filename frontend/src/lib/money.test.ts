import { expect, test } from 'vitest'
import { formatPrice } from './money'

test.each([
  [1, '€0.01'],
  [1999, '€19.99'],
  [100000, '€1,000.00'],
])('%i cents are %s', (cents, text) => {
  expect(formatPrice(cents)).toBe(text)
})
