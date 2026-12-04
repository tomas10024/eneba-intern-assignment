import { Link } from 'react-router'
import { secondButton } from './buttons'

export function Pager({ page, hasMore }: { page: number; hasMore: boolean }) {
  if (page === 1 && !hasMore) return null

  return (
    <nav aria-label="Pages" className="mt-8 flex items-center justify-center gap-4">
      {page > 1 && (
        <Link to={`?page=${page - 1}`} className={secondButton}>
          Previous
        </Link>
      )}
      <span className="font-semibold">Page {page}</span>
      {hasMore && (
        <Link to={`?page=${page + 1}`} className={secondButton}>
          Next
        </Link>
      )}
    </nav>
  )
}
