import { Link } from 'react-router'
import { useSignOut } from '../features/auth/useAuthActions'
import { useUser } from '../features/auth/useUser'

export function AccountMenu() {
  const { data: user, isPending } = useUser()
  const signOut = useSignOut()

  // Neither "Sign in" nor the email until it is known, so nothing flashes.
  if (isPending) return <span className="h-5 w-16 bg-white/10" aria-hidden="true" />

  if (!user) {
    return (
      <Link to="/login" className="text-sm font-semibold">
        Sign in
      </Link>
    )
  }

  return (
    <div className="flex items-center gap-4 text-sm font-semibold">
      <span className="hidden max-w-60 truncate text-soft md:inline">{user.email}</span>
      <button type="button" disabled={signOut.isPending} onClick={() => signOut.mutate()} className="cursor-pointer disabled:opacity-60">
        {signOut.isPending ? 'Signing out…' : 'Sign out'}
      </button>
      {signOut.isError && <span role="alert">Could not sign out. Please try again.</span>}
    </div>
  )
}
