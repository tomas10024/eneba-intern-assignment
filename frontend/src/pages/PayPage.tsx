import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Link, useNavigate, useParams } from 'react-router'
import { mainButton, secondButton } from '../components/buttons'
import { ErrorBox } from '../components/ErrorBox'
import { usePageTitle } from '../components/usePageTitle'
import { PERSONAL_KEY } from '../features/auth/authCache'
import { CheckoutSteps } from '../features/checkout/CheckoutSteps'
import type { ShortOrder } from '../features/checkout/orders'
import { formatTime, useSecondsLeft } from '../features/checkout/useSecondsLeft'
import { api } from '../lib/api'
import { messageOf } from '../lib/errors'
import { formatPrice } from '../lib/money'

type Payment = { status: 'open' | 'complete' | 'expired'; amount_cents: number; is_answering: boolean; order: ShortOrder }
type Outcome = 'pay' | 'decline' | 'webhook_later' | 'webhook_twice' | 'unavailable'

const outcomes: { outcome: Outcome; text: string; hint: string }[] = [
  { outcome: 'webhook_later', text: 'Pay, webhook later', hint: 'The payment succeeds, but our server is not told yet.' },
  { outcome: 'webhook_twice', text: 'Pay, webhook sent twice', hint: 'The same message arrives two times. Only one delivery may happen.' },
  { outcome: 'decline', text: 'Card declined', hint: 'Nothing is paid. The reservation stays.' },
  { outcome: 'unavailable', text: 'Provider unavailable', hint: 'It does not answer for one minute.' },
]

/** Stands for the payment provider's website. */
export function PayPage() {
  usePageTitle('Simulated payment')
  const { session = '' } = useParams()
  const client = useQueryClient()
  const navigate = useNavigate()
  const key = [...PERSONAL_KEY, 'payment', session]
  const path = `/simulated-payments/${encodeURIComponent(session)}`

  const query = useQuery({ queryKey: key, queryFn: ({ signal }) => api<Payment>(path, { signal }), staleTime: 0 })
  const payment = query.data

  const action = useMutation({
    mutationFn: (what: Outcome | 'send_webhook') =>
      what === 'send_webhook'
        ? api<Payment>(`${path}/webhook`, { method: 'POST' })
        : api<Payment>(`${path}/complete`, { method: 'POST', body: { outcome: what } }),
    onSuccess: async (answer, what) => {
      await client.cancelQueries({ queryKey: key })
      client.setQueryData(key, answer)
      if (what === 'pay' || what === 'webhook_twice' || what === 'send_webhook') await goToOrder(answer)
    },
    onError: () => void query.refetch(),
  })

  function goToOrder(answer: Payment) {
    return navigate(`/orders/${answer.order.id}`, { replace: true, state: { returned: true } })
  }

  if (!payment) {
    return query.error ? <ErrorBox error={query.error} onRetry={() => void query.refetch()} /> : <p role="status">Loading…</p>
  }

  return (
    <>
      <CheckoutSteps current={1} />
      <div className="mx-auto flex max-w-xl flex-col gap-4 bg-section p-5 md:p-8">
        <h1 className="text-2xl font-extrabold">Simulated payment</h1>
        <p className="text-sm text-soft">This page stands for a payment provider. No real money and no card details.</p>
        <p className="flex items-baseline justify-between">
          <span className="font-semibold">To pay</span>
          <span className="text-offer-price font-extrabold">{formatPrice(payment.amount_cents)}</span>
        </p>
        {action.error && (
          <p role="alert" className="bg-card p-4 font-semibold">
            {messageOf(action.error)}
          </p>
        )}
        {payment.status === 'open' && (
          <>
            <TimeLeft seconds={payment.order.seconds_left} receivedAt={query.dataUpdatedAt} />
            {!payment.is_answering && <p role="status">The provider does not answer at the moment. Try again in a minute.</p>}
            <button type="button" disabled={action.isPending} onClick={() => action.mutate('pay')} className={mainButton}>
              {action.isPending ? 'Please wait…' : `Pay ${formatPrice(payment.amount_cents)}`}
            </button>
            <h2 className="mt-4 font-extrabold">Try what can go wrong</h2>
            <ul className="flex flex-col gap-3">
              {outcomes.map(({ outcome, text, hint }) => (
                <li key={outcome}>
                  <button type="button" disabled={action.isPending} onClick={() => action.mutate(outcome)} className={`${secondButton} w-full`}>
                    {text}
                  </button>
                  <p className="mt-1 text-sm text-soft">{hint}</p>
                </li>
              ))}
            </ul>
            <Link to={`/orders/${payment.order.id}`} className="text-center font-semibold underline">
              Back to the order, pay later
            </Link>
          </>
        )}
        {payment.status === 'complete' && (
          <>
            <p role="status" className="font-semibold">
              Paid. {payment.order.status === 'pending' && 'The webhook has not been sent yet. Either button finishes the order.'}
            </p>
            <button type="button" onClick={() => void goToOrder(payment)} className={mainButton}>
              Return to order
            </button>
            <button type="button" disabled={action.isPending} onClick={() => action.mutate('send_webhook')} className={secondButton}>
              Send webhook
            </button>
          </>
        )}
        {payment.status === 'expired' && (
          <>
            <p role="status" className="font-semibold">
              This payment has ended. Nothing was paid.
            </p>
            <Link to={`/orders/${payment.order.id}`} className={mainButton}>
              Return to order
            </Link>
          </>
        )}
      </div>
    </>
  )
}

function TimeLeft({ seconds, receivedAt }: { seconds: number; receivedAt: number }) {
  const left = useSecondsLeft(seconds, receivedAt)

  return (
    <p className="font-semibold">
      {left > 0 ? `Your keys are reserved for ${formatTime(left)}.` : 'The reservation time is over. The keys may go to someone else at any moment.'}
    </p>
  )
}
