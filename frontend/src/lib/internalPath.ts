/** Only paths inside this site: never send someone to another site after signing in. */
export function internalPath(path: string | null, fallback = '/'): string {
  if (!path) return fallback

  try {
    const url = new URL(path, window.location.origin)
    if (!path.startsWith('/') || url.origin !== window.location.origin) return fallback
    return url.pathname + url.search + url.hash
  } catch {
    return fallback
  }
}
