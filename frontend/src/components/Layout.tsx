import { Link, Outlet, ScrollRestoration } from 'react-router'
import { countOf, useCart } from '../features/cart/cartStorage'
import { SearchBox } from '../features/search/SearchBox'
import { AccountMenu } from './AccountMenu'
import { Logo } from './Logo'
import { WakingUpNotice } from './WakingUpNotice'

const navLink = 'p-2.5 font-semibold text-soft transition-colors duration-150 hover:text-text'

function CartLink() {
  const count = countOf(useCart())

  return (
    <Link to="/cart" className={navLink} aria-label={count > 0 ? `Cart, ${count} ${count === 1 ? 'product' : 'products'}` : 'Cart'}>
      Cart
      {count > 0 && <span className="ml-1.5 rounded-full bg-danger px-2 py-0.5 text-xs font-extrabold text-text">{count}</span>}
    </Link>
  )
}

export function Layout() {
  return (
    <div className="flex min-h-screen flex-col">
      <WakingUpNotice />
      <header>
        <div className="mx-auto flex min-h-14 max-w-content flex-wrap items-center gap-x-3 px-5 md:h-24 md:flex-nowrap">
          <Link to="/" aria-label="Ameba home">
            <Logo />
          </Link>
          <SearchBox />
          <div className="md:ml-auto">
            <AccountMenu />
          </div>
        </div>
        <nav aria-label="Main" className="bg-section">
          <div className="mx-auto flex min-h-12.5 max-w-content items-center px-2.5">
            <Link to="/store" className={navLink}>
              Store
            </Link>
            <CartLink />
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
