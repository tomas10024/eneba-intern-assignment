import { useState } from 'react'
import { Link } from 'react-router'
import { mainButton } from '../../components/buttons'
import { formatPrice } from '../../lib/money'
import { addToCart } from '../cart/cartStorage'
import { Cover } from './Cover'
import type { ProductCardData } from './products'
import { RegionName } from './RegionName'

/** @param Heading h3 when the card sits in a section with its own h2 title. */
export function ProductCard({ product, Heading = 'h2' }: { product: ProductCardData; Heading?: 'h2' | 'h3' }) {
  const { offer } = product
  const discount = offer.old_price_cents ? Math.round((1 - offer.price_cents / offer.old_price_cents) * 100) : 0

  return (
    <article className="flex gap-4 border border-mint bg-card max-sm:p-3 sm:flex-col">
      <Link to={`/products/${product.slug}`} tabIndex={-1} aria-hidden="true" className="shrink-0">
        <Cover cover={product.cover} className="h-26 w-19 sm:h-60 sm:w-full" />
      </Link>
      <div className="flex flex-1 flex-col gap-1 sm:px-4 sm:pb-4">
        <Heading className="line-clamp-2 text-xs/[18px] font-extrabold">
          <Link to={`/products/${product.slug}`} className="hover:text-action">
            {product.title}
          </Link>
        </Heading>
        <RegionName region={product.region} />
        <p className="mt-auto pt-2 text-xs font-extrabold">
          From{' '}
          {offer.old_price_cents && (
            <>
              <s className="text-muted">{formatPrice(offer.old_price_cents)}</s>{' '}
              <span className="text-discount">-{discount}%</span>
            </>
          )}
        </p>
        <p className="text-price font-extrabold">{formatPrice(offer.price_cents)}</p>
        <AddToCartButton offerId={offer.id} title={product.title} />
      </div>
    </article>
  )
}

function AddToCartButton({ offerId, title }: { offerId: number; title: string }) {
  const [message, setMessage] = useState('')

  return (
    <>
      <button type="button" aria-label={`Add to cart: ${title}`} className={`${mainButton} mt-2`} onClick={() => setMessage(addToCart(offerId))}>
        Add to cart
      </button>
      <p role="status" className="min-h-4 text-xs font-semibold text-soft">
        {message}
      </p>
    </>
  )
}
