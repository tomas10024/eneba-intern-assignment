import { useSearchParams } from 'react-router'

/** The page number is in the address, so Back, reload and shared links work. */
export function usePage(): number {
  const [params] = useSearchParams()
  const page = Number(params.get('page') ?? 1)
  return Number.isSafeInteger(page) && page >= 1 && page <= 10_000 ? page : 1
}
