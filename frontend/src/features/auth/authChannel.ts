// Tells other tabs of the same browser that someone signed in or out. Carries no data.
export const AUTH_CHANNEL = 'ameba.auth'

// One shared channel: a channel never receives its own messages, but a second one in the same tab would.
const channel = typeof BroadcastChannel === 'undefined' ? null : new BroadcastChannel(AUTH_CHANNEL)

export function announceAuthChange() {
  channel?.postMessage('changed')
}

export function onAuthChangeInOtherTab(listener: () => void): () => void {
  channel?.addEventListener('message', listener)
  return () => channel?.removeEventListener('message', listener)
}
