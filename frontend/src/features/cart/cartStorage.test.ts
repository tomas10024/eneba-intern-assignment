import { beforeEach, expect, test, vi } from 'vitest'
import { addToCart, CART_STORAGE_KEY, clearCart, countOf, getCart, removeFromCart, replaceOffer, setQuantity, subtractFromCart } from './cartStorage'

beforeEach(() => {
  clearCart()
})

const stored = () => JSON.parse(localStorage.getItem(CART_STORAGE_KEY) ?? 'null')

test('adding the same offer raises its quantity up to five', () => {
  for (let i = 0; i < 5; i++) expect(addToCart(7)).toBe('Added to cart.')
  expect(addToCart(7)).toMatch(/At most 5/)
  expect(stored()).toEqual([{ offerId: 7, quantity: 5 }])
})

test('at most ten keys', () => {
  for (let i = 0; i < 10; i++) addToCart(i % 2 ? 1 : 2)
  expect(addToCart(3)).toMatch(/At most 10/)
  expect(countOf(getCart())).toBe(10)
})

test('no price is ever stored', () => {
  addToCart(1)
  expect(Object.keys(stored()[0])).toEqual(['offerId', 'quantity'])
})

test('removing and replacing', () => {
  setQuantity(1, 3)
  setQuantity(2, 4)
  replaceOffer(1, 9)
  expect(getCart()).toEqual([
    { offerId: 9, quantity: 3 },
    { offerId: 2, quantity: 4 },
  ])
  replaceOffer(9, 2)
  expect(getCart()).toEqual([{ offerId: 2, quantity: 5 }])
  removeFromCart(2)
  expect(getCart()).toEqual([])
})

test('only what was bought leaves the cart', () => {
  setQuantity(1, 3)
  setQuantity(2, 1)
  subtractFromCart([
    { offerId: 1, quantity: 2 },
    { offerId: 5, quantity: 1 },
  ])
  expect(getCart()).toEqual([
    { offerId: 1, quantity: 1 },
    { offerId: 2, quantity: 1 },
  ])
  subtractFromCart([{ offerId: 2, quantity: 5 }])
  expect(getCart()).toEqual([{ offerId: 1, quantity: 1 }])
})

test.each(['not json', '{}', '[1, null, "x"]', '[{"offerId":"1","quantity":1}]', '[{"offerId":-1,"quantity":1}]', '[{"offerId":1.5,"quantity":1}]', '[{"offerId":1,"quantity":0}]'])(
  'broken storage is ignored: %s',
  (raw) => {
    localStorage.setItem(CART_STORAGE_KEY, raw)
    expect(getCart()).toEqual([])
  },
)

test('an edited quantity is limited', () => {
  localStorage.setItem(CART_STORAGE_KEY, '[{"offerId":1,"quantity":999}]')
  expect(getCart()).toEqual([{ offerId: 1, quantity: 5 }])
})

test('the cart works while the page is open even if storage is blocked', () => {
  vi.spyOn(Storage.prototype, 'setItem').mockImplementation(() => {
    throw new DOMException('blocked')
  })
  addToCart(1)
  expect(getCart()).toEqual([{ offerId: 1, quantity: 1 }])
  clearCart()
  expect(getCart()).toEqual([])
})

test('a cart that cannot even be read from storage still works while the page is open', () => {
  vi.spyOn(Storage.prototype, 'getItem').mockImplementation(() => {
    throw new DOMException('blocked')
  })
  vi.spyOn(Storage.prototype, 'setItem').mockImplementation(() => {
    throw new DOMException('blocked')
  })
  addToCart(2)
  expect(getCart()).toEqual([{ offerId: 2, quantity: 1 }])
})
