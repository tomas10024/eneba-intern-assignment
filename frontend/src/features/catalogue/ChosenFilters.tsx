import { CloseIcon } from '../../components/icons'
import { formatPrice } from '../../lib/money'
import type { FilterGroup } from './products'
import { clearAll, GROUPS, setValue, toggle } from './storeQuery'

type Props = { groups: FilterGroup[] | undefined; params: URLSearchParams; onChange: (next: URLSearchParams) => void }

const euros = (value: string) => formatPrice(Math.round(Number(value) * 100))

/** Round chips above the results, each removes one choice, and a yellow "Clear all". */
export function ChosenFilters({ groups, params, onChange }: Props) {
  const chips: { label: string; remove: () => URLSearchParams }[] = []

  for (const group of GROUPS) {
    for (const value of params.getAll(group)) {
      const name = groups?.find((one) => one.key === group)?.options.find((option) => option.value === value)?.name ?? value
      chips.push({ label: name, remove: () => toggle(params, group, value) })
    }
  }
  const from = params.get('price_from')
  const to = params.get('price_to')
  if (from) chips.push({ label: `From ${euros(from)}`, remove: () => setValue(params, 'price_from', '') })
  if (to) chips.push({ label: `To ${euros(to)}`, remove: () => setValue(params, 'price_to', '') })

  if (chips.length === 0) return null

  return (
    <ul aria-label="Chosen filters" className="flex flex-wrap items-center gap-2 max-lg:flex-nowrap">
      {chips.map((chip) => (
        <li key={chip.label} className="shrink-0">
          <button type="button" aria-label={`Remove filter: ${chip.label}`} onClick={() => onChange(chip.remove())}
            className="flex cursor-pointer items-center gap-1.5 rounded-full bg-card py-1.5 pr-2.5 pl-3.5 text-sm font-semibold hover:opacity-80">
            {chip.label}
            <CloseIcon className="size-4" />
          </button>
        </li>
      ))}
      <li className="shrink-0">
        <button type="button" onClick={() => onChange(clearAll(params))} className="cursor-pointer px-2 text-sm font-extrabold text-action">
          Clear all
        </button>
      </li>
    </ul>
  )
}
