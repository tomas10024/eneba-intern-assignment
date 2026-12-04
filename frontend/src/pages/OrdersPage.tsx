import { Link } from 'react-router'
import { mainButton } from '../components/buttons'
import { ErrorBox } from '../components/ErrorBox'
import { Pager } from '../components/Pager'
import { usePage } from '../components/usePage'
import { usePageTitle } from '../components/usePageTitle'
import { statusText } from '../features/checkout/orders'
import { useOrderList } from '../features/checkout/useOrders'
import { formatPrice } from '../lib/money'

const dates = new Intl.DateTimeFormat('en-GB', { dateStyle: 'medium', timeStyle: 'short' })

export function OrdersPage() {
  usePageTitle('Orders')
  const page = usePage()
  const { data, error, refetch } = useOrderList(page)

  return (
    <>
      <h1 className="mb-6 text-2xl font-extrabold md:text-title">Orders</h1>
      {error && !data && <ErrorBox error={error} onRetry={() => void refetch()} />}
      {!data && !error && <p role="status">Loading…</p>}
      {data?.orders.length === 0 && (
        <>
          <p className="mb-4">No orders here yet.</p>
          <Link to="/store" className={mainButton}>
            Go to the store
          </Link>
        </>
      )}
      <ul className="flex flex-col gap-4">
        {data?.orders.map((order) => (
          <li key={order.id}>
            <Link to={`/orders/${order.id}`} className="flex flex-wrap items-center justify-between gap-3 bg-section p-5 hover:bg-card">
              <span className="min-w-0 flex-1 basis-60">
                <span className="block truncate font-semibold">{order.titles.join(', ')}</span>
                <span className="text-sm text-soft">{dates.format(new Date(order.created_at))}</span>
              </span>
              <span className="text-sm font-semibold">{statusText[order.status]}</span>
              <span className="text-price font-extrabold">{formatPrice(order.total_cents)}</span>
            </Link>
          </li>
        ))}
      </ul>
      {data && <Pager page={page} hasMore={data.has_more} />}
    </>
  )
}
