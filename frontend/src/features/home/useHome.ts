import { useQuery, useQueryClient } from '@tanstack/react-query'
import { useEffect } from 'react'
import { api } from '../../lib/api'
import { PERSONAL_KEY } from '../auth/authCache'
import type { ProductCardData } from '../catalogue/products'

export type BlockType = 'banners' | 'shortcuts' | 'recently_viewed' | 'recommended' | 'bestsellers' | 'deals' | 'gift_cards' | 'categories'

/** One block of the home page, as the server lists them (decision 47). */
export type HomeBlock = { type: BlockType; title: string; address: string; show_all: string | null }

export type Banner = { title: string; subtitle: string | null; link: string; cover: { color: string; pattern: string } }
export type Shortcut = { key: string; name: string; link: string }
export type Category = { slug: string; name: string; count: number; link: string }

export type BlockItems = {
  banners: Banner
  shortcuts: Shortcut
  categories: Category
  recently_viewed: ProductCardData
  recommended: ProductCardData
  bestsellers: ProductCardData
  deals: ProductCardData
  gift_cards: ProductCardData
}

/** These belong to one visitor, so they are forgotten when someone signs in or out. */
const PERSONAL_BLOCKS: BlockType[] = ['recently_viewed', 'recommended']
const PERSONAL_HOME_KEY = [...PERSONAL_KEY, 'home'] as const

export function useHomeLayout() {
  return useQuery({
    queryKey: ['home', 'layout'],
    queryFn: ({ signal }) => api<{ blocks: HomeBlock[] }>('/home/layout', { signal }),
  })
}

export function useBlockItems<Type extends BlockType>(block: HomeBlock & { type: Type }) {
  return useQuery({
    queryKey: PERSONAL_BLOCKS.includes(block.type) ? [...PERSONAL_HOME_KEY, block.type] : ['home', block.type],
    queryFn: ({ signal }) => api<{ items: BlockItems[Type][] }>(block.address, { signal }),
  })
}

/** Remembers that the visitor opened this product, for "Recently viewed" and "Recommended for you". */
export function useRecordView(slug: string) {
  const client = useQueryClient()

  useEffect(() => {
    // Not public data, but it needs no forgery token: a guest has no session to get one from (decision 134).
    api(`/products/${encodeURIComponent(slug)}/views`, { method: 'POST', isPublic: true })
      .then(() => client.invalidateQueries({ queryKey: PERSONAL_HOME_KEY }))
      .catch(() => {
        // Only a list on the home page depends on it, so the product page carries on.
      })
  }, [slug, client])
}
