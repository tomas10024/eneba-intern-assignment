import { internalPath } from '../../lib/internalPath'

/** Where to go after signing in. Never another site, and never back to sign in. */
export function nextPath(search: string): string {
  const path = internalPath(new URLSearchParams(search).get('next'))
  const page = path.split(/[?#]/)[0].replace(/\/+$/, '')

  return page === '/login' || page === '/register' ? '/' : path
}

/** Keeps the return address when moving between sign in and register. */
export function withNext(page: '/login' | '/register', next: string): string {
  return next === '/' ? page : `${page}?next=${encodeURIComponent(next)}`
}
