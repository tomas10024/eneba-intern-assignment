import { expect, test } from 'vitest'
import { nextPath, withNext } from './nextPath'

test('returns to the remembered page', () => {
  expect(nextPath(`?next=${encodeURIComponent('/checkout?step=2#pay')}`)).toBe('/checkout?step=2#pay')
})

test.each(['', '?next=', '?next=//example.com', '?next=/..//example.com', '?next=/login', '?next=/login?next=/orders', '?next=/register/', '?next=/login%23a'])(
  '%s goes home',
  (search) => {
    expect(nextPath(search)).toBe('/')
  },
)

test('the return address moves between the two pages', () => {
  expect(nextPath(new URL(withNext('/register', '/orders?a=1&b=2'), 'http://x').search)).toBe('/orders?a=1&b=2')
  expect(withNext('/login', '/')).toBe('/login')
})
