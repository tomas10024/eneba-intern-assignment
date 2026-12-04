import { keepPreviousData, useQuery } from '@tanstack/react-query'
import { useEffect, useState } from 'react'
import { api } from '../../lib/api'
import type { ProductCardData } from '../catalogue/products'

export type Suggestions = { texts: string[]; products: ProductCardData[]; total: number }

/** Suggestions start at 2 letters (decision 131). */
export const MIN_LETTERS = 2

/** Searches are kept in the browser for 5 minutes (decision 132). */
export const SEARCH_STALE_TIME = 5 * 60_000

/** "Elden  Ring " and "elden ring" give the same suggestions, so they share one request and one cache entry. */
export const searchKey = (text: string) => text.trim().replace(/\s+/g, ' ').toLowerCase()

/** Where the results of a text are (decision 125). A new search starts without filters. */
export const resultsLink = (text: string) => (text.trim() ? `/store?${new URLSearchParams({ q: text.trim() })}` : '/store')

export function useSuggestions(key: string) {
  return useQuery({
    queryKey: ['suggestions', key],
    // A newer text leaves this query unused, and TanStack Query then cancels its request through the signal.
    queryFn: ({ signal }) => api<Suggestions>(`/search/suggestions?${new URLSearchParams({ q: key })}`, { signal }),
    enabled: key.length >= MIN_LETTERS,
    staleTime: SEARCH_STALE_TIME,
    placeholderData: keepPreviousData,
  })
}

/** The value after it stopped changing for a while. */
export function useDebouncedValue<T>(value: T, milliseconds: number): T {
  const [settled, setSettled] = useState(value)

  useEffect(() => {
    const timer = setTimeout(() => setSettled(value), milliseconds)
    return () => clearTimeout(timer)
  }, [value, milliseconds])

  return settled
}
