import { expect, test } from 'vitest'
import { internalPath } from './internalPath'

test('keeps paths inside the site', () => {
  expect(internalPath('/checkout?step=2#pay')).toBe('/checkout?step=2#pay')
})

test.each([null, '', 'https://example.com', '//example.com', '/\\example.com', 'javascript:alert(1)', '/..//example.com', '/./\\example.com', '/\t/example.com'])(
  'refuses %s',
  (path) => {
    expect(internalPath(path)).toBe('/')
  },
)

test('an address the browser cannot read goes to the fallback', () => {
  expect(internalPath('//[', '/orders')).toBe('/orders')
})
