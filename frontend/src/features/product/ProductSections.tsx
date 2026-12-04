import { useState } from 'react'
import { Link } from 'react-router'
import { Drawer } from '../../components/Drawer'
import { GlobeIcon, KeyIcon, MonitorIcon, RefundIcon } from '../../components/icons'
import { discountOf, formatPrice, hasDiscount } from '../../lib/money'
import type { ProductDetails, ProductOffers } from '../catalogue/products'
import { ProductCard } from '../catalogue/ProductCard'
import { BuyButtons } from './BuyButtons'
import { OfferRow } from './OfferRow'
import { moreOffers } from './offers'

const TYPE_NAMES = { game: 'Games', dlc: 'DLC', gift_card: 'Gift cards' } as const

const blockTitle = 'mb-4 text-lg/[22.5px] font-extrabold'
const textLink = 'cursor-pointer text-xs font-extrabold text-action hover:underline'

export function Breadcrumb({ product }: { product: ProductDetails }) {
  const type = TYPE_NAMES[product.type]

  return (
    <nav aria-label="Breadcrumb" className="mb-5 text-xs font-semibold text-soft">
      <ol className="flex flex-wrap gap-x-2">
        {[
          ['/', 'Ameba'],
          ['/store', 'Store'],
          [`/store?type=${product.type}`, type],
          [`/store?platform=${product.platform.slug}&type=${product.type}`, `${product.platform.name} ${type}`],
        ].map(([to, name]) => (
          <li key={to} className="after:ml-2 after:content-['/']">
            <Link to={to} className="hover:text-text">
              {name}
            </Link>
          </li>
        ))}
        <li aria-current="page" className="text-text">
          {product.title}
        </li>
      </ol>
    </nav>
  )
}

/** The box at the top right: the featured offer, or "Sold out". */
export function OfferBox({ offers }: { offers: ProductOffers | undefined }) {
  if (!offers) return <div className="h-56 bg-panel" aria-busy="true" />

  const featured = offers.featured
  if (!featured) {
    return (
      <section aria-label="Featured offer" className="bg-panel p-5">
        <p className="text-xl font-extrabold">Sold out</p>
        <p className="mt-2 text-sm text-soft">No seller has a key right now. Please look again later.</p>
      </section>
    )
  }

  const more = moreOffers(offers)

  return (
    <section aria-label="Featured offer" className="flex flex-col gap-3 bg-panel p-5">
      <span className="text-label font-extrabold tracking-wide uppercase">Featured offer</span>
      <div>
        {hasDiscount(featured) && (
          <p className="text-xs font-extrabold">
            <s className="text-soft">{formatPrice(featured.old_price_cents!)}</s> <span className="text-discount">-{discountOf(featured)}%</span>
          </p>
        )}
        <p className="text-offer-price/7 font-extrabold">{formatPrice(featured.price_cents)}</p>
        <p className="mt-1 text-xs text-soft">Sold by {featured.seller.name}</p>
      </div>
      <BuyButtons offerId={featured.id} seller={featured.seller.name} wide />
      {more && (
        <a href="#offers" className="text-center text-sm font-extrabold hover:text-action">
          +{more.count} {more.count === 1 ? 'offer' : 'offers'} from {formatPrice(more.fromCents)}
        </a>
      )}
    </section>
  )
}

export function Facts({ product, onShowGuide }: { product: ProductDetails; onShowGuide: () => void }) {
  const [isRegionOpen, setRegionOpen] = useState(false)
  const { region, platform } = product

  return (
    <section aria-label="About this product" className="flex flex-col gap-5">
      <ul className="grid gap-5 sm:grid-cols-2">
        <Fact icon={<GlobeIcon />} title={<span className={region.is_usable ? 'text-region' : 'text-warning'}>{region.name}</span>}>
          {region.is_usable ? 'Can be activated in Lithuania' : 'Cannot be activated in Lithuania'}
          <button type="button" className={textLink} onClick={() => setRegionOpen(true)}>
            Check region restrictions
          </button>
        </Fact>
        <Fact icon={<MonitorIcon />} title={platform.name}>
          Activate/redeem on {platform.name}
          <button type="button" className={textLink} onClick={onShowGuide}>
            Check activation guide
          </button>
        </Fact>
        <Fact icon={<KeyIcon />} title="Digital key">
          This is a digital edition of the product (key)
          <span className="text-xs font-extrabold text-region">Instant delivery</span>
        </Fact>
        <Fact icon={<RefundIcon />} title="Refund if not delivered">
          If a key cannot be delivered, the payment is returned automatically.
        </Fact>
      </ul>

      {platform.works_on.length > 0 && (
        <div className="flex flex-wrap items-center gap-2 text-sm">
          <span className="font-extrabold">Works on:</span>
          {platform.works_on.map((system) => (
            <span key={system} className="rounded-full border border-region px-3 py-1 text-xs font-extrabold">
              {system}
            </span>
          ))}
        </div>
      )}
      {platform.notice && (
        <p className="bg-section p-4 text-sm">
          <strong className="font-extrabold">Important notice: </strong>
          {platform.notice}
        </p>
      )}

      <Drawer title="Region restrictions" placement="center" isOpen={isRegionOpen} onClose={() => setRegionOpen(false)}>
        <p className="mb-3 text-sm">
          {region.name}: can be activated in {region.countries.length} {region.countries.length === 1 ? 'country' : 'countries'}.
        </p>
        <ul className="columns-2 text-sm text-soft">
          {region.countries.map((country) => (
            <li key={country} className={country === 'Lithuania' ? 'font-extrabold text-region' : ''}>
              {country}
            </li>
          ))}
        </ul>
      </Drawer>
    </section>
  )
}

function Fact({ icon, title, children }: { icon: React.ReactNode; title: React.ReactNode; children: React.ReactNode }) {
  return (
    <li className="flex gap-3">
      <span className="mt-0.5 text-region">{icon}</span>
      <div className="flex flex-col items-start gap-0.5 text-sm">
        <strong className="font-extrabold">{title}</strong>
        <span className="flex flex-col items-start gap-0.5 text-soft">{children}</span>
      </div>
    </li>
  )
}

const SHOWN_OFFERS = 3

/** "Recommended offers" and "N other offers", 3 shown and the rest behind "Load more offers". */
export function OfferLists({ offers }: { offers: ProductOffers | undefined }) {
  const [showAll, setShowAll] = useState(false)
  if (!offers?.featured) return null

  const others = showAll ? offers.others : offers.others.slice(0, SHOWN_OFFERS)
  const hidden = offers.others.length - others.length

  return (
    <div id="offers" className="flex scroll-mt-5 flex-col gap-8">
      <section>
        <h2 className={blockTitle}>Recommended offers</h2>
        <ul className="flex flex-col gap-2.5">
          <OfferRow offer={offers.featured} label="featured" />
          {offers.top_rated && <OfferRow offer={offers.top_rated} />}
        </ul>
      </section>
      {offers.others.length > 0 && (
        <section>
          <h2 className={blockTitle}>
            {offers.others.length} other {offers.others.length === 1 ? 'offer' : 'offers'}
          </h2>
          <ul className="flex flex-col gap-2.5">
            {others.map((offer) => (
              <OfferRow key={offer.id} offer={offer} />
            ))}
          </ul>
          {hidden > 0 && (
            <button type="button" onClick={() => setShowAll(true)} className="mt-4 w-full cursor-pointer border border-text py-2.5 text-button font-extrabold hover:opacity-80">
              Load {hidden} more {hidden === 1 ? 'offer' : 'offers'}
            </button>
          )}
        </section>
      )}
    </div>
  )
}

const ALSO_VIEWED_FIRST = 4

export function AlsoViewed({ products }: { products: ProductDetails['also_viewed'] }) {
  const [showAll, setShowAll] = useState(false)
  if (products.length === 0) return null

  return (
    <section>
      <h2 className={blockTitle}>Gamers also viewed</h2>
      <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        {(showAll ? products : products.slice(0, ALSO_VIEWED_FIRST)).map((product) => (
          <ProductCard key={product.slug} product={product} Heading="h3" />
        ))}
      </div>
      {!showAll && products.length > ALSO_VIEWED_FIRST && (
        <button type="button" onClick={() => setShowAll(true)} className="mt-4 w-full cursor-pointer border border-text py-2.5 text-button font-extrabold hover:opacity-80">
          Load more
        </button>
      )}
    </section>
  )
}

export type DetailsTab = 'description' | 'guide'

export function ProductDetailsSection({ product, tab, onTab }: { product: ProductDetails; tab: DetailsTab; onTab: (tab: DetailsTab) => void }) {
  const tabs: [DetailsTab, string][] = [['description', 'Description'], ['guide', 'Activation guide']]

  return (
    <section id="details" className="scroll-mt-5">
      <h2 className={blockTitle}>Product details</h2>
      {product.genres.length > 0 && (
        <ul aria-label="Genres" className="mb-5 flex flex-wrap gap-2">
          {product.genres.map((genre) => (
            <li key={genre.slug}>
              <Link to={`/store?genre=${genre.slug}`} className="block rounded-full bg-card px-3.5 py-1.5 text-xs font-extrabold hover:text-action">
                {genre.name}
              </Link>
            </li>
          ))}
        </ul>
      )}
      <div role="tablist" aria-label="Product details" className="flex gap-6 border-b border-white/15">
        {tabs.map(([key, name]) => (
          <button key={key} type="button" role="tab" id={`tab-${key}`} aria-selected={tab === key} aria-controls={`panel-${key}`}
            onClick={() => onTab(key)}
            className={`-mb-px cursor-pointer border-b-2 pb-2.5 font-extrabold ${tab === key ? 'border-action' : 'border-transparent text-soft'}`}>
            {name}
          </button>
        ))}
      </div>
      <div role="tabpanel" id={`panel-${tab}`} aria-labelledby={`tab-${tab}`} className="pt-5">
        {tab === 'description' ? (
          <>
            <h3 className="mb-2 font-extrabold">{product.title}</h3>
            {product.rating && (
              <p className="mb-3 text-sm">
                <span className="text-xl font-extrabold">{product.rating.average.toFixed(2)}</span> / 5 from {product.rating.count} ratings
              </p>
            )}
            <p className="max-w-prose text-soft">{product.description}</p>
          </>
        ) : (
          <ol className="flex max-w-prose list-decimal flex-col gap-2 pl-5 text-soft">
            {product.platform.activation_steps.map((step) => (
              <li key={step}>{step}</li>
            ))}
          </ol>
        )}
      </div>
    </section>
  )
}

const REQUIREMENT_ROWS = [
  ['system', 'System requirements'],
  ['processor', 'Processor'],
  ['memory', 'Memory'],
  ['graphics', 'Graphics'],
  ['storage', 'Storage'],
] as const

export function SystemRequirements({ requirements }: { requirements: ProductDetails['system_requirements'] }) {
  if (!requirements) return null

  return (
    <section>
      <h2 className={blockTitle}>System requirements</h2>
      <p className="mb-4 inline-block border-b-2 border-action pb-1 text-sm font-extrabold">WINDOWS</p>
      <div className="grid gap-8 md:grid-cols-2">
        {([['minimum', 'Minimum system requirements'], ['recommended', 'Recommended system requirements']] as const).map(([level, title]) => (
          <div key={level}>
            <h3 className="mb-3 font-extrabold">{title}</h3>
            <DetailTable rows={REQUIREMENT_ROWS.map(([key, name]) => [name, requirements[level][key]])} />
          </div>
        ))}
      </div>
    </section>
  )
}

const longDate = new Intl.DateTimeFormat('en-US', { dateStyle: 'long', timeZone: 'UTC' })

export function OtherDetails({ product }: { product: ProductDetails }) {
  const rows: [string, React.ReactNode][] = []
  if (product.languages.length > 0) {
    rows.push(['Languages', <ul key="languages">{product.languages.map((language) => <li key={language}>{language}</li>)}</ul>])
  }
  // Gift cards have no real release date (see the seed data).
  if (product.type !== 'gift_card') rows.push(['Release date', longDate.format(new Date(product.released_on))])
  if (product.publisher) rows.push(['Publisher', product.publisher])
  if (product.developer) rows.push(['Developers', product.developer])
  if (rows.length === 0) return null

  return (
    <section>
      <h2 className={blockTitle}>Other details</h2>
      <DetailTable rows={rows} />
    </section>
  )
}

function DetailTable({ rows }: { rows: readonly (readonly [string, React.ReactNode])[] }) {
  return (
    <table className="w-full text-sm">
      <tbody>
        {rows.map(([name, value]) => (
          <tr key={name} className="border-b border-white/10 align-top">
            <th scope="row" className="w-2/5 py-2.5 pr-4 text-left font-semibold text-soft">
              {name}
            </th>
            <td className="py-2.5">{value}</td>
          </tr>
        ))}
      </tbody>
    </table>
  )
}
