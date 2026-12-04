import { screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { beforeEach, expect, test } from 'vitest'
import { fakeServer, openPage, problem } from '../../test/fakeServer'
import { clearCart, getCart, setQuantity } from '../cart/cartStorage'
import type { Offer, ProductDetails, ProductOffers } from '../catalogue/products'

const details = (changes: Partial<ProductDetails> = {}): ProductDetails => ({
  slug: 'elden-ring',
  title: 'Elden Ring (PC) Steam Key GLOBAL',
  type: 'game',
  edition: 'Standard',
  cover: { title: 'Elden Ring', color: '#112233', pattern: 'dots' },
  platform: { name: 'Steam', slug: 'steam', works_on: ['Windows'], activation_steps: ['Open Steam.', 'Type in the key.'], notice: 'Steam only.' },
  region: { name: 'Global', slug: 'global', is_usable: true, countries: ['Lithuania', 'Latvia'] },
  genres: [{ name: 'Role-playing', slug: 'rpg' }],
  description: 'A broken kingdom.',
  developer: 'FromSoftware',
  publisher: 'Bandai Namco Entertainment',
  released_on: '2022-02-25',
  languages: ['English', 'German'],
  system_requirements: {
    minimum: { system: 'Windows 10', processor: 'Core i5', memory: '12 GB RAM', graphics: 'GTX 1060', storage: '60 GB HDD' },
    recommended: { system: 'Windows 10', processor: 'Core i7', memory: '16 GB RAM', graphics: 'RTX 2070', storage: '60 GB SSD' },
  },
  rating: { average: 4.73, count: 3569 },
  also_viewed: [],
  ...changes,
})

const offer = (id: number, name: string, price: number, rating = 9.5, isVerified = false): Offer => ({
  id,
  price_cents: price,
  old_price_cents: 5999,
  seller: { name, rating, review_count: 100, is_verified: isVerified },
})

const offers = (changes: Partial<ProductOffers> = {}): ProductOffers => ({
  featured: offer(1, 'NorthLoot', 3008, 9.91, true),
  top_rated: offer(2, 'Polar Pixel', 3221, 9.87),
  others: [offer(3, 'Arcade Attic', 2732, 8.79), offer(4, 'Vault Nine', 2766, 9.33), offer(5, 'Joypad Junction', 2818, 9.48), offer(6, 'Softkeys', 2903, 8.2)],
  ...changes,
})

let server: ReturnType<typeof fakeServer>

beforeEach(() => {
  clearCart()
  server = fakeServer({
    'GET /user': () => Response.json(null, { status: 401 }),
    'GET /products/elden-ring': () => Response.json(details()),
    'GET /products/elden-ring/offers': () => Response.json(offers()),
    'POST /cart/validate': () => Response.json({ lines: [], total_cents: 0, can_be_bought: false }),
    'POST /products/elden-ring/views': () => new Response(null, { status: 204 }),
  })
})

test('the page shows the product, its facts and every detail', async () => {
  openPage('/products/elden-ring')

  expect(await screen.findByRole('heading', { level: 1, name: 'Elden Ring (PC) Steam Key GLOBAL' })).toBeInTheDocument()
  const breadcrumb = screen.getByRole('navigation', { name: 'Breadcrumb' })
  expect(within(breadcrumb).getByRole('link', { name: 'Steam Games' })).toHaveAttribute('href', '/store?platform=steam&type=game')
  expect(screen.getByText('Can be activated in Lithuania')).toBeInTheDocument()
  expect(screen.getByText('Windows')).toBeInTheDocument()
  expect(screen.getByText('Steam only.')).toBeInTheDocument()
  expect(screen.getByRole('link', { name: 'Role-playing' })).toHaveAttribute('href', '/store?genre=rpg')
  expect(screen.getByText('4.73')).toBeInTheDocument()
  expect(screen.getByRole('heading', { name: 'System requirements' })).toBeInTheDocument()
  expect(screen.getByText('RTX 2070')).toBeInTheDocument()
  expect(screen.getByRole('row', { name: 'Release date February 25, 2022' })).toBeInTheDocument()
  expect(screen.getByRole('row', { name: 'Publisher Bandai Namco Entertainment' })).toBeInTheDocument()
})

test('offers: featured from a verified seller, the best rated, then 3 others and "Load more"', async () => {
  openPage('/products/elden-ring')

  const box = await screen.findByRole('region', { name: 'Featured offer' })
  expect(await within(box).findByText('€30.08')).toBeInTheDocument()
  expect(within(box).getByRole('link', { name: '+5 offers from €27.32' })).toHaveAttribute('href', '#offers')

  const recommended = screen.getByRole('heading', { name: 'Recommended offers' }).parentElement as HTMLElement
  expect(within(recommended).getByText('Verified by Ameba')).toBeInTheDocument()
  expect(within(recommended).getByText('Superb rating', { exact: false })).toHaveTextContent('9.87 Superb rating')

  expect(screen.getByRole('heading', { name: '4 other offers' })).toBeInTheDocument()
  expect(screen.queryByText('Softkeys')).not.toBeInTheDocument()
  await userEvent.click(screen.getByRole('button', { name: 'Load 1 more offer' }))
  expect(screen.getByText('Softkeys')).toBeInTheDocument()
  expect(screen.getByText('Softkeys').nextElementSibling).toHaveTextContent('8.20 Very good rating, 100 reviews')
})

test('"Buy now" adds that seller\'s offer and opens the cart', async () => {
  const { router } = openPage('/products/elden-ring')

  await userEvent.click(await screen.findByRole('button', { name: 'Buy now from Vault Nine' }))
  expect(getCart()).toEqual([{ offerId: 4, quantity: 1 }])
  await waitFor(() => expect(router.state.location.pathname).toBe('/cart'))
})

test('the cart button adds without leaving and says when the limit is reached', async () => {
  setQuantity(1, 5)
  const { router } = openPage('/products/elden-ring')

  await userEvent.click(await screen.findByRole('button', { name: 'Add to cart from Polar Pixel' }))
  expect(getCart()).toEqual([{ offerId: 1, quantity: 5 }, { offerId: 2, quantity: 1 }])

  const [buyFeatured] = screen.getAllByRole('button', { name: 'Buy now from NorthLoot' })
  await userEvent.click(buyFeatured)
  expect(screen.getAllByText('At most 5 of one offer.')[0]).toBeInTheDocument()
  expect(router.state.location.pathname).toBe('/products/elden-ring')
})

test('a sold out product says so and shows no offers', async () => {
  server.answers['GET /products/elden-ring/offers'] = () => Response.json({ featured: null, top_rated: null, others: [] })
  openPage('/products/elden-ring')

  expect(await screen.findByText('Sold out')).toBeInTheDocument()
  expect(screen.queryByRole('heading', { name: 'Recommended offers' })).not.toBeInTheDocument()
})

test('a region the buyer cannot use is pink and lists its countries', async () => {
  server.answers['GET /products/elden-ring'] = () =>
    Response.json(details({ region: { name: 'United States', slug: 'us', is_usable: false, countries: ['United States'] } }))
  openPage('/products/elden-ring')

  expect(await screen.findByText('Cannot be activated in Lithuania')).toBeInTheDocument()
  await userEvent.click(screen.getByRole('button', { name: 'Check region restrictions' }))
  const dialog = screen.getByRole('dialog', { name: 'Region restrictions' })
  expect(within(dialog).getByText('United States: can be activated in 1 country.')).toBeInTheDocument()

  await userEvent.click(within(dialog).getByRole('button', { name: 'Close' }))
  expect(screen.queryByRole('dialog')).not.toBeInTheDocument()
})

test('"Check activation guide" opens the guide tab', async () => {
  openPage('/products/elden-ring')

  await userEvent.click(await screen.findByRole('button', { name: 'Check activation guide' }))
  expect(screen.getByRole('tab', { name: 'Activation guide' })).toHaveAttribute('aria-selected', 'true')
  expect(within(screen.getByRole('tabpanel')).getByText('Type in the key.')).toBeInTheDocument()
})

test('a gift card has no system requirements and no release date', async () => {
  server.answers['GET /products/elden-ring'] = () =>
    Response.json(details({ type: 'gift_card', system_requirements: null, languages: [], publisher: null, developer: null }))
  openPage('/products/elden-ring')

  expect(await screen.findByRole('heading', { level: 1 })).toBeInTheDocument()
  expect(screen.queryByRole('heading', { name: 'System requirements' })).not.toBeInTheDocument()
  expect(screen.queryByRole('heading', { name: 'Other details' })).not.toBeInTheDocument()
  expect(within(screen.getByRole('navigation', { name: 'Breadcrumb' })).getByRole('link', { name: 'Steam Gift cards' })).toBeInTheDocument()
})

test('an unknown product says it was not found', async () => {
  server.answers['GET /products/nope'] = () => problem(404, { message: 'This was not found.' })
  server.answers['GET /products/nope/offers'] = () => problem(404, { message: 'This was not found.' })
  openPage('/products/nope')

  expect(await screen.findByRole('heading', { name: 'This product was not found' })).toBeInTheDocument()
  expect(screen.getByRole('link', { name: 'Go to the store' })).toHaveAttribute('href', '/store')
})

test('"Gamers also viewed" shows 4 products, then "Load more"', async () => {
  const card = (index: number) => ({
    slug: `game-${index}`,
    title: `Game ${index}`,
    platform: 'Steam',
    region: { name: 'Global', is_usable: true },
    cover: { title: `Game ${index}`, color: '#112233', pattern: 'dots' },
    offer: { id: index, seller: 'Anna', price_cents: 1000, old_price_cents: null },
  })
  server.answers['GET /products/elden-ring'] = () => Response.json(details({ also_viewed: [1, 2, 3, 4, 5, 6].map(card) }))
  openPage('/products/elden-ring')

  const section = (await screen.findByRole('heading', { name: 'Gamers also viewed' })).parentElement as HTMLElement
  expect(within(section).getAllByRole('heading', { level: 3 })).toHaveLength(4)
  await userEvent.click(within(section).getByRole('button', { name: 'Load more' }))
  expect(within(section).getAllByRole('heading', { level: 3 })).toHaveLength(6)
  expect(within(section).queryByRole('button', { name: 'Load more' })).not.toBeInTheDocument()
})

test('the detail tabs switch with a click', async () => {
  openPage('/products/elden-ring')

  await userEvent.click(await screen.findByRole('tab', { name: 'Activation guide' }))
  expect(within(screen.getByRole('tabpanel')).getByText('Type in the key.')).toBeInTheDocument()
  await userEvent.click(screen.getByRole('tab', { name: 'Description' }))
  expect(within(screen.getByRole('tabpanel')).getByText('A broken kingdom.')).toBeInTheDocument()
})

test('failed offers can be tried again', async () => {
  server.answers['GET /products/elden-ring/offers'] = () => problem(429, { message: 'Too Many Attempts.' })
  openPage('/products/elden-ring')
  expect(await screen.findByRole('alert')).toHaveTextContent('Too Many Attempts')

  server.answers['GET /products/elden-ring/offers'] = () => Response.json(offers())
  await userEvent.click(screen.getByRole('button', { name: 'Try again' }))
  expect(await screen.findByRole('region', { name: 'Featured offer' })).toBeInTheDocument()
})
