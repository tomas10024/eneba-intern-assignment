import { useQueryClient } from '@tanstack/react-query'
import { Link, useNavigate } from 'react-router'
import { mainButton, secondButton } from '../components/buttons'
import { ErrorBox } from '../components/ErrorBox'
import { usePageTitle } from '../components/usePageTitle'
import { useCart } from '../features/cart/cartStorage'
import { CART_CHECK_KEY, useCartCheck } from '../features/cart/useCartCheck'
import { RegionName } from '../features/catalogue/RegionName'
import { CheckoutSteps } from '../features/checkout/CheckoutSteps'
import { isOwnPage, openProviderPage } from '../features/checkout/orders'
import { useStartOrder } from '../features/checkout/useOrders'
import { ApiError } from '../lib/api'
import { messageOf } from '../lib/errors'
import { formatPrice } from '../lib/money'

export function CheckoutPage() {
  usePageTitle('Payment')
  const client = useQueryClient()
  const navigate = useNavigate()
  const items = useCart()
  const { data, error, refetch, isPlaceholderData } = useCartCheck(items)
  const start = useStartOrder()

  if (items.length === 0 && !start.isPending && !start.isSuccess) {
    return (
      <>
        <h1 className="mb-4 text-2xl font-extrabold md:text-title">Your cart is empty</h1>
        <Link to="/store" className={mainButton}>
          Go to the store
        </Link>
      </>
    )
  }

  const isReady = data?.can_be_bought === true && !isPlaceholderData
  // The server sorts by offer, the buyer expects the order of the cart.
  const lines = items.flatMap((item) => data?.lines.find((line) => line.offer_id === item.offerId) ?? [])
  const warnings = lines.filter((line) => line.product && !line.product.region.is_usable)

  function submit() {
    if (!data || !isReady || start.isPending) return

    start.mutate(data.total_cents, {
      onSuccess: (order) => {
        const payment = order.status === 'pending' ? order.payment_url : null
        // Replaced, so Back from payment does not start the checkout again.
        if (payment && !isOwnPage(payment)) openProviderPage(payment)
        else void navigate(payment ?? `/orders/${order.id}`, { replace: true })
      },
      onError: () => void client.invalidateQueries({ queryKey: CART_CHECK_KEY }),
    })
  }

  return (
    <>
      <CheckoutSteps current={1} />
      <h1 className="mb-6 text-2xl font-extrabold md:text-title">Payment</h1>
      {error && <ErrorBox error={error} onRetry={() => void refetch()} />}
      {start.error && <StartProblem error={start.error} />}
      <div className="grid gap-5 lg:grid-cols-[1fr_28rem] lg:items-start">
        <fieldset>
          <legend className="mb-3 font-semibold">Payment method</legend>
          <label className="flex h-20 cursor-pointer items-center justify-between bg-section px-5 font-semibold has-focus-visible:outline-2 has-focus-visible:outline-action">
            {data?.payment_provider === 'stripe' ? (
              <span>
                Card, Stripe test mode
                <span className="block text-sm font-normal text-soft">You pay on Stripe's page. Only test cards work, like 4242 4242 4242 4242.</span>
              </span>
            ) : (
              <span>
                Simulated payment
                <span className="block text-sm font-normal text-soft">No real money. No card details.</span>
              </span>
            )}
            <input type="radio" name="method" defaultChecked className="size-5 accent-action" />
          </label>
        </fieldset>
        <section aria-label="Order summary" className="flex flex-col gap-3 bg-section p-5">
          <ul className="flex flex-col gap-3">
            {lines.map((line) => (
              <li key={line.offer_id} className="flex justify-between gap-4 text-sm">
                <span>
                  {line.quantity} × {line.product?.title ?? 'This offer is no longer sold'}
                  {line.status !== 'ok' && <strong className="block">⚠ {line.status === 'not_enough' ? `Only ${line.available} left` : 'Sold out'}</strong>}
                </span>
                <span className="font-semibold">{line.price_cents != null && formatPrice(line.price_cents * line.quantity)}</span>
              </li>
            ))}
          </ul>
          {warnings.map((line) => (
            <p key={line.offer_id} className="bg-card p-3 text-sm">
              ⚠ {line.product!.title}: <RegionName region={line.product!.region} />
            </p>
          ))}
          <p className="flex items-baseline justify-between border-t border-white/20 pt-3">
            <span className="font-semibold">Total</span>
            <span className="text-offer-price font-extrabold">{data && !isPlaceholderData ? formatPrice(data.total_cents) : '…'}</span>
          </p>
          <button type="button" disabled={!isReady || start.isPending} onClick={submit} className={mainButton}>
            {start.isPending ? 'Reserving your keys…' : 'Continue'}
          </button>
          <p className="text-sm text-soft">Your keys are reserved for 10 minutes after this step.</p>
          {data && !isPlaceholderData && !data.can_be_bought && (
            <Link to="/cart" className={secondButton}>
              Back to cart
            </Link>
          )}
        </section>
      </div>
    </>
  )
}

function StartProblem({ error }: { error: Error }) {
  const orderId = error instanceof ApiError ? error.orderId : undefined

  return (
    <div role="alert" className="mb-5 bg-section p-5">
      <p className="font-semibold">{messageOf(error)}</p>
      {orderId && (
        <Link to={`/orders/${orderId}`} className={`${secondButton} mt-4`}>
          Open that order
        </Link>
      )}
    </div>
  )
}
