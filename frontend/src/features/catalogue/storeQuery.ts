/** The store's choices live in the address (decision 120), so Back, reload and shared links keep them. */

export const SORTS = [
  { value: 'popular', name: 'Most popular' },
  { value: 'price_asc', name: 'Price: low to high' },
  { value: 'price_desc', name: 'Price: high to low' },
  { value: 'newest', name: 'Release date: newest' },
  { value: 'oldest', name: 'Release date: oldest' },
  { value: 'name_asc', name: 'Name: A to Z' },
  { value: 'name_desc', name: 'Name: Z to A' },
] as const

export const GROUPS = ['type', 'platform', 'genre', 'region'] as const
const PRICES = ['price_from', 'price_to'] as const
const KNOWN = new Set<string>([...GROUPS, ...PRICES, 'sort', 'page'])

/** Only the names the store knows, in a fixed order, so equal choices give an equal address and cache. */
export function clean(params: URLSearchParams, { withSortAndPage = true } = {}): string {
  const next = new URLSearchParams()

  for (const group of GROUPS) {
    for (const value of [...new Set(params.getAll(group))].sort()) next.append(group, value)
  }
  for (const name of PRICES) {
    const value = params.get(name)
    if (value && isPrice(value)) next.set(name, value)
  }
  if (withSortAndPage) {
    const sort = params.get('sort')
    if (sort && sort !== 'popular' && SORTS.some((one) => one.value === sort)) next.set('sort', sort)
    const page = Number(params.get('page'))
    if (Number.isSafeInteger(page) && page > 1 && page <= 10_000) next.set('page', String(page))
  }

  return next.toString()
}

export function isPrice(value: string): boolean {
  return /^\d{1,5}([.,]\d{1,2})?$/.test(value)
}

/** Any change of choices starts again at page 1. */
function changed(params: URLSearchParams, change: (next: URLSearchParams) => void): URLSearchParams {
  const next = new URLSearchParams(params)
  next.delete('page')
  change(next)
  for (const name of [...next.keys()]) if (!KNOWN.has(name)) next.delete(name)
  return next
}

export function toggle(params: URLSearchParams, group: string, value: string): URLSearchParams {
  return changed(params, (next) => {
    const values = next.getAll(group)
    next.delete(group)
    for (const one of values.includes(value) ? values.filter((other) => other !== value) : [...values, value]) next.append(group, one)
  })
}

export function setValue(params: URLSearchParams, name: 'price_from' | 'price_to' | 'sort', value: string): URLSearchParams {
  return changed(params, (next) => (value === '' ? next.delete(name) : next.set(name, value.replace(',', '.'))))
}

export function clearAll(params: URLSearchParams): URLSearchParams {
  return changed(params, (next) => {
    for (const name of [...GROUPS, ...PRICES]) next.delete(name)
  })
}

export function chosenCount(params: URLSearchParams): number {
  return GROUPS.reduce((sum, group) => sum + params.getAll(group).length, 0) + PRICES.filter((name) => params.get(name)).length
}
