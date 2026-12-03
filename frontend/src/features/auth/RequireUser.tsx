import { Navigate, Outlet, useLocation } from 'react-router'
import { useUser } from './useUser'

/** Pages inside this are for signed-in users. Laravel checks every request as well. */
export function RequireUser() {
  const { data: user, isPending, isError } = useUser()
  const { pathname, search } = useLocation()

  if (isPending) return <p role="status">Loading…</p>
  if (isError) return <p role="alert">Could not check your account. Please reload the page.</p>
  if (!user) return <Navigate replace to={`/login?next=${encodeURIComponent(pathname + search)}`} />

  return <Outlet />
}
