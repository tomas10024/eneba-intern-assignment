import { expect, test, vi } from 'vitest'

test('a browser without BroadcastChannel still signs in and out, only other tabs are not told', async () => {
  vi.resetModules()
  vi.stubGlobal('BroadcastChannel', undefined)
  try {
    const { announceAuthChange, onAuthChangeInOtherTab } = await import('./authChannel')
    const listener = vi.fn()
    const stop = onAuthChangeInOtherTab(listener)
    announceAuthChange()
    stop()
    expect(listener).not.toHaveBeenCalled()
  } finally {
    vi.unstubAllGlobals()
  }
})
