import { ErrorBox } from '../components/ErrorBox'
import { Pager } from '../components/Pager'
import { usePage } from '../components/usePage'
import { usePageTitle } from '../components/usePageTitle'
import { ProductCard } from '../features/catalogue/ProductCard'
import { useProducts } from '../features/catalogue/useProducts'

export function StorePage() {
  usePageTitle('Store')
  const page = usePage()
  const { data, error, refetch, isPlaceholderData } = useProducts(page)

  return (
    <>
      <h1 className="mb-6 text-2xl font-extrabold md:text-title">Store</h1>
      {error && !data && <ErrorBox error={error} onRetry={() => void refetch()} />}
      {!data && !error && <p role="status">Loading…</p>}
      {data && (
        <div className={isPlaceholderData ? 'opacity-60' : ''}>
          {data.products.length === 0 && <p>Nothing here.</p>}
          <div className="grid gap-4 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 lg:gap-5">
            {data.products.map((product) => (
              <ProductCard key={product.slug} product={product} />
            ))}
          </div>
          <Pager page={page} hasMore={data.has_more} />
        </div>
      )}
    </>
  )
}
