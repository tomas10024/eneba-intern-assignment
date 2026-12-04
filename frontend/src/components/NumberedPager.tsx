import { Link, useSearchParams } from 'react-router'

/** Numbered pages like Eneba: first, last, and two around the current page. */
export function NumberedPager({ page, lastPage }: { page: number; lastPage: number }) {
  const [params] = useSearchParams()
  if (lastPage <= 1) return null

  const address = (number: number) => {
    const next = new URLSearchParams(params)
    if (number === 1) next.delete('page')
    else next.set('page', String(number))
    return `?${next.toString()}`
  }

  const numbers = [...new Set([1, page - 1, page, page + 1, lastPage])].filter((one) => one >= 1 && one <= lastPage).sort((a, b) => a - b)
  const cell = 'flex size-10 items-center justify-center font-extrabold'

  return (
    <nav aria-label="Pages" className="mt-8 flex items-center justify-center gap-1.5">
      {page > 1 && (
        <Link to={address(page - 1)} className={`${cell} w-auto px-3 hover:text-action`}>
          Previous
        </Link>
      )}
      {numbers.map((number, index) => (
        <span key={number} className="contents">
          {index > 0 && number - numbers[index - 1] > 1 && <span className={`${cell} text-soft`}>…</span>}
          {number === page ? (
            <span aria-current="page" className={`${cell} bg-action text-black`}>
              {number}
            </span>
          ) : (
            <Link to={address(number)} aria-label={`Page ${number}`} className={`${cell} bg-card hover:text-action`}>
              {number}
            </Link>
          )}
        </span>
      ))}
      {page < lastPage && (
        <Link to={address(page + 1)} className={`${cell} w-auto px-3 hover:text-action`}>
          Next
        </Link>
      )}
    </nav>
  )
}
