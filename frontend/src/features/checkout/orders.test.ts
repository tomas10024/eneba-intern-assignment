import { afterEach, expect, test, vi } from 'vitest'
import { isOwnPage, openProviderPage } from './orders'

afterEach(() => vi.unstubAllGlobals())

test('the simulated page is part of Ameba, Stripe is not', () => {
  expect(isOwnPage('/pay/session-1')).toBe(true)
  expect(isOwnPage('https://checkout.stripe.com/c/pay/cs_test_1')).toBe(false)
})

test("Stripe's page replaces the checkout, so Back does not start it again", () => {
  const replace = vi.fn()
  vi.stubGlobal('location', { replace })

  openProviderPage('https://checkout.stripe.com/c/pay/cs_test_1')

  expect(replace).toHaveBeenCalledWith('https://checkout.stripe.com/c/pay/cs_test_1')
})
