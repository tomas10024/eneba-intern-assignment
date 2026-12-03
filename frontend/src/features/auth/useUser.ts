import { useIsMutating, useQuery } from '@tanstack/react-query'
import { api, ApiError } from '../../lib/api'
import { AUTH_MUTATION_KEY, forgetPersonalData, USER_KEY } from './authCache'

export type User = { email: string }

/** The signed-in user, or null for a guest. Laravel checks every request anyway. */
export function useUser() {
  const isSigningInOrOut = useIsMutating({ mutationKey: AUTH_MUTATION_KEY }) > 0

  return useQuery({
    queryKey: USER_KEY,
    queryFn: async ({ client, signal }): Promise<User | null> => {
      const previous = client.getQueryData<User | null>(USER_KEY)
      const user = await fetchUser(signal)
      // The session ended, or someone else signed in from another tab.
      if (previous && previous.email !== user?.email) forgetPersonalData(client)
      return user
    },
    staleTime: 5 * 60_000,
    refetchOnWindowFocus: 'always',
    enabled: !isSigningInOrOut,
  })
}

async function fetchUser(signal: AbortSignal): Promise<User | null> {
  try {
    return await api<User>('/user', { signal })
  } catch (error) {
    if (error instanceof ApiError && error.status === 401) return null
    throw error
  }
}
