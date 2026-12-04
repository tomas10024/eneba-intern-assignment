import { CheckIcon } from '../../components/icons'
import { formatPrice } from '../../lib/money'
import type { Offer } from '../catalogue/products'
import { BuyButtons } from './BuyButtons'
import { discountOf, ratingWord } from './offers'

const avatarColors = ['#e4572e', '#17bebb', '#76b041', '#a23b72', '#2e86ab', '#f18f01']

export function SellerAvatar({ name }: { name: string }) {
  const color = avatarColors[[...name].reduce((sum, letter) => sum + letter.charCodeAt(0), 0) % avatarColors.length]
  return (
    <span aria-hidden="true" className="flex size-10 shrink-0 items-center justify-center rounded-full font-extrabold" style={{ backgroundColor: color }}>
      {name[0]}
    </span>
  )
}

/** One seller's offer: seller and rating on the left, price and buttons on the right. */
export function OfferRow({ offer, label }: { offer: Offer; label?: 'featured' }) {
  const discount = discountOf(offer)

  return (
    <li className="flex flex-col gap-4 bg-black/30 p-5 sm:flex-row sm:items-center sm:justify-between">
      <div className="flex items-center gap-3">
        <SellerAvatar name={offer.seller.name} />
        <div className="flex flex-col gap-0.5">
          {label === 'featured' && <span className="text-label font-extrabold tracking-wide text-action uppercase">Featured offer</span>}
          <span className="text-sm font-semibold">{offer.seller.name}</span>
          {label === 'featured' && offer.seller.is_verified ? (
            <span className="flex items-center gap-1 text-xs font-extrabold text-region">
              <CheckIcon className="size-3.5" /> Verified by Ameba
            </span>
          ) : (
            <span className="text-xs text-soft">
              <span className="font-extrabold text-text">{offer.seller.rating.toFixed(2)}</span> {ratingWord(offer.seller.rating)} rating
              <span className="sr-only">, {offer.seller.review_count} reviews</span>
            </span>
          )}
        </div>
      </div>
      <div className="flex items-center justify-between gap-5 sm:justify-end">
        <div className="flex flex-col items-end">
          {offer.old_price_cents && (
            <span className="text-xs font-extrabold">
              <s className="text-muted">{formatPrice(offer.old_price_cents)}</s> <span className="text-discount">-{discount}%</span>
            </span>
          )}
          <span className="text-xl/6 font-extrabold">{formatPrice(offer.price_cents)}</span>
        </div>
        <BuyButtons offerId={offer.id} seller={offer.seller.name} />
      </div>
    </li>
  )
}
