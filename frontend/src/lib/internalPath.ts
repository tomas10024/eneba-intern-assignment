/** Only paths inside this site: never send someone to another site after signing in. */
export function internalPath(path: string | null, fallback = '/'): string {
  if (!path?.startsWith('/')) return fallback

  try {
    const url = new URL(path, window.location.origin)
    const result = url.pathname + url.search + url.hash

    // "/..//example.com" becomes "//example.com", which is another site, so the result is checked too.
    if (url.origin !== window.location.origin || result.startsWith('//')) return fallback
    return result
  } catch {
    return fallback
  }
}
