import { act, screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { beforeEach, expect, test } from 'vitest'
import { fakeServer, openPage, problem } from '../../test/fakeServer'
import { clearCart } from '../cart/cartStorage'
import type { FilterGroup, ProductCardData } from '../catalogue/products'
import { resultsLink, type Suggestions } from './useSuggestions'

const card = (slug: string, title: string, price = 2732): ProductCardData => ({
  slug,
  title,
  platform: 'Steam',
  region: { name: 'Global', is_usable: true },
  cover: { title, color: '#112233', pattern: 'dots' },
  offer: { id: 1, seller: 'Anna', price_cents: price, old_price_cents: null },
})

const suggestions = (changes: Partial<Suggestions> = {}): Response =>
  Response.json({
    texts: ['Elden Ring', 'Elden Ring: Shadow of the Erdtree'],
    products: [card('elden-ring-steam', 'Elden Ring (PC) Steam Key GLOBAL'), card('elden-ring-xbox', 'Elden Ring XBOX LIVE Key GLOBAL', 2428)],
    total: 9,
    ...changes,
  })

const result = (products: ProductCardData[], total = products.length) => Response.json({ products, total, page: 1, last_page: 1 })
const groups: FilterGroup[] = [{ key: 'platform', title: 'Platforms', options: [{ value: 'steam', name: 'Steam', count: 3 }] }]

let server: ReturnType<typeof fakeServer>

beforeEach(() => {
  clearCart()
  server = fakeServer({
    'GET /user': () => Response.json(null, { status: 401 }),
    'GET /products': () => result([card('popular', 'Popular Game')]),
    'GET /filters': () => Response.json({ groups }),
    'GET /search/suggestions?q=elden': () => suggestions(),
    'GET /products?q=elden': () => result([card('elden-ring-steam', 'Elden Ring (PC) Steam Key GLOBAL')], 9),
    'GET /filters?q=elden': () => Response.json({ groups }),
  })
})

const box = () => screen.getByRole('combobox', { name: 'Search' })

test('typing shows text suggestions, products with prices and "Show all"', async () => {
  openPage('/store')
  await userEvent.type(box(), 'elden')

  const panel = await screen.findByRole('region', { name: 'Search suggestions' })
  const texts = await within(panel).findByRole('group', { name: 'Suggested searches' })
  expect(within(texts).getByRole('option', { name: 'Elden Ring' })).toHaveAttribute('href', '/store?q=Elden+Ring')
  expect(within(panel).getByRole('option', { name: /Elden Ring XBOX LIVE Key GLOBAL/ })).toHaveAttribute('href', '/products/elden-ring-xbox')
  expect(within(panel).getByText('€24.28')).toBeInTheDocument()
  expect(within(panel).getByRole('option', { name: 'Show all 9 results' })).toHaveAttribute('href', '/store?q=elden')

  // One request after typing stopped, not one per letter.
  expect(server.calls.filter((call) => call.path.startsWith('/search'))).toHaveLength(1)
})

test('one letter shows nothing and asks the server nothing', async () => {
  openPage('/store')
  await userEvent.type(box(), 'e')

  await new Promise((resolve) => setTimeout(resolve, 300))
  expect(screen.queryByRole('region', { name: 'Search suggestions' })).not.toBeInTheDocument()
  expect(server.calls.filter((call) => call.path.startsWith('/search'))).toHaveLength(0)
})

test('Enter opens the results page, which keeps the text and sorts by relevance', async () => {
  const { router } = openPage('/store?platform=steam')
  await userEvent.type(box(), 'elden{Enter}')

  // A new search starts without the old filters.
  await waitFor(() => expect(router.state.location.search).toBe('?q=elden'))
  expect(await screen.findByRole('heading', { level: 1, name: "Results for 'elden'" })).toBeInTheDocument()
  expect(box()).toHaveValue('elden')
  expect(screen.queryByRole('region', { name: 'Search suggestions' })).not.toBeInTheDocument()

  const sort = screen.getByRole('combobox', { name: 'Sort by' })
  expect(sort).toHaveValue('relevance')
  expect(within(sort).getAllByRole('option')[0]).toHaveTextContent('Relevance')
})

test('the store without a text has no "Relevance" sort', async () => {
  openPage('/store')

  const sort = await screen.findByRole('combobox', { name: 'Sort by' })
  expect(sort).toHaveValue('popular')
  expect(within(sort).queryByRole('option', { name: 'Relevance' })).not.toBeInTheDocument()
})

test('another sort keeps the text, and "popular" is kept in the address while searching', async () => {
  server.answers['GET /products?q=elden&sort=popular'] = () => result([])
  const { router } = openPage('/store?q=elden')

  await userEvent.selectOptions(await screen.findByRole('combobox', { name: 'Sort by' }), 'Most popular')
  await waitFor(() => expect(router.state.location.search).toBe('?q=elden&sort=popular'))
  expect(server.to('GET', '/products?q=elden&sort=popular')).toHaveLength(1)
})

test('a suggestion link opens its page and closes the suggestions', async () => {
  server.answers['GET /products/elden-ring-xbox'] = () => problem(404, { message: 'This was not found.' })
  server.answers['GET /products/elden-ring-xbox/offers'] = () => problem(404, { message: 'This was not found.' })
  const { router } = openPage('/store')
  await userEvent.type(box(), 'elden')

  await userEvent.click(await screen.findByRole('option', { name: /Elden Ring XBOX LIVE Key GLOBAL/ }))
  await waitFor(() => expect(router.state.location.pathname).toBe('/products/elden-ring-xbox'))
  expect(screen.queryByRole('region', { name: 'Search suggestions' })).not.toBeInTheDocument()
  expect(box()).toHaveValue('')
})

const highlighted = () => {
  const id = box().getAttribute('aria-activedescendant')
  return id ? document.getElementById(id) : null
}

test('Down and Up move a highlight while the cursor stays in the box, Enter opens it', async () => {
  server.answers['GET /products/elden-ring-steam'] = () => problem(404, { message: 'This was not found.' })
  server.answers['GET /products/elden-ring-steam/offers'] = () => problem(404, { message: 'This was not found.' })
  const { router } = openPage('/store')
  await userEvent.type(box(), 'elden')
  await screen.findByRole('option', { name: 'Show all 9 results' })

  await userEvent.keyboard('{ArrowDown}')
  expect(highlighted()).toHaveAccessibleName('Elden Ring')
  expect(screen.getByRole('option', { name: 'Elden Ring' })).toHaveAttribute('aria-selected', 'true')
  expect(box()).toHaveFocus()

  // Past the two text suggestions to the first product, and one back.
  await userEvent.keyboard('{ArrowDown}{ArrowDown}{ArrowDown}{ArrowUp}')
  expect(highlighted()).toHaveAccessibleName(/Elden Ring \(PC\) Steam Key GLOBAL/)

  await userEvent.keyboard('{Enter}')
  await waitFor(() => expect(router.state.location.pathname).toBe('/products/elden-ring-steam'))
  expect(screen.queryByRole('region', { name: 'Search suggestions' })).not.toBeInTheDocument()
})

test('Up from the box goes to "Show all", past the end the highlight leaves, and typing clears it', async () => {
  const { router } = openPage('/store')
  await userEvent.type(box(), 'elden')
  await screen.findByRole('option', { name: 'Show all 9 results' })

  await userEvent.keyboard('{ArrowUp}')
  expect(highlighted()).toHaveAccessibleName('Show all 9 results')
  await userEvent.keyboard('{ArrowDown}')
  expect(highlighted()).toBeNull()

  await userEvent.keyboard('{ArrowDown}')
  await userEvent.type(box(), ' ')
  expect(highlighted()).toBeNull()

  // Nothing highlighted: Enter searches the typed text.
  await userEvent.keyboard('{Backspace}{Enter}')
  await waitFor(() => expect(router.state.location.search).toBe('?q=elden'))
})

test('Down opens closed suggestions again', async () => {
  openPage('/store')
  await userEvent.type(box(), 'elden')
  await screen.findByRole('option', { name: 'Show all 9 results' })
  await userEvent.keyboard('{Escape}')

  await userEvent.keyboard('{ArrowDown}')
  expect(await screen.findByRole('listbox', { name: 'Suggestions' })).toBeInTheDocument()
  expect(box()).toHaveAttribute('aria-expanded', 'true')
})

test('Escape closes the suggestions and keeps the text', async () => {
  openPage('/store')
  await userEvent.type(box(), 'elden')
  await screen.findByRole('option', { name: 'Show all 9 results' })

  await userEvent.keyboard('{Escape}')
  expect(screen.queryByRole('region', { name: 'Search suggestions' })).not.toBeInTheDocument()
  expect(box()).toHaveValue('elden')
  expect(box()).toHaveFocus()
})

test('too many suggestions says to press Enter', async () => {
  server.answers['GET /search/suggestions?q=elden'] = () => problem(429, { message: 'Too many searches.' })
  openPage('/store')
  await userEvent.type(box(), 'elden')

  expect(await screen.findByText('Press Enter to see results')).toBeInTheDocument()
  // Refusals are not tried again.
  expect(server.calls.filter((call) => call.path.startsWith('/search'))).toHaveLength(1)
})

test('a text asked for again within 5 minutes comes from the browser', async () => {
  server.answers['GET /search/suggestions?q=elden+ring'] = () => suggestions()
  openPage('/store')
  await userEvent.type(box(), 'elden')
  await screen.findByRole('option', { name: 'Show all 9 results' })

  await userEvent.type(box(), ' ring')
  await waitFor(() => expect(server.calls.filter((call) => call.path === '/search/suggestions?q=elden+ring')).toHaveLength(1))
  await userEvent.type(box(), '{Backspace}{Backspace}{Backspace}{Backspace}{Backspace}')
  await new Promise((resolve) => setTimeout(resolve, 300))
  expect(server.calls.filter((call) => call.path === '/search/suggestions?q=elden')).toHaveLength(1)
})

test('nothing found offers popular products, loaded only when asked', async () => {
  server.answers['GET /products?q=zzz'] = () => result([])
  server.answers['GET /filters?q=zzz'] = () => Response.json({ groups })
  openPage('/store?q=zzz')

  expect(await screen.findByText("Nothing was found for 'zzz'")).toBeInTheDocument()
  expect(server.to('GET', '/products')).toHaveLength(0)

  await userEvent.click(screen.getByRole('button', { name: 'Show popular products' }))
  const popular = await screen.findByRole('region', { name: 'Popular products' })
  expect(within(popular).getByRole('link', { name: 'Popular Game' })).toBeInTheDocument()
})

test('too many searches on the results page shows the message', async () => {
  server.answers['GET /products?q=elden'] = () => problem(429, { message: 'Too many searches. Please wait a few seconds and try again.' })
  openPage('/store?q=elden')

  expect(await screen.findByText('Too many searches. Please wait a few seconds and try again.')).toBeInTheDocument()
})

test('on a phone the search icon opens the box', async () => {
  openPage('/store')
  const opener = screen.getByRole('button', { name: 'Search' })
  expect(opener).toHaveAttribute('aria-expanded', 'false')

  await userEvent.click(opener)
  expect(opener).toHaveAttribute('aria-expanded', 'true')
  expect(box()).toHaveFocus()
})

test('while the answer is on its way the box says it is searching', async () => {
  let answer!: (response: Response) => void
  server.answers['GET /search/suggestions?q=elden'] = () => new Promise((resolve) => (answer = resolve))
  openPage('/store')
  await userEvent.type(box(), 'elden')

  expect(await screen.findByText('Searching…')).toBeInTheDocument()
  await waitFor(() => expect(server.to('GET', '/search/suggestions?q=elden')).toHaveLength(1))
  await act(async () => answer(suggestions()))
  expect(await screen.findByRole('option', { name: 'Show all 9 results' })).toBeInTheDocument()
})

test('failed popular products can be tried again', async () => {
  server.answers['GET /products?q=zzz'] = () => result([])
  server.answers['GET /filters?q=zzz'] = () => Response.json({ groups })
  server.answers['GET /products'] = () => problem(429, { message: 'Too many searches.' })
  openPage('/store?q=zzz')
  await userEvent.click(await screen.findByRole('button', { name: 'Show popular products' }))

  server.answers['GET /products'] = () => result([card('popular', 'Popular Game')])
  await userEvent.click(await screen.findByRole('button', { name: 'Try again' }))
  expect(await screen.findByRole('region', { name: 'Popular products' })).toBeInTheDocument()
})

test('"Show all" without a text is the whole store', () => {
  expect(resultsLink('   ')).toBe('/store')
  expect(resultsLink(' elden ring ')).toBe('/store?q=elden+ring')
})

test('suggestions say when nothing was found', async () => {
  server.answers['GET /search/suggestions?q=zzz'] = () => suggestions({ texts: [], products: [], total: 0 })
  openPage('/store')
  await userEvent.type(box(), 'zzz ')

  expect(await screen.findByText("Nothing was found for 'zzz'")).toBeInTheDocument()
})
