export type Product = {
  slug: string
  title: string
  platform: string
  region: { name: string; is_usable: boolean }
  cover: { title: string; color: string; pattern: string }
}

export type ProductCardData = Product & {
  offer: { id: number; seller: string; price_cents: number; old_price_cents: number | null }
}
