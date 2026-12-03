import { useSyncExternalStore } from 'react'
import { hasSlowRequests, subscribeToSlowRequests } from '../lib/pendingRequests'

export function WakingUpNotice() {
  const slow = useSyncExternalStore(subscribeToSlowRequests, hasSlowRequests)
  if (!slow) return null

  return (
    <p role="status" className="bg-action px-4 py-2 text-center text-sm font-semibold text-black">
      The server is waking up. The first request can take about a minute.
    </p>
  )
}
