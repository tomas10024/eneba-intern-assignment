import { useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import { mainButton, secondButton } from '../../components/buttons'
import { api, ApiError } from '../../lib/api'
import { messageOf } from '../../lib/errors'
import { USER_KEY } from '../auth/authCache'

/**
 * The code lives only in this component: not in the query or mutation cache, not in storage.
 * Leaving the page or signing out removes it.
 */
export function RevealedKey({ orderId, keyId, number }: { orderId: string; keyId: string; number: number }) {
  const [code, setCode] = useState<string>()
  const [problem, setProblem] = useState('')
  const [isLoading, setLoading] = useState(false)
  const [copied, setCopied] = useState(false)
  const client = useQueryClient()

  async function reveal() {
    setLoading(true)
    setProblem('')
    try {
      const answer = await api<{ code: string }>(`/orders/${orderId}/keys/${keyId}/reveal`, { method: 'POST' })
      setCode(answer.code)
    } catch (error) {
      if (error instanceof ApiError && error.status === 401) void client.invalidateQueries({ queryKey: USER_KEY })
      setProblem(messageOf(error as Error))
    } finally {
      setLoading(false)
    }
  }

  async function copy() {
    try {
      await navigator.clipboard.writeText(code!)
      setCopied(true)
    } catch {
      setProblem('Could not copy. Please select the key and copy it.')
    }
  }

  return (
    <li className="flex flex-wrap items-center gap-3">
      <span className="font-semibold">Key {number}</span>
      {code ? (
        <>
          <code className="bg-black/30 px-3 py-2 font-mono break-all select-all">{code}</code>
          <button type="button" onClick={() => void copy()} className={secondButton}>
            {copied ? 'Copied' : 'Copy'}
          </button>
        </>
      ) : (
        <button type="button" disabled={isLoading} onClick={() => void reveal()} className={mainButton}>
          {isLoading ? 'Please wait…' : 'Reveal key'}
        </button>
      )}
      {problem && <span role="alert">{problem}</span>}
    </li>
  )
}
