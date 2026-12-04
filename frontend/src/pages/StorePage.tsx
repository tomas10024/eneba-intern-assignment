import { useCallback, useState } from 'react'
import { useSearchParams } from 'react-router'
import { secondButton } from '../components/buttons'
import { Drawer } from '../components/Drawer'
import { ErrorBox } from '../components/ErrorBox'
import { FilterIcon } from '../components/icons'
import { NumberedPager } from '../components/NumberedPager'
import { usePageTitle } from '../components/usePageTitle'
import { ChosenFilters } from '../features/catalogue/ChosenFilters'
import { FilterPanel } from '../features/catalogue/FilterPanel'
import { ProductCard } from '../features/catalogue/ProductCard'
import { chosenCount, clean, searchText, setValue, sortOf, sortsFor } from '../features/catalogue/storeQuery'
import { useFilters, useStoreProducts } from '../features/catalogue/useProducts'

export function StorePage() {
  const [params, setParams] = useSearchParams()
  const text = searchText(params)
  const heading = text ? `Results for '${text}'` : 'Store'
  usePageTitle(heading)
  const [isDrawerOpen, setDrawerOpen] = useState(false)
  const closeDrawer = useCallback(() => setDrawerOpen(false), [])

  const products = useStoreProducts(clean(params))
  const filters = useFilters(clean(params, { withSortAndPage: false }))
  const groups = filters.data?.groups
  const sort = sortOf(params)
  const sorts = sortsFor(params)
  const chosen = chosenCount(params)

  // One box for both, so a stopped server shows one message and one button (B69).
  const productsFailed = Boolean(products.error) && !products.data
  const filtersFailed = Boolean(filters.error) && !groups
  const loadError = (productsFailed ? products.error : null) ?? (filtersFailed ? filters.error : null)
  const retry = () => {
    if (productsFailed) void products.refetch()
    if (filtersFailed) void filters.refetch()
  }

  const change = (next: URLSearchParams) => setParams(next)
  const panel = <FilterPanel groups={groups} params={params} onChange={change} />

  return (
    <>
      <h1 className="mb-6 text-2xl font-extrabold break-words md:text-title">{heading}</h1>
      <div className="flex gap-5">
        <aside aria-label="Filters" className="hidden w-55 shrink-0 lg:block">
          {panel}
        </aside>

        <div className="flex min-w-0 flex-1 flex-col gap-4">
          <div className="flex items-center justify-between gap-4">
            <p role="status" className="font-semibold">
              {products.data ? `Results found: ${products.data.total}` : productsFailed ? '' : 'Loading…'}
            </p>
            <label className="hidden items-center gap-2 text-sm font-semibold lg:flex">
              Sort by
              <select value={sort} onChange={(event) => change(setValue(params, 'sort', event.target.value))}
                className="h-10 cursor-pointer bg-card px-3 font-extrabold">
                {sorts.map((one) => (
                  <option key={one.value} value={one.value}>
                    {one.name}
                  </option>
                ))}
              </select>
            </label>
          </div>

          <div className="flex items-center gap-3 overflow-x-auto lg:block">
            <button type="button" onClick={() => setDrawerOpen(true)}
              className="flex shrink-0 cursor-pointer items-center gap-2 border border-text px-4 py-2 text-sm font-extrabold lg:hidden">
              <FilterIcon className="size-4" />
              Sort and filter{chosen > 0 && <span className="text-action">({chosen})</span>}
            </button>
            <ChosenFilters groups={groups} params={params} onChange={change} />
          </div>

          {loadError && <ErrorBox error={loadError} onRetry={retry} />}

          {products.data && (
            <div className={products.isPlaceholderData ? 'opacity-60' : ''}>
              {products.data.products.length === 0 &&
                (text ? <NothingFound key={text} text={text} /> : <p className="py-10 text-center font-semibold">Nothing was found. Try fewer filters.</p>)}
              <div className="grid gap-4 sm:grid-cols-2 md:grid-cols-3 lg:gap-5 xl:grid-cols-4">
                {products.data.products.map((product) => (
                  <ProductCard key={product.slug} product={product} />
                ))}
              </div>
              <NumberedPager page={products.data.page} lastPage={products.data.last_page} />
            </div>
          )}
        </div>
      </div>

      <Drawer title="Sort and filter" isOpen={isDrawerOpen} onClose={closeDrawer}>
        <fieldset className="border-b border-white/15 pb-4">
          <legend className="mb-3 font-extrabold">Sort by</legend>
          <div className="flex flex-col gap-2.5">
            {sorts.map((one) => (
              <label key={one.value} className="flex cursor-pointer items-center gap-2.5 text-sm">
                <input type="radio" name="sort" value={one.value} checked={sort === one.value}
                  onChange={() => change(setValue(params, 'sort', one.value))} className="size-4 accent-action" />
                {one.name}
              </label>
            ))}
          </div>
        </fieldset>
        <div className="pt-4">{panel}</div>
      </Drawer>
    </>
  )
}

/** The popular products are loaded only when asked for (decision 130). */
function NothingFound({ text }: { text: string }) {
  const [isAsked, setAsked] = useState(false)
  const popular = useStoreProducts('', { enabled: isAsked })

  return (
    <div className="flex flex-col items-center gap-4 py-10">
      <p className="text-center font-semibold break-words">Nothing was found for '{text}'</p>
      {!isAsked && (
        <button type="button" className={secondButton} onClick={() => setAsked(true)}>
          Show popular products
        </button>
      )}
      {popular.error && <ErrorBox error={popular.error} onRetry={() => void popular.refetch()} />}
      {popular.data && (
        <section aria-labelledby="popular-heading" className="w-full pt-4">
          <h2 id="popular-heading" className="mb-4 text-xl font-extrabold">
            Popular products
          </h2>
          <div className="grid gap-4 sm:grid-cols-2 md:grid-cols-3 lg:gap-5 xl:grid-cols-4">
            {popular.data.products.slice(0, POPULAR_COUNT).map((product) => (
              <ProductCard key={product.slug} product={product} Heading="h3" />
            ))}
          </div>
        </section>
      )}
    </div>
  )
}

const POPULAR_COUNT = 8
