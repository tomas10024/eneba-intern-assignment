import { screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { beforeEach, expect, test } from 'vitest'
import { fakeServer, openPage, problem } from '../../test/fakeServer'
import { clearCart, getCart } from '../cart/cartStorage'
import type { FilterGroup, ProductCardData } from './products'

const card = (slug: string, title: string, offerId: number): ProductCardData => ({
  slug,
  title,
  platform: 'Steam',
  region: { name: 'Europe', is_usable: true },
  cover: { title, color: '#112233', pattern: 'dots' },
  offer: { id: offerId, seller: 'Anna', price_cents: 1000, old_price_cents: 2000 },
})

const result = (changes = {}) =>
  Response.json({ products: [card('game', 'Game EUROPE', 4), card('other', 'Other EUROPE', 5)], total: 2, page: 1, last_page: 1, ...changes })

const options = (names: string[], count = 3) => names.map((name, index) => ({ value: name.toLowerCase(), name, count: index === 0 ? 0 : count }))
const groups: FilterGroup[] = [
  { key: 'type', title: 'Product type', options: options(['Software', 'Game', 'DLC']) },
  { key: 'platform', title: 'Platforms', options: options(['Origin', 'Steam', 'GOG', 'PSN', 'Xbox', 'EA', 'Ubisoft', 'Rockstar', 'Nintendo', 'Battle']) },
  { key: 'genre', title: 'Genres', options: options(['Puzzle', 'Action']) },
  { key: 'region', title: 'Regions', options: options(['Asia', 'Europe']) },
]

let server: ReturnType<typeof fakeServer>

beforeEach(() => {
  clearCart()
  server = fakeServer({
    'GET /user': () => Response.json(null, { status: 401 }),
    'GET /products': () => result(),
    'GET /filters': () => Response.json({ groups }),
  })
})

const answerEverything = () => {
  for (const query of ['platform=steam', 'sort=price_asc', 'price_from=5', 'type=game&platform=steam', 'page=2']) {
    server.answers[`GET /products?${query}`] = () => result()
    server.answers[`GET /filters?${query.replace(/&?(sort|page)=[^&]*/, '')}`.replace(/\?$/, '')] = () => Response.json({ groups })
  }
}

test('the store shows products with counts, adds to the cart and links to the product', async () => {
  openPage('/store')

  expect(await screen.findByText('Results found: 2')).toBeInTheDocument()
  expect(screen.getByRole('link', { name: 'Game EUROPE' })).toHaveAttribute('href', '/products/game')
  expect(screen.getAllByText('-50%')).toHaveLength(2)
  expect(await screen.findByRole('checkbox', { name: 'Steam, 3 products' })).not.toBeChecked()

  await userEvent.click(screen.getByRole('button', { name: 'Add to cart: Game EUROPE' }))
  expect(getCart()).toEqual([{ offerId: 4, quantity: 1 }])
  expect(screen.getByRole('link', { name: 'Cart, 1 product' })).toBeInTheDocument()
})

test('a filter goes into the address, shows a chip and can be cleared', async () => {
  answerEverything()
  const { router } = openPage('/store')

  await userEvent.click(await screen.findByRole('checkbox', { name: 'Steam, 3 products' }))
  await waitFor(() => expect(router.state.location.search).toBe('?platform=steam'))
  expect(server.to('GET', '/products?platform=steam')).toHaveLength(1)
  expect(server.to('GET', '/filters?platform=steam')).toHaveLength(1)

  await userEvent.click(await screen.findByRole('checkbox', { name: 'Game, 3 products' }))
  await waitFor(() => expect(router.state.location.search).toBe('?platform=steam&type=game'))
  expect(server.to('GET', '/products?type=game&platform=steam')).toHaveLength(1)

  await userEvent.click(screen.getByRole('button', { name: 'Remove filter: Game' }))
  await waitFor(() => expect(router.state.location.search).toBe('?platform=steam'))

  await userEvent.click(screen.getByRole('button', { name: 'Clear all' }))
  await waitFor(() => expect(router.state.location.search).toBe(''))
  expect(screen.queryByRole('list', { name: 'Chosen filters' })).not.toBeInTheDocument()
})

test('options without products are hidden, long groups show 8 and "N more"', async () => {
  openPage('/store')

  await screen.findByRole('checkbox', { name: 'Steam, 3 products' })
  expect(screen.queryByRole('checkbox', { name: /Software/ })).not.toBeInTheDocument()
  expect(screen.queryByRole('checkbox', { name: 'Battle, 3 products' })).not.toBeInTheDocument()

  await userEvent.click(screen.getByRole('button', { name: '1 more' }))
  expect(screen.getByRole('checkbox', { name: 'Battle, 3 products' })).toBeInTheDocument()
})

test('a chosen option stays visible with 0, so it can be switched off', async () => {
  server.answers['GET /products?type=software'] = () => result({ products: [], total: 0 })
  server.answers['GET /filters?type=software'] = () => Response.json({ groups })
  openPage('/store?type=software')

  expect(await screen.findByText('Nothing was found. Try fewer filters.')).toBeInTheDocument()
  expect(await screen.findByRole('checkbox', { name: 'Software, 0 products' })).toBeChecked()
})

test('sorting changes the products, not the counts', async () => {
  answerEverything()
  const { router } = openPage('/store')

  await userEvent.selectOptions(await screen.findByRole('combobox', { name: 'Sort by' }), 'Price: low to high')
  await waitFor(() => expect(router.state.location.search).toBe('?sort=price_asc'))
  expect(server.to('GET', '/products?sort=price_asc')).toHaveLength(1)
  expect(server.to('GET', '/filters')).toHaveLength(1)
})

test('"Biggest discount" is a sort, as "Show all" under Best deals needs', async () => {
  server.answers['GET /products?sort=discount'] = () => result()
  const { router } = openPage('/store')

  await userEvent.selectOptions(await screen.findByRole('combobox', { name: 'Sort by' }), 'Biggest discount')
  await waitFor(() => expect(router.state.location.search).toBe('?sort=discount'))
  expect(server.to('GET', '/products?sort=discount')).toHaveLength(1)
})

test('a price is applied with Enter, a wrong one is marked and not sent', async () => {
  answerEverything()
  const { router } = openPage('/store')
  const from = await screen.findByRole('textbox', { name: 'Minimum price' })

  await userEvent.type(from, 'abc{Enter}')
  expect(from).toHaveAttribute('aria-invalid', 'true')
  expect(router.state.location.search).toBe('')

  await userEvent.clear(from)
  await userEvent.type(from, '5{Enter}')
  await waitFor(() => expect(router.state.location.search).toBe('?price_from=5'))
  expect(await screen.findByRole('button', { name: 'Remove filter: From €5.00' })).toBeInTheDocument()
})

test('pages are numbered, keep the filters, and a new filter starts at page 1', async () => {
  answerEverything()
  server.answers['GET /products?platform=steam'] = () => result({ total: 60, last_page: 3 })
  server.answers['GET /products?page=2'] = () => result({ total: 60, page: 2, last_page: 3 })
  const { router } = openPage('/store?platform=steam')

  expect(await screen.findByRole('link', { name: 'Page 2' })).toHaveAttribute('href', '/store?platform=steam&page=2')
  expect(screen.getByRole('link', { name: 'Page 3' })).toBeInTheDocument()
  expect(screen.getByText('1')).toHaveAttribute('aria-current', 'page')

  await router.navigate('/store?page=2')
  // The page before had Steam chosen: wait until its filters are gone, or the click would switch Steam off.
  const steam = await screen.findByRole('checkbox', { name: 'Steam, 3 products' })
  await waitFor(() => expect(steam).not.toBeChecked())
  await userEvent.click(steam)
  await waitFor(() => expect(router.state.location.search).toBe('?platform=steam'))
})

test('on a phone, "Sort and filter" opens a drawer that Escape closes', async () => {
  answerEverything()
  const { router } = openPage('/store')
  const opener = await screen.findByRole('button', { name: /Sort and filter/ })

  await userEvent.click(opener)
  const drawer = screen.getByRole('dialog', { name: 'Sort and filter' })
  await userEvent.click(within(drawer).getByRole('radio', { name: 'Price: low to high' }))
  await waitFor(() => expect(router.state.location.search).toBe('?sort=price_asc'))

  await userEvent.keyboard('{Escape}')
  expect(screen.queryByRole('dialog')).not.toBeInTheDocument()
  expect(opener).toHaveFocus()
})

test('far pages get "Previous", the first and last page and gaps', async () => {
  server.answers['GET /products?page=5'] = () => result({ total: 240, page: 5, last_page: 10 })
  openPage('/store?page=5')

  expect(await screen.findByRole('link', { name: 'Previous' })).toHaveAttribute('href', '/store?page=4')
  expect(screen.getByRole('link', { name: 'Page 1' })).toHaveAttribute('href', '/store')
  expect(screen.getByRole('link', { name: 'Page 10' })).toHaveAttribute('href', '/store?page=10')
  expect(screen.getAllByText('…')).toHaveLength(2)
})

test('a page number that makes no sense opens page 1', async () => {
  openPage('/store?page=abc')
  await screen.findByRole('link', { name: 'Game EUROPE' })
  expect(server.to('GET', '/products')).toHaveLength(1)
})

test('a highest price can be set with a comma and removed again', async () => {
  server.answers['GET /products?price_to=7.5'] = () => result()
  server.answers['GET /filters?price_to=7.5'] = () => Response.json({ groups })
  const { router } = openPage('/store')

  await userEvent.type(await screen.findByRole('textbox', { name: 'Maximum price' }), '7,5{Enter}')
  await waitFor(() => expect(router.state.location.search).toBe('?price_to=7.5'))
  await userEvent.click(await screen.findByRole('button', { name: 'Remove filter: To €7.50' }))
  await waitFor(() => expect(router.state.location.search).toBe(''))
})

test('addresses the store does not know are dropped on the next change', async () => {
  answerEverything()
  const { router } = openPage('/store?utm_source=mail')
  await userEvent.click(await screen.findByRole('checkbox', { name: 'Steam, 3 products' }))
  await waitFor(() => expect(router.state.location.search).toBe('?platform=steam'))
})

test('a filter group can be folded', async () => {
  openPage('/store')
  const title = await screen.findByRole('button', { name: 'Platforms' })
  expect(title).toHaveAttribute('aria-expanded', 'true')

  await userEvent.click(title)
  expect(title).toHaveAttribute('aria-expanded', 'false')
  expect(screen.queryByRole('checkbox', { name: 'Steam, 3 products' })).not.toBeInTheDocument()
})

test('failed products can be tried again', async () => {
  server.answers['GET /products'] = () => problem(429, { message: 'Too many searches.' })
  openPage('/store')
  await userEvent.click(await screen.findByRole('button', { name: 'Try again' }))
  server.answers['GET /products'] = () => result()
  await userEvent.click(await screen.findByRole('button', { name: 'Try again' }))
  expect(await screen.findByRole('link', { name: 'Game EUROPE' })).toBeInTheDocument()
})

test('failed filters can be tried again', async () => {
  server.answers['GET /filters'] = () => problem(429, { message: 'Too many searches.' })
  openPage('/store')
  expect(await screen.findByText('Too many searches.')).toBeInTheDocument()
  server.answers['GET /filters'] = () => Response.json({ groups })
  await userEvent.click(screen.getByRole('button', { name: 'Try again' }))
  expect(await screen.findByRole('checkbox', { name: 'Steam, 3 products' })).toBeInTheDocument()
})

test('a stopped server shows one message, and "Try again" reloads products and filters', async () => {
  server.answers['GET /products'] = () => problem(429, { message: 'Too many searches.' })
  server.answers['GET /filters'] = () => problem(429, { message: 'Too many searches.' })
  openPage('/store')
  await waitFor(() => expect(server.to('GET', '/filters')).toHaveLength(1))
  expect(await screen.findAllByRole('alert')).toHaveLength(1)
  expect(screen.queryByText('Loading…')).not.toBeInTheDocument()

  server.answers['GET /products'] = () => result()
  server.answers['GET /filters'] = () => Response.json({ groups })
  await userEvent.click(screen.getByRole('button', { name: 'Try again' }))
  expect(await screen.findByRole('link', { name: 'Game EUROPE' })).toBeInTheDocument()
  expect(await screen.findByRole('checkbox', { name: 'Steam, 3 products' })).toBeInTheDocument()
})

test('a discount under 1% shows no old price', async () => {
  server.answers['GET /products'] = () =>
    Response.json({ products: [{ ...card('gift', 'Gift card', 4), offer: { id: 4, seller: 'Anna', price_cents: 1997, old_price_cents: 2000 } }], total: 1, page: 1, last_page: 1 })
  openPage('/store')
  await screen.findByRole('link', { name: 'Gift card' })
  expect(screen.queryByText('-0%')).not.toBeInTheDocument()
  expect(screen.queryByText('€20.00')).not.toBeInTheDocument()
})
