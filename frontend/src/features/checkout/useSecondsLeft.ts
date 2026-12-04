import { useEffect, useState } from 'react'

/**
 * Counts down from what the server said, so a wrong clock on this device does not matter:
 * only the time that passed since the answer is used.
 */
export function useSecondsLeft(secondsLeft: number, receivedAt: number): number {
  const [now, setNow] = useState(() => Date.now())
  const left = Math.max(0, Math.ceil((receivedAt + secondsLeft * 1000 - Math.max(now, receivedAt)) / 1000))
  const isRunning = left > 0

  useEffect(() => {
    if (!isRunning) return
    const timer = setInterval(() => setNow(Date.now()), 1000)
    return () => clearInterval(timer)
  }, [isRunning])

  return left
}

export function formatTime(seconds: number): string {
  return `${Math.floor(seconds / 60)}:${String(seconds % 60).padStart(2, '0')}`
}
