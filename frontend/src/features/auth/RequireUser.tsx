import { Fragment } from 'react'
import { Navigate, Outlet, useLocation } from 'react-router'
import { withNext } from './nextPath'
import { useUser } from './useUser'

/** Pages inside this are for signed-in users. Laravel checks every request as well. */
export function RequireUser() {
  const { data: user, isError, refetch } = useUser()
  const { pathname, search, hash } = useLocation()

  // A failed refresh must not throw a known user out of checkout, so the error counts only without data.
  // The key empties the page when another account signs in from another tab, so revealed keys disappear.
  if (user) {
    return (
      <Fragment key={user.email}>
        <Outlet />
      </Fragment>
    )
  }
  if (user === null) return <Navigate replace to={withNext('/login', pathname + search + hash)} />
  if (!isError) return <p role="status">Loading…</p>

  return (
    <div role="alert">
      <p>Could not check your account.</p>
      <button type="button" onClick={() => void refetch()} className="mt-4 bg-action px-5 py-2 text-button font-extrabold text-black">
        Try again
      </button>
    </div>
  )
}
