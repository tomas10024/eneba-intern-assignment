import { useCallback, useEffect, useRef, useState } from 'react'
import { ChevronIcon } from './icons'

type Props = { label: string; children: React.ReactNode; className?: string }

/**
 * A row that scrolls sideways, like Eneba's (decision 133): swipe, Tab or the side arrows,
 * which appear when the mouse is over the row. Nothing moves on its own.
 */
export function Slider({ label, children, className = '' }: Props) {
  const track = useRef<HTMLUListElement>(null)
  const [edges, setEdges] = useState({ atStart: true, atEnd: true })

  const update = useCallback(() => {
    const row = track.current
    if (!row) return
    setEdges({ atStart: row.scrollLeft <= 1, atEnd: row.scrollLeft + row.clientWidth >= row.scrollWidth - 1 })
  }, [])

  useEffect(() => {
    update()
    window.addEventListener('resize', update)
    return () => window.removeEventListener('resize', update)
  }, [update, children])

  const move = (direction: 1 | -1) => {
    const row = track.current
    row?.scrollBy({ left: direction * row.clientWidth * 0.9, behavior: 'smooth' })
  }

  const arrow = 'absolute top-1/2 z-10 hidden size-12 -translate-y-1/2 cursor-pointer items-center justify-center bg-card/90 opacity-0 transition-opacity duration-150 group-hover:opacity-100 focus-visible:opacity-100 sm:flex'

  return (
    <div className="group relative">
      <ul ref={track} aria-label={label} onScroll={update}
        className={`flex snap-x snap-mandatory gap-5 overflow-x-auto [scrollbar-width:none] max-sm:flex-col max-sm:gap-4 max-sm:overflow-visible ${className}`}>
        {children}
      </ul>
      {!edges.atStart && (
        <button type="button" aria-label={`Previous: ${label}`} onClick={() => move(-1)} className={`${arrow} left-0`}>
          <ChevronIcon className="size-6 rotate-90" />
        </button>
      )}
      {!edges.atEnd && (
        <button type="button" aria-label={`Next: ${label}`} onClick={() => move(1)} className={`${arrow} right-0`}>
          <ChevronIcon className="size-6 -rotate-90" />
        </button>
      )}
    </div>
  )
}
