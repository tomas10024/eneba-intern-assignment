import { keepPreviousData, useQuery } from '@tanstack/react-query'
import { api } from '../../lib/api'
import { SEARCH_STALE_TIME } from '../search/useSuggestions'
import type { FilterGroup, ProductDetails, ProductOffers, StoreResult } from './products'

/** @param query the store address without "?", for example "platform=steam&sort=price_asc" */
export function useStoreProducts(query: string, { enabled = true } = {}) {
  return useQuery({
    queryKey: ['products', query],
    queryFn: ({ signal }) => api<StoreResult>(withQuery('/products', query), { signal }),
    placeholderData: keepPreviousData,
    ...keptLonger(query),
    enabled,
  })
}

/** Counts do not depend on sorting or the page, so those are left out of the address. */
export function useFilters(query: string) {
  return useQuery({
    queryKey: ['filters', query],
    queryFn: ({ signal }) => api<{ groups: FilterGroup[] }>(withQuery('/filters', query), { signal }),
    placeholderData: keepPreviousData,
    ...keptLonger(query),
  })
}

const withQuery = (path: string, query: string) => (query ? `${path}?${query}` : path)

/** Searches are counted by the server, so they are kept longer (decision 132). Others keep the default. */
const keptLonger = (query: string) => (new URLSearchParams(query).has('q') ? { staleTime: SEARCH_STALE_TIME } : {})

export function useProduct(slug: string) {
  return useQuery({
    queryKey: ['product', slug],
    queryFn: ({ signal }) => api<ProductDetails>(`/products/${encodeURIComponent(slug)}`, { signal }),
  })
}

export function useProductOffers(slug: string) {
  return useQuery({
    queryKey: ['offers', slug],
    queryFn: ({ signal }) => api<ProductOffers>(`/products/${encodeURIComponent(slug)}/offers`, { signal }),
  })
}
