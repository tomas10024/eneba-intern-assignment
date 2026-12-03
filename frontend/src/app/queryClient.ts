import { QueryClient } from '@tanstack/react-query'
import { ApiError } from '../lib/api'

export function createQueryClient() {
  return new QueryClient({
    defaultOptions: {
      queries: {
        staleTime: 30_000,
        // Retry lost connections and server errors, not refusals such as 401, 404 or 429.
        retry: (failures, error) =>
          failures < 2 && !(error instanceof ApiError && error.status < 500),
      },
    },
  })
}
