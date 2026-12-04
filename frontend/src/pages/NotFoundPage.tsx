import { Link } from 'react-router'
import { mainButton, secondButton } from '../components/buttons'
import { usePageTitle } from '../components/usePageTitle'

/** An unknown address or product: say so, and give a way on. */
export function NotFoundPage({ title }: { title: string }) {
  usePageTitle(title)

  return (
    <>
      <h1 className="mb-2 text-2xl font-extrabold md:text-title">{title}</h1>
      <p className="mb-6 text-soft">The link may be old, or the address may have a typo.</p>
      <div className="flex flex-wrap gap-3">
        <Link to="/store" className={mainButton}>
          Go to the store
        </Link>
        <Link to="/" className={secondButton}>
          Go to the home page
        </Link>
      </div>
    </>
  )
}
