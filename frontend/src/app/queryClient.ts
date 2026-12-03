import { MutationCache, QueryCache, QueryClient } from '@tanstack/react-query'
import { setUser, USER_KEY } from '../features/auth/authCache'
import { ApiError } from '../lib/api'

const SIGNED_OUT = 401

export function createQueryClient() {
  // Any "not signed in" answer means the session ended. RequireUser then sends the visitor to sign in.
  const onError = (error: Error) => {
    if (error instanceof ApiError && error.status === SIGNED_OUT && client.getQueryData(USER_KEY)) {
      void setUser(client, null)
    }
  }

  const client: QueryClient = new QueryClient({
    queryCache: new QueryCache({ onError }),
    mutationCache: new MutationCache({ onError }),
    defaultOptions: {
      queries: {
        staleTime: 30_000,
        // Retry lost connections and server errors, not refusals such as 401, 404 or 429.
        retry: (failures, error) =>
          failures < 2 && !(error instanceof ApiError && error.status < 500),
      },
    },
  })

  return client
}
