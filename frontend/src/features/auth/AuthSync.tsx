import { useQueryClient } from '@tanstack/react-query'
import { useEffect } from 'react'
import { USER_KEY } from './authCache'
import { onAuthChangeInOtherTab } from './authChannel'

/** Follows sign in and sign out in other tabs. */
export function AuthSync() {
  const client = useQueryClient()

  useEffect(() => onAuthChangeInOtherTab(() => void client.invalidateQueries({ queryKey: USER_KEY })), [client])

  return null
}
