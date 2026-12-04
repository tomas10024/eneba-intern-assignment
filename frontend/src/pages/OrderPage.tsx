import { useEffect, useRef, useState } from 'react'
import { Link, useLocation, useParams, useSearchParams } from 'react-router'
import { mainButton, secondButton } from '../components/buttons'
import { ErrorBox } from '../components/ErrorBox'
import { usePageTitle } from '../components/usePageTitle'
import { CheckoutSteps } from '../features/checkout/CheckoutSteps'
import { hasEnded, isOwnPage, statusText, type Order } from '../features/checkout/orders'
import { RevealedKey } from '../features/checkout/RevealedKey'
import { useCancelOrder, useCheckPayment, useOpenPayment, useOrder } from '../features/checkout/useOrders'
import { formatTime, useSecondsLeft } from '../features/checkout/useSecondsLeft'
import { messageOf } from '../lib/errors'
import { formatPrice } from '../lib/money'

// On return from payment: at once, then with growing pauses, then only by hand.
const PAUSES_MS = [0, 2000, 4000, 8000]

export function OrderPage() {
  usePageTitle('Order')
  const { id = '' } = useParams()
  const { data: order, error, refetch, dataUpdatedAt } = useOrder(id)

  if (!order) {
    return error ? <ErrorBox error={error} onRetry={() => void refetch()} /> : <p role="status">Loading…</p>
  }

  return (
    <>
      <CheckoutSteps current={order.status === 'fulfilled' ? 2 : 1} />
      <h1 className="text-2xl font-extrabold md:text-title">{order.status === 'fulfilled' ? 'Get your product' : 'Order'}</h1>
      <p className="mt-1 mb-6 text-sm text-soft">Order {order.id}</p>
      <div className="flex flex-col gap-5">
        {hasEnded(order.status) ? <EndedOrder order={order} /> : <UnfinishedOrder key={order.id} order={order} receivedAt={dataUpdatedAt} />}
        <Items order={order} />
        <Link to="/orders" className="font-semibold underline">
          All orders
        </Link>
      </div>
    </>
  )
}

function EndedOrder({ order }: { order: Order }) {
  const text = {
    fulfilled: 'Paid. Your keys are ready.',
    expired: 'The reservation ended before payment. Nothing was paid.',
    cancelled: order.close_reason === 'cart_replaced' ? 'Cancelled, because you started another order. Nothing was paid.' : 'You cancelled this order. Nothing was paid.',
    refunded: 'This order could not be delivered, so the full amount was refunded.',
  }[order.status as 'fulfilled' | 'expired' | 'cancelled' | 'refunded']

  return (
    <section className="bg-section p-5">
      <p role="status" className="font-semibold">
        {text}
      </p>
      {(order.status === 'expired' || order.status === 'cancelled') && (
        <Link to="/cart" className={`${mainButton} mt-4`}>
          Go to cart
        </Link>
      )}
    </section>
  )
}

function UnfinishedOrder({ order, receivedAt }: { order: Order; receivedAt: number }) {
  // From the simulated page, or from Stripe's page, which can only add "?returned=1" to the address.
  const [search] = useSearchParams()
  const isReturn = (useLocation().state as { returned?: boolean } | null)?.returned === true || search.get('returned') === '1'
  const left = useSecondsLeft(order.seconds_left, receivedAt)
  const checks = useChecks(order, isReturn)
  const open = useOpenPayment(order.id)
  const cancel = useCancelOrder(order.id)
  const isPending = order.status === 'pending'
  const isOver = isPending && left === 0
  const error = cancel.error ?? open.error ?? checks.error

  // The countdown ended: the server decides what that means. It may have been paid in the last second.
  const { run } = checks
  useEffect(() => {
    if (isOver) return run(PAUSES_MS)
  }, [isOver, run])

  return (
    <section className="flex flex-col gap-4 bg-section p-5">
      <p role="status" className="font-semibold">
        {statusText[order.status]}
        {isPending && left > 0 && `. Your keys are reserved for ${formatTime(left)}.`}
        {isOver && '. The reservation time is over.'}
      </p>
      {order.status === 'closing' && <p className="text-sm">The payment provider has not confirmed yet that nobody can pay. Until then your keys stay reserved.</p>}
      {error && (
        <p role="alert" className="bg-card p-4 font-semibold">
          {messageOf(error)}
        </p>
      )}
      <div className="flex flex-wrap gap-3">
        {isPending && left > 0 && order.payment_url && (isOwnPage(order.payment_url) ? (
          <Link to={order.payment_url} className={mainButton}>
            Continue payment
          </Link>
        ) : (
          <a href={order.payment_url} className={mainButton}>
            Continue payment
          </a>
        ))}
        {isPending && left > 0 && !order.payment_url && (
          <button type="button" disabled={open.isPending} onClick={() => open.mutate(undefined)} className={mainButton}>
            {open.isPending ? 'Please wait…' : 'Try payment again'}
          </button>
        )}
        {isPending && left > 0 && (
          <button type="button" disabled={cancel.isPending} onClick={() => cancel.mutate(undefined)} className={secondButton}>
            {cancel.isPending ? 'Please wait…' : 'Cancel order'}
          </button>
        )}
        {(!isPending || isOver || isReturn) && (
          <button type="button" disabled={checks.isRunning} onClick={() => void checks.run([0])} className={secondButton}>
            {checks.isRunning ? 'Checking…' : 'Check again'}
          </button>
        )}
      </div>
    </section>
  )
}

/** Checks on opening the page. Several times only when there is something to wait for. */
function useChecks(order: Order, isReturn: boolean) {
  const { mutateAsync, error } = useCheckPayment(order.id)
  const [isRunning, setRunning] = useState(false)
  const send = useRef(mutateAsync)
  const [run] = useState(() => (pauses: number[]) => {
    let isStopped = false

    async function checkAll() {
      setRunning(true)
      for (const pause of pauses) {
        await new Promise((resolve) => setTimeout(resolve, pause))
        if (isStopped) return
        const answer = await send.current().catch(() => null)
        if (isStopped || (answer && hasEnded(answer.status))) return
      }
      setRunning(false)
    }
    void checkAll()

    return () => {
      isStopped = true
      setRunning(false)
    }
  })

  useEffect(() => {
    send.current = mutateAsync
  })

  // Only once per opened page, not whenever the order changes.
  const [pauses] = useState(() => (isReturn || order.status !== 'pending' ? PAUSES_MS : [0]))
  useEffect(() => run(pauses), [run, pauses])

  return { run, isRunning, error }
}

function Items({ order }: { order: Order }) {
  return (
    <section aria-label="Products" className="bg-section p-5">
      <ul className="flex flex-col gap-5">
        {order.items.map((item) => (
          <li key={item.offer_id}>
            <p className="flex justify-between gap-4 font-semibold">
              <span>
                {item.quantity} × {item.title}
              </span>
              <span>{formatPrice(item.unit_price_cents * item.quantity)}</span>
            </p>
            <p className="text-sm text-soft">Sold by {item.seller}</p>
            {item.key_ids.length > 0 && (
              <ol className="mt-3 flex flex-col gap-3">
                {item.key_ids.map((keyId, index) => (
                  <RevealedKey key={keyId} orderId={order.id} keyId={keyId} number={index + 1} />
                ))}
              </ol>
            )}
          </li>
        ))}
      </ul>
      <p className="mt-5 flex items-baseline justify-between border-t border-white/20 pt-3">
        <span className="font-semibold">Total</span>
        <span className="text-price font-extrabold">{formatPrice(order.total_cents)}</span>
      </p>
    </section>
  )
}
