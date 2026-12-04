import { useState } from 'react'
import { Link } from 'react-router'
import { secondButton } from '../../components/buttons'
import { ErrorBox } from '../../components/ErrorBox'
import { GamepadIcon, GiftIcon, MonitorIcon, PuzzleIcon, TagIcon } from '../../components/icons'
import { Slider } from '../../components/Slider'
import { Cover } from '../catalogue/Cover'
import { ProductCard } from '../catalogue/ProductCard'
import type { ProductCardData } from '../catalogue/products'
import { type Banner, type BlockType, type Category, type HomeBlock, type Shortcut, useBlockItems } from './useHome'

/** Blocks without a visible title: they speak for themselves, like on Eneba. */
const UNTITLED: BlockType[] = ['banners', 'shortcuts']
const PRODUCT_ROWS: BlockType[] = ['recently_viewed', 'recommended', 'bestsellers', 'deals', 'gift_cards']

/** Every second section has the darker background, across the whole width. */
const band = 'bg-section [box-shadow:0_0_0_100vmax_var(--color-section)] [clip-path:inset(0_-100vmax)]'

/** One block: its own request, its own loading and error states (plan, scope 3). Unknown types are skipped. */
export function HomeSection({ block, isBand }: { block: HomeBlock; isBand: boolean }) {
  const items = useBlockItems(block)
  const id = `home-${block.type}`
  const isKnown = PRODUCT_ROWS.includes(block.type) || ['banners', 'shortcuts', 'categories'].includes(block.type)

  // Recently viewed appears only after a product was opened.
  if (!isKnown || (block.type === 'recently_viewed' && items.data?.items.length === 0)) return null

  return (
    <section aria-labelledby={id} className={`py-8 ${isBand ? band : ''}`}>
      <h2 id={id} className={UNTITLED.includes(block.type) ? 'sr-only' : 'mb-5 text-2xl font-extrabold md:text-title'}>
        {block.title}
      </h2>
      {items.error && !items.data && <ErrorBox error={items.error} onRetry={() => void items.refetch()} />}
      {!items.data && !items.error && <Placeholder type={block.type} title={block.title} />}
      {items.data && <Items block={block} items={items.data.items} />}
      {block.show_all && items.data && items.data.items.length > 0 && (
        <div className="mt-6 flex justify-center">
          <Link to={block.show_all} className={`${secondButton} w-full max-w-50`} aria-label={`Show all: ${block.title}`}>
            Show all
          </Link>
        </div>
      )}
    </section>
  )
}

/** The block's type says what its items are. */
function Items({ block, items }: { block: HomeBlock; items: unknown[] }) {
  switch (block.type) {
    case 'banners':
      return <BannerStrip banners={items as Banner[]} />
    case 'shortcuts':
      return <ShortcutRow shortcuts={items as Shortcut[]} title={block.title} />
    case 'categories':
      return <CategoryTiles categories={items as Category[]} />
    default:
      return <ProductRow products={items as ProductCardData[]} title={block.title} />
  }
}

function Placeholder({ type, title }: { type: BlockType; title: string }) {
  const height = type === 'banners' ? 'h-56 md:h-75' : type === 'shortcuts' ? 'h-24' : type === 'categories' ? 'h-32' : 'h-115 max-sm:h-40'
  return <div role="status" aria-label={`Loading ${title}`} className={`${height} animate-pulse bg-white/5`} />
}

const PHONE_CARDS = 5

function ProductRow({ products, title }: { products: ProductCardData[]; title: string }) {
  return (
    <Slider label={title}>
      {products.map((product, index) => (
        // A phone shows the first cards one under another, like Eneba.
        <li key={product.slug} className={`flex w-56 shrink-0 snap-start max-sm:w-full [&>article]:flex-1 ${index >= PHONE_CARDS ? 'max-sm:hidden' : ''}`}>
          <ProductCard product={product} Heading="h3" />
        </li>
      ))}
    </Slider>
  )
}

function BannerStrip({ banners }: { banners: Banner[] }) {
  return (
    <Slider label="Featured" className="max-sm:flex-row max-sm:overflow-x-auto">
      {banners.map((banner) => (
        <li key={banner.link + banner.title} className="w-[85%] shrink-0 snap-start md:w-[66%]">
          <Link to={banner.link} className="group/banner relative block h-56 overflow-hidden md:h-75">
            <div className="absolute inset-0 transition-transform duration-300 group-hover/banner:scale-105">
              <Cover cover={{ ...banner.cover, title: '' }} className="size-full" />
            </div>
            <div className="absolute inset-0 flex flex-col justify-end gap-2 p-5 md:p-10">
              <h3 className="text-xl font-extrabold md:text-4xl">{banner.title}</h3>
              {banner.subtitle && <p className="font-semibold text-soft md:text-lg">{banner.subtitle}</p>}
              <span className="mt-2 w-fit bg-action px-5 py-2.5 text-button font-extrabold text-black" aria-hidden="true">
                Shop now
              </span>
            </div>
          </Link>
        </li>
      ))}
    </Slider>
  )
}

function ShortcutIcon({ shortcutKey }: { shortcutKey: string }) {
  const className = 'size-8'
  if (shortcutKey === 'type:game') return <GamepadIcon className={className} />
  if (shortcutKey === 'type:dlc') return <PuzzleIcon className={className} />
  if (shortcutKey === 'type:gift_card') return <GiftIcon className={className} />
  // Own icons, not the stores' logos (decision 82): consoles get a gamepad, computer stores a screen.
  if (['platform:xbox', 'platform:playstation', 'platform:nintendo'].includes(shortcutKey)) return <GamepadIcon className={className} />
  return <MonitorIcon className={className} />
}

function ShortcutRow({ shortcuts, title }: { shortcuts: Shortcut[]; title: string }) {
  return (
    <Slider label={title} className="max-sm:flex-row max-sm:overflow-x-auto">
      {shortcuts.map((shortcut) => (
        <li key={shortcut.key} className="w-28 shrink-0 snap-start">
          <Link to={shortcut.link} className="flex flex-col items-center gap-2 p-2 text-center text-sm font-semibold transition-colors duration-150 hover:text-action">
            <ShortcutIcon shortcutKey={shortcut.key} />
            {shortcut.name}
          </Link>
        </li>
      ))}
    </Slider>
  )
}

const CATEGORIES_AT_ONCE = 6

function CategoryTiles({ categories }: { categories: Category[] }) {
  const [shown, setShown] = useState(CATEGORIES_AT_ONCE)

  return (
    <>
      <ul className="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-6">
        {categories.slice(0, shown).map((category) => (
          <li key={category.slug}>
            <Link to={category.link} className="flex h-32 flex-col items-center justify-center gap-2 bg-panel p-3 text-center transition-colors duration-150 hover:bg-panel-strong"
              aria-label={`${category.name}, ${category.count} ${category.count === 1 ? 'product' : 'products'}`}>
              <span className="text-sm font-extrabold">{category.count}</span>
              <TagIcon className="size-7" />
              <span className="font-extrabold">{category.name}</span>
            </Link>
          </li>
        ))}
      </ul>
      {shown < categories.length && (
        <div className="mt-6 flex justify-center">
          <button type="button" onClick={() => setShown((count) => count + CATEGORIES_AT_ONCE)} className={`${secondButton} w-full max-w-50`}>
            Load more
          </button>
        </div>
      )}
    </>
  )
}
