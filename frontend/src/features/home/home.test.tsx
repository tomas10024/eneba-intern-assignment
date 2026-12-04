import { screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { beforeEach, expect, test, vi } from 'vitest'
import { fakeServer, openPage, problem } from '../../test/fakeServer'
import { clearCart } from '../cart/cartStorage'
import type { ProductCardData } from '../catalogue/products'
import type { HomeBlock } from './useHome'

const card = (slug: string, title: string): ProductCardData => ({
  slug,
  title,
  platform: 'Steam',
  region: { name: 'Global', is_usable: true },
  cover: { title, color: '#112233', pattern: 'dots' },
  offer: { id: 1, seller: 'Anna', price_cents: 1000, old_price_cents: 2000 },
})

const block = (type: HomeBlock['type'], title: string, showAll: string | null = null): HomeBlock => ({
  type,
  title,
  address: `/home/${type.replace('_', '-')}`,
  show_all: showAll,
})

const layout = [
  block('banners', 'Featured'),
  block('shortcuts', 'Shop by type and platform'),
  block('recently_viewed', 'Recently viewed'),
  block('recommended', 'Recommended for you', '/store'),
  block('bestsellers', 'Top games', '/store?type=game'),
  block('deals', 'Best deals', '/store?sort=discount'),
  block('categories', 'Categories'),
]

const items = (list: unknown[]) => () => Response.json({ items: list })
const categories = Array.from({ length: 8 }, (_, index) => ({ slug: `genre-${index}`, name: `Genre ${index}`, count: 10 - index, link: `/store?genre=genre-${index}` }))

let server: ReturnType<typeof fakeServer>

beforeEach(() => {
  clearCart()
  server = fakeServer({
    'GET /user': () => Response.json(null, { status: 401 }),
    'GET /home/layout': () => Response.json({ blocks: layout }),
    'GET /home/banners': items([{ title: 'Better together', subtitle: 'Games for two', link: '/store?genre=co-op', cover: { color: '#a23b72', pattern: 'rings' } }]),
    'GET /home/shortcuts': items([{ key: 'type:game', name: 'Games', link: '/store?type=game' }, { key: 'platform:steam', name: 'Steam', link: '/store?platform=steam' }]),
    'GET /home/recently-viewed': items([]),
    'GET /home/recommended': items([card('hades', 'Hades Steam')]),
    'GET /home/bestsellers': items([card('elden-ring', 'Elden Ring Steam'), card('cyberpunk', 'Cyberpunk Steam')]),
    'GET /home/deals': items([card('stardew', 'Stardew Valley Steam')]),
    'GET /home/categories': items(categories),
  })
})

test('the blocks come in the order and with the titles the server gives', async () => {
  openPage('/')

  await screen.findByRole('link', { name: 'Elden Ring Steam' })
  const titles = screen.getAllByRole('heading', { level: 2 }).map((heading) => heading.textContent)
  expect(titles).toEqual(['Featured', 'Shop by type and platform', 'Recommended for you', 'Top games', 'Best deals', 'Categories'])

  expect(screen.getByRole('link', { name: /Better together/ })).toHaveAttribute('href', '/store?genre=co-op')
  expect(screen.getByRole('link', { name: 'Steam' })).toHaveAttribute('href', '/store?platform=steam')
  expect(screen.getByRole('link', { name: 'Show all: Best deals' })).toHaveAttribute('href', '/store?sort=discount')
  expect(screen.getByRole('link', { name: 'Show all: Top games' })).toHaveAttribute('href', '/store?type=game')
  // Cards in a titled block have a lower heading.
  expect(screen.getByRole('heading', { level: 3, name: 'Hades Steam' })).toBeInTheDocument()
})

test('recently viewed shows only when there is something', async () => {
  openPage('/')
  await screen.findByRole('link', { name: 'Elden Ring Steam' })
  expect(screen.queryByRole('heading', { name: 'Recently viewed' })).not.toBeInTheDocument()
})

test('recently viewed lists the products the visitor opened', async () => {
  server.answers['GET /home/recently-viewed'] = items([card('hollow-knight', 'Hollow Knight Steam')])
  openPage('/')

  const row = await screen.findByRole('list', { name: 'Recently viewed' })
  expect(within(row).getByRole('link', { name: 'Hollow Knight Steam' })).toHaveAttribute('href', '/products/hollow-knight')
})

test('one block failing does not stop the others, and it can be tried again', async () => {
  let fails = true
  server.answers['GET /home/deals'] = () => (fails ? problem(500, {}) : items([card('stardew', 'Stardew Valley Steam')])())
  openPage('/')

  await screen.findByRole('link', { name: 'Elden Ring Steam' })
  const deals = screen.getByRole('heading', { name: 'Best deals' }).closest('section') as HTMLElement
  expect(await within(deals).findByText('The server cannot be reached. Please try again.', {}, { timeout: 5000 })).toBeInTheDocument()

  fails = false
  await userEvent.click(within(deals).getByRole('button', { name: 'Try again' }))
  expect(await within(deals).findByRole('link', { name: 'Stardew Valley Steam' })).toBeInTheDocument()
})

test('each block shows that it is loading', async () => {
  server.answers['GET /home/bestsellers'] = () => new Promise(() => {})
  openPage('/')

  expect(await screen.findByRole('status', { name: 'Loading Top games' })).toBeInTheDocument()
})

test('a block type the page does not know is skipped', async () => {
  server.answers['GET /home/layout'] = () => Response.json({ blocks: [{ type: 'quiz', title: 'Quiz', address: '/home/quiz', show_all: null }, ...layout] })
  openPage('/')

  await screen.findByRole('link', { name: 'Elden Ring Steam' })
  expect(screen.queryByRole('heading', { name: 'Quiz' })).not.toBeInTheDocument()
})

test('categories show 6 tiles with counts, then "Load more"', async () => {
  openPage('/')

  expect(await screen.findByRole('link', { name: 'Genre 0, 10 products' })).toHaveAttribute('href', '/store?genre=genre-0')
  expect(screen.queryByRole('link', { name: /Genre 6/ })).not.toBeInTheDocument()

  await userEvent.click(screen.getByRole('button', { name: 'Load more' }))
  expect(screen.getByRole('link', { name: 'Genre 7, 3 products' })).toBeInTheDocument()
  expect(screen.queryByRole('button', { name: 'Load more' })).not.toBeInTheDocument()
})

test('the layout failing shows an error with "Try again"', async () => {
  server.answers['GET /home/layout'] = () => problem(404, { message: 'This was not found.' })
  openPage('/')

  expect(await screen.findByText('This was not found.')).toBeInTheDocument()
  expect(screen.getByRole('button', { name: 'Try again' })).toBeInTheDocument()
})

test('every request carries the same guest ID', async () => {
  openPage('/')
  await screen.findByRole('link', { name: 'Elden Ring Steam' })

  const ids = vi.mocked(fetch).mock.calls.map(([, options]) => (options as RequestInit & { headers: Record<string, string> }).headers['X-Guest-Id'])
  expect(new Set(ids).size).toBe(1)
  expect(ids[0]).toMatch(/^[0-9a-f-]{36}$/)
})

test('opening a product records the view', async () => {
  server.answers['GET /products/hades'] = () => problem(404, { message: 'This was not found.' })
  server.answers['GET /products/hades/offers'] = () => problem(404, { message: 'This was not found.' })
  server.answers['POST /products/hades/views'] = () => new Response(null, { status: 204 })
  openPage('/products/hades')

  await waitFor(() => expect(server.to('POST', '/products/hades/views')).toHaveLength(1))
})

test('the layout can be tried again after failing', async () => {
  server.answers['GET /home/layout'] = () => problem(429, { message: 'Too Many Attempts.' })
  openPage('/')
  await screen.findByText('Too Many Attempts.')

  server.answers['GET /home/layout'] = () => Response.json({ blocks: layout })
  await userEvent.click(screen.getByRole('button', { name: 'Try again' }))
  expect(await screen.findByRole('link', { name: 'Elden Ring Steam' })).toBeInTheDocument()
})

test('every product type and platform shortcut has an icon', async () => {
  const shortcuts = ['type:game', 'type:dlc', 'type:gift_card', 'platform:xbox', 'platform:playstation', 'platform:nintendo', 'platform:gog']
  server.answers['GET /home/shortcuts'] = items(shortcuts.map((key) => ({ key, name: key, link: '/store' })))
  openPage('/')

  for (const key of shortcuts) {
    expect((await screen.findByRole('link', { name: key })).querySelector('svg')).not.toBeNull()
  }
})

test('on a phone a row shows only its first 5 cards', async () => {
  server.answers['GET /home/bestsellers'] = items([1, 2, 3, 4, 5, 6].map((index) => card(`game-${index}`, `Game ${index}`)))
  openPage('/')

  const sixth = (await screen.findByRole('link', { name: 'Game 6' })).closest('li')
  expect(sixth).toHaveClass('max-sm:hidden')
  expect(screen.getByRole('link', { name: 'Game 5' }).closest('li')).not.toHaveClass('max-sm:hidden')
})
