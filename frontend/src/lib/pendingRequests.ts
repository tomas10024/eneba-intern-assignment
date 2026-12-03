// Tells the page when a request is slow, so it can show "server is waking up".
const SLOW_AFTER_MS = 4000

let slowRequests = 0
const listeners = new Set<() => void>()

function change(by: number) {
  slowRequests += by
  listeners.forEach((listener) => listener())
}

export function trackRequest(): () => void {
  let slow = false
  const timer = setTimeout(() => {
    slow = true
    change(1)
  }, SLOW_AFTER_MS)

  return () => {
    clearTimeout(timer)
    if (slow) change(-1)
    slow = false
  }
}

export function subscribeToSlowRequests(listener: () => void): () => void {
  listeners.add(listener)
  return () => listeners.delete(listener)
}

export function hasSlowRequests(): boolean {
  return slowRequests > 0
}
