import type { QueryClient } from '@tanstack/react-query'
import type { User } from './useUser'

/** The signed-in user, or null for a guest. Set only through this file. */
export const USER_KEY = ['user'] as const

/** Everything that belongs to one person (orders, recently viewed) is cached under this key. */
export const PERSONAL_KEY = ['me'] as const

/** Sign in, register and sign out. While one is running, the user is not refetched. */
export const AUTH_MUTATION_KEY = ['auth'] as const

/**
 * Call before signing in or out. An answer to an earlier request carries the old session cookie:
 * if it arrived afterwards, it would sign the visitor out again.
 */
export async function stopPersonalRequests(client: QueryClient) {
  await Promise.all([
    client.cancelQueries({ queryKey: USER_KEY }),
    client.cancelQueries({ queryKey: PERSONAL_KEY }),
  ])
}

export async function setUser(client: QueryClient, user: User | null) {
  await stopPersonalRequests(client)
  const previous = client.getQueryData<User | null>(USER_KEY)
  client.setQueryData(USER_KEY, user)
  if (previous?.email !== user?.email) forgetPersonalData(client)
}

/** Catalogue data stays. What is on screen right now is reset and loaded again for the new visitor. */
export function forgetPersonalData(client: QueryClient) {
  client.removeQueries({ queryKey: PERSONAL_KEY, type: 'inactive' })
  void client.resetQueries({ queryKey: PERSONAL_KEY })
}
