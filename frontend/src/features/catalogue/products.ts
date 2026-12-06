export type Product = {
  slug: string
  title: string
  platform: string
  region: { name: string; is_usable: boolean }
  // motif: a drawn symbol (decision 152). pattern: its background scene, or a plain pattern without a motif.
  cover: { title: string; color: string; pattern: string; motif?: string | null }
}

export type ProductCardData = Product & {
  offer: { id: number; seller: string; price_cents: number; old_price_cents: number | null }
}

export type StoreResult = { products: ProductCardData[]; total: number; page: number; last_page: number }

export type FilterOption = { value: string; name: string; count: number }
export type FilterGroup = { key: string; title: string; options: FilterOption[] }

type Requirements = { system: string; processor: string; memory: string; graphics: string; storage: string }

export type ProductDetails = {
  slug: string
  title: string
  type: 'game' | 'dlc' | 'gift_card'
  edition: string
  cover: Product['cover']
  platform: { name: string; slug: string; works_on: string[]; activation_steps: string[]; notice: string | null }
  region: { name: string; slug: string; is_usable: boolean; countries: string[] }
  genres: { name: string; slug: string }[]
  description: string
  developer: string | null
  publisher: string | null
  released_on: string
  languages: string[]
  system_requirements: { minimum: Requirements; recommended: Requirements } | null
  rating: { average: number; count: number } | null
  also_viewed: ProductCardData[]
}

export type Offer = {
  id: number
  price_cents: number
  old_price_cents: number | null
  seller: { name: string; rating: number; review_count: number; is_verified: boolean }
}

export type ProductOffers = { featured: Offer | null; top_rated: Offer | null; others: Offer[] }
