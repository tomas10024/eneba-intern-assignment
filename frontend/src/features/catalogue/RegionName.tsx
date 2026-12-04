import type { Product } from './products'

/** Green: the buyer can use it. Pink with a word, because colour alone is not enough. */
export function RegionName({ region }: { region: Product['region'] }) {
  return (
    <span className={`text-xs font-extrabold uppercase ${region.is_usable ? 'text-region' : 'text-warning'}`}>
      {region.name}
      {!region.is_usable && ' (not for Lithuania)'}
    </span>
  )
}
