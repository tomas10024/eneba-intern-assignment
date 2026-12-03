import { useQuery } from '@tanstack/react-query'
import { api, ApiError } from '../../lib/api'

export type User = { id: number; name: string; email: string }

/** The signed-in user, or null for a guest. */
export function useUser() {
  return useQuery({
    queryKey: ['user'],
    queryFn: async ({ signal }): Promise<User | null> => {
      try {
        return await api<User>('/user', { signal })
      } catch (error) {
        if (error instanceof ApiError && error.status === 401) return null
        throw error
      }
    },
  })
}
