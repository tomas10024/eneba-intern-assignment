/**
 * A random ID for this browser, so a guest's recently viewed products can be kept on the server
 * without a session or cookie (decision 134). Signing in moves them to the account.
 */
const GUEST_STORAGE_KEY = 'ameba.guest'
const UUID = /^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i

/** Used when the browser refuses storage, for example in some private windows. */
let memory: string | undefined

export function guestId(): string {
  try {
    const stored = localStorage.getItem(GUEST_STORAGE_KEY)
    if (stored && UUID.test(stored)) return stored
    const id = crypto.randomUUID()
    localStorage.setItem(GUEST_STORAGE_KEY, id)
    return id
  } catch {
    memory ??= crypto.randomUUID()
    return memory
  }
}
