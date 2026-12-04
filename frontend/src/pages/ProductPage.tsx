import { useState } from 'react'
import { useParams } from 'react-router'
import { ErrorBox } from '../components/ErrorBox'
import { usePageTitle } from '../components/usePageTitle'
import { Cover } from '../features/catalogue/Cover'
import { useProduct, useProductOffers } from '../features/catalogue/useProducts'
import { useRecordView } from '../features/home/useHome'
import {
  AlsoViewed,
  Breadcrumb,
  Facts,
  OfferBox,
  OfferLists,
  OtherDetails,
  ProductDetailsSection,
  SystemRequirements,
  type DetailsTab,
} from '../features/product/ProductSections'
import { ApiError } from '../lib/api'
import { NotFoundPage } from './NotFoundPage'

/** Eneba's product page from top to bottom (decision 127, docs/design-reference.md). */
export function ProductPage() {
  const { slug = '' } = useParams()
  const product = useProduct(slug)
  const offers = useProductOffers(slug)
  useRecordView(slug)
  const [tab, setTab] = useState<DetailsTab>('description')
  usePageTitle(product.data?.title ?? 'Product')

  if (product.error instanceof ApiError && product.error.status === 404) return <NotFoundPage title="This product was not found" />
  if (product.error) return <ErrorBox error={product.error} onRetry={() => void product.refetch()} />
  if (!product.data) return <p role="status">Loading…</p>

  const data = product.data
  const showGuide = () => {
    setTab('guide')
    document.getElementById('details')?.scrollIntoView?.({ behavior: 'smooth' })
  }

  return (
    <div className="mx-auto max-w-245">
      <Breadcrumb product={data} />
      <div className="grid gap-8 lg:grid-cols-[1fr_21rem] lg:items-start">
        <div className="flex flex-col gap-8">
          <div className="flex gap-5">
            <Cover cover={data.cover} className="h-48 w-34 shrink-0 sm:h-56 sm:w-40" />
            <div className="flex flex-col gap-2">
              <h1 className="text-xl font-extrabold sm:text-[26px]/[32.5px]">{data.title}</h1>
              <p className="text-sm text-soft">{data.edition} edition</p>
            </div>
          </div>
          <Facts product={data} onShowGuide={showGuide} />
        </div>
        <div className="lg:sticky lg:top-5">
          {offers.error ? <ErrorBox error={offers.error} onRetry={() => void offers.refetch()} /> : <OfferBox offers={offers.data} />}
        </div>
      </div>

      <div className="mt-10 flex flex-col gap-10">
        <OfferLists offers={offers.data} />
        <AlsoViewed products={data.also_viewed} />
        <ProductDetailsSection product={data} tab={tab} onTab={setTab} />
        <SystemRequirements requirements={data.system_requirements} />
        <OtherDetails product={data} />
      </div>
    </div>
  )
}
