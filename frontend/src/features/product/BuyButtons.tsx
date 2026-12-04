import { useState } from 'react'
import { useNavigate } from 'react-router'
import { mainButton } from '../../components/buttons'
import { CartIcon } from '../../components/icons'
import { addToCart } from '../cart/cartStorage'

/** "Buy now" adds this seller's offer and opens the cart; the cart button only adds it (decision 123). */
export function BuyButtons({ offerId, seller, wide = false }: { offerId: number; seller: string; wide?: boolean }) {
  const navigate = useNavigate()
  const [message, setMessage] = useState('')

  const buyNow = () => {
    const result = addToCart(offerId)
    if (result === 'Added to cart.') void navigate('/cart')
    else setMessage(result)
  }

  return (
    <div className="flex flex-col gap-1">
      <div className="flex gap-2">
        <button type="button" onClick={buyNow} aria-label={`Buy now from ${seller}`} className={`${mainButton} ${wide ? 'flex-1' : 'px-6'}`}>
          Buy now
        </button>
        <button type="button" onClick={() => setMessage(addToCart(offerId))} aria-label={`Add to cart from ${seller}`}
          className="flex w-11 shrink-0 cursor-pointer items-center justify-center border border-text hover:opacity-80">
          <CartIcon className="size-5" />
        </button>
      </div>
      <p role="status" className="min-h-4 text-xs font-semibold text-soft">
        {message}
      </p>
    </div>
  )
}
