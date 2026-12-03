import { Link, Outlet, ScrollRestoration } from 'react-router'
import { Logo } from './Logo'
import { WakingUpNotice } from './WakingUpNotice'

const navLink = 'p-2.5 font-semibold text-soft transition-colors duration-150 hover:text-text'

export function Layout() {
  return (
    <div className="flex min-h-screen flex-col">
      <WakingUpNotice />
      <header>
        <div className="mx-auto flex h-14 max-w-content items-center justify-between px-5 md:h-24">
          <Link to="/" aria-label="Ameba home">
            <Logo />
          </Link>
          <Link to="/login" className="text-sm font-semibold">
            Sign in
          </Link>
        </div>
        <nav aria-label="Main" className="bg-section">
          <div className="mx-auto flex min-h-12.5 max-w-content items-center px-2.5">
            <Link to="/store" className={navLink}>
              Store
            </Link>
            <Link to="/cart" className={navLink}>
              Cart
            </Link>
            <Link to="/orders" className={navLink}>
              Orders
            </Link>
          </div>
        </nav>
      </header>
      <main className="mx-auto w-full max-w-content flex-1 p-5">
        <Outlet />
      </main>
      <footer className="bg-section p-5 text-center text-sm text-soft">
        Study project, not affiliated with Eneba. No real payments.
      </footer>
      <ScrollRestoration />
    </div>
  )
}
