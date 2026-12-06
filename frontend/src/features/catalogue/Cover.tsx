import { inkFor, motifs, scenes } from './coverArt'
import type { Product } from './products'

const patterns: Record<string, string> = {
  rings: 'repeating-radial-gradient(circle at 30% 30%, #fff3 0 2px, transparent 2px 18px)',
  triangles: 'linear-gradient(135deg, #fff3 25%, transparent 25%) 0 0 / 24px 24px',
  grid: 'linear-gradient(#fff3 1px, transparent 1px) 0 0 / 20px 20px, linear-gradient(90deg, #fff3 1px, transparent 1px) 0 0 / 20px 20px',
  dots: 'radial-gradient(#fff4 20%, transparent 22%) 0 0 / 16px 16px',
  lines: 'repeating-linear-gradient(45deg, #fff3 0 2px, transparent 2px 14px)',
  waves: 'radial-gradient(circle at 50% 100%, transparent 8px, #fff4 8px 10px, transparent 10px) 0 0 / 24px 14px',
}

/**
 * Generated picture: we do not use publishers' artwork. The title is written next to it, so this is decoration and small pictures leave it out.
 * Games are drawn: a symbol over a scene for their genre (decision 152). Banners, and games without a symbol, keep a plain pattern.
 */
export function Cover({ cover, className = '' }: { cover: Product['cover']; className?: string }) {
  const motif = cover.motif ? motifs[cover.motif] : undefined
  const colors = { ink: inkFor(cover.color), bg: cover.color }

  return (
    <div aria-hidden="true" className={`@container relative overflow-hidden ${className}`} style={{ backgroundColor: cover.color }}>
      {motif ? (
        <svg viewBox="0 0 100 140" preserveAspectRatio="xMidYMid slice" className="absolute inset-0 size-full" data-motif={cover.motif}>
          {scenes[cover.pattern]?.(colors)}
          <g transform="translate(18 20) scale(0.64)" opacity="0.95">
            {motif(colors)}
          </g>
        </svg>
      ) : (
        <div className="absolute inset-0" style={{ background: patterns[cover.pattern] }} />
      )}
      <div className="absolute inset-0 bg-gradient-to-t from-black/70 to-transparent" />
      <span className="absolute inset-x-2 bottom-2 hidden text-sm @min-[8rem]:line-clamp-3 font-extrabold leading-tight">{cover.title}</span>
    </div>
  )
}
