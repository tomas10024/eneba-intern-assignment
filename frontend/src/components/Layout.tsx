import { Link, Outlet, ScrollRestoration } from 'react-router'
import { Logo } from './Logo'
import { WakingUpNotice } from './WakingUpNotice'

export function Layout() {
  return (
    <div className="flex min-h-screen flex-col">
      <WakingUpNotice />
      <header className="border-b border-line">
        <nav aria-label="Main" className="mx-auto flex max-w-6xl flex-wrap items-center gap-6 p-4">
          <Link to="/" aria-label="Ameba home">
            <Logo />
          </Link>
          <Link to="/store">Store</Link>
          <Link to="/cart">Cart</Link>
          <Link to="/orders">Orders</Link>
          <Link to="/login" className="ml-auto">
            Sign in
          </Link>
        </nav>
      </header>
      <main className="mx-auto w-full max-w-6xl flex-1 p-4">
        <Outlet />
      </main>
      <footer className="border-t border-line p-4 text-center text-sm text-muted">
        Study project, not affiliated with Eneba. No real payments.
      </footer>
      <ScrollRestoration />
    </div>
  )
}
