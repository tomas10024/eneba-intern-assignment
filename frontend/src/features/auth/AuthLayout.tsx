import { Link, Outlet } from 'react-router'
import { Logo } from '../../components/Logo'
import { WakingUpNotice } from '../../components/WakingUpNotice'

/** Sign in and register. Phone: one column. Desktop: greeting on the left, form on the right. */
export function AuthLayout() {
  return (
    <div className="flex min-h-screen flex-col bg-page md:bg-card">
      <WakingUpNotice />
      <header className="p-5 md:px-10 md:py-8">
        <Link to="/" aria-label="Ameba home" className="inline-block">
          <Logo />
        </Link>
      </header>
      <main className="mx-auto flex w-full max-w-content flex-1 items-center justify-between gap-10 px-5 pb-10 max-md:items-start md:px-10">
        <p className="hidden flex-1 text-6xl font-extrabold leading-tight md:block lg:text-8xl" aria-hidden="true">
          Hello,
          <br />
          player!
        </p>
        <div className="w-full bg-page md:max-w-96 md:p-10">
          <Outlet />
        </div>
      </main>
      <footer className="p-5 text-center text-sm text-soft">
        Study project, not affiliated with Eneba. Please do not use a password from another site.
      </footer>
    </div>
  )
}
