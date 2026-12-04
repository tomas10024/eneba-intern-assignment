import { keepPreviousData, useQuery } from '@tanstack/react-query'
import { api } from '../../lib/api'
import type { ProductCardData } from './products'

export function useProducts(page: number) {
  return useQuery({
    queryKey: ['products', { page }],
    queryFn: ({ signal }) => api<{ products: ProductCardData[]; has_more: boolean }>(`/products?page=${page}`, { signal }),
    placeholderData: keepPreviousData,
  })
}
