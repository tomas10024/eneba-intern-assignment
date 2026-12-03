export const CART_STORAGE_KEY = 'ameba.cart'

/** On sign out, so the next person on a shared computer does not see it. */
export function clearCart() {
  try {
    localStorage.removeItem(CART_STORAGE_KEY)
  } catch {
    // Storage can be blocked in private windows. Then there is no cart to clear.
  }
}
