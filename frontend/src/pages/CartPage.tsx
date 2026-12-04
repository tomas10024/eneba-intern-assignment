import { Link } from 'react-router'
import { mainButton, secondButton } from '../components/buttons'
import { ErrorBox } from '../components/ErrorBox'
import { usePageTitle } from '../components/usePageTitle'
import { countOf, MAX_PER_OFFER, MAX_PER_ORDER, removeFromCart, replaceOffer, setQuantity, useCart, type CartItem } from '../features/cart/cartStorage'
import { useCartCheck, type CartLine } from '../features/cart/useCartCheck'
import { Cover } from '../features/catalogue/Cover'
import { RegionName } from '../features/catalogue/RegionName'
import { CheckoutSteps } from '../features/checkout/CheckoutSteps'
import { formatPrice } from '../lib/money'

export function CartPage() {
  usePageTitle('Cart')
  const items = useCart()
  const { data, error, refetch, isPlaceholderData } = useCartCheck(items)
  const count = countOf(items)

  if (items.length === 0) {
    return (
      <>
        <h1 className="mb-4 text-2xl font-extrabold md:text-title">Your cart is empty</h1>
        <Link to="/store" className={mainButton}>
          Go to the store
        </Link>
      </>
    )
  }

  const canContinue = data?.can_be_bought === true && !isPlaceholderData

  return (
    <>
      <CheckoutSteps current={0} />
      <h1 className="mb-6 text-2xl font-extrabold md:text-title">Cart</h1>
      {error && <ErrorBox error={error} onRetry={() => void refetch()} />}
      <div className="grid gap-5 lg:grid-cols-[1fr_22rem] lg:items-start">
        <ul className="flex flex-col gap-4">
          {items.map((item) => (
            <CartRow key={item.offerId} item={item} count={count} line={data?.lines.find((line) => line.offer_id === item.offerId)} />
          ))}
        </ul>
        <section aria-label="Summary" className="flex flex-col gap-3 bg-section p-5">
          <p className="flex justify-between font-semibold">
            <span>
              {count} {count === 1 ? 'product' : 'products'}
            </span>
          </p>
          <p className="flex items-baseline justify-between">
            <span className="font-semibold">Total</span>
            <span className="text-offer-price font-extrabold">{data && !isPlaceholderData ? formatPrice(data.total_cents) : '…'}</span>
          </p>
          {canContinue ? (
            <Link to="/checkout" className={mainButton}>
              Proceed to checkout
            </Link>
          ) : (
            <>
              <button type="button" disabled className={mainButton}>
                Proceed to checkout
              </button>
              {data && !isPlaceholderData && (
                <p role="status" className="text-sm font-semibold">
                  {count > MAX_PER_ORDER ? `At most ${MAX_PER_ORDER} keys in one order.` : 'Please fix the marked products first.'}
                </p>
              )}
            </>
          )}
        </section>
      </div>
    </>
  )
}

function CartRow({ item, line, count }: { item: CartItem; line: CartLine | undefined; count: number }) {
  const product = line?.product
  const title = product?.title ?? 'This product'

  return (
    <li className="flex gap-4 bg-black/15 p-4">
      {product ? <Cover cover={product.cover} className="h-28 w-20 shrink-0" /> : <div className="h-28 w-20 shrink-0 bg-black/20" />}
      <div className="flex min-w-0 flex-1 flex-col gap-1">
        {line?.seller && <p className="text-sm text-soft">Sold by {line.seller}</p>}
        <h2 className="font-semibold">{line ? (product?.title ?? 'This offer is no longer sold') : 'Loading…'}</h2>
        {product && (
          <p className="text-sm text-soft">
            Digital product{' '}
            <span className="inline-block bg-card px-2 py-0.5">
              <RegionName region={product.region} />
            </span>
          </p>
        )}
        {line && line.status !== 'ok' && <Problem item={item} line={line} />}
        <div className="mt-auto flex flex-wrap items-center gap-3 pt-2">
          <div className="flex items-center border border-white/40">
            <StepButton label={`Less: ${title}`} text="−" disabled={item.quantity <= 1} onClick={() => setQuantity(item.offerId, item.quantity - 1)} />
            <span className="w-8 text-center font-semibold" aria-label={`Quantity: ${item.quantity}`}>
              {item.quantity}
            </span>
            <StepButton
              label={`More: ${title}`}
              text="+"
              disabled={item.quantity >= MAX_PER_OFFER || count >= MAX_PER_ORDER}
              onClick={() => setQuantity(item.offerId, item.quantity + 1)}
            />
          </div>
          <button type="button" onClick={() => removeFromCart(item.offerId)} aria-label={`Remove: ${title}`} className="cursor-pointer text-sm font-semibold underline">
            Remove
          </button>
          {line?.price_cents != null && <span className="ml-auto text-price font-extrabold">{formatPrice(line.price_cents * item.quantity)}</span>}
        </div>
      </div>
    </li>
  )
}

function Problem({ item, line }: { item: CartItem; line: CartLine }) {
  const next = line.next_offer

  return (
    <div role="status" className="my-1 bg-card p-3 text-sm font-semibold">
      <p>
        <span aria-hidden="true">⚠ </span>
        {line.status === 'not_enough' ? `Only ${line.available} left.` : 'Sold out.'}
      </p>
      <div className="mt-2 flex flex-wrap gap-2">
        {line.status === 'not_enough' && (
          <button type="button" onClick={() => setQuantity(item.offerId, line.available)} className={secondButton}>
            Take {line.available}
          </button>
        )}
        {next && (
          <button type="button" onClick={() => replaceOffer(item.offerId, next.offer_id)} className={secondButton}>
            Buy from {next.seller} for {formatPrice(next.price_cents)}
          </button>
        )}
      </div>
    </div>
  )
}

function StepButton({ label, text, disabled, onClick }: { label: string; text: string; disabled: boolean; onClick: () => void }) {
  return (
    <button type="button" aria-label={label} disabled={disabled} onClick={onClick} className="size-9 text-lg font-semibold enabled:cursor-pointer disabled:opacity-40">
      {text}
    </button>
  )
}
