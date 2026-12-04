import { useState } from 'react'
import { ChevronIcon } from '../../components/icons'
import type { FilterGroup } from './products'
import { isPrice, setValue, toggle } from './storeQuery'

const SHOWN = 8

type Props = { groups: FilterGroup[] | undefined; params: URLSearchParams; onChange: (next: URLSearchParams) => void }

/** Eneba's filter column: price first, then checkbox groups with counts, 8 options and "N more". */
export function FilterPanel({ groups, params, onChange }: Props) {
  return (
    <div className="flex flex-col">
      <Group title="Price range (EUR)">
        <PriceFields params={params} onChange={onChange} />
      </Group>
      {groups?.map((group) => (
        <Group key={group.key} title={group.title}>
          <Options group={group} params={params} onChange={onChange} />
        </Group>
      ))}
      {!groups && <p className="py-4 text-sm text-soft">Loading filters…</p>}
    </div>
  )
}

function Group({ title, children }: { title: string; children: React.ReactNode }) {
  const [isOpen, setOpen] = useState(true)

  return (
    <section className="border-b border-white/15 py-4 first:pt-0">
      <h2>
        <button type="button" aria-expanded={isOpen} onClick={() => setOpen(!isOpen)}
          className="flex w-full cursor-pointer items-center justify-between text-left font-extrabold">
          {title}
          <ChevronIcon className={`size-5 transition-transform duration-150 ${isOpen ? 'rotate-180' : ''}`} />
        </button>
      </h2>
      {isOpen && <div className="mt-3">{children}</div>}
    </section>
  )
}

function Options({ group, params, onChange }: { group: FilterGroup; params: URLSearchParams; onChange: Props['onChange'] }) {
  const [showAll, setShowAll] = useState(false)
  const chosen = params.getAll(group.key)
  // An option that adds nothing is hidden, unless it is chosen and has to be switched off.
  const options = group.options.filter((option) => option.count > 0 || chosen.includes(option.value))
  const shown = showAll ? options : options.slice(0, SHOWN)

  return (
    <>
      <ul className="flex flex-col gap-2.5">
        {shown.map((option) => (
          <li key={option.value}>
            <label className="flex cursor-pointer items-center gap-2.5 text-sm">
              <input type="checkbox" aria-label={`${option.name}, ${option.count} ${option.count === 1 ? 'product' : 'products'}`} checked={chosen.includes(option.value)} onChange={() => onChange(toggle(params, group.key, option.value))}
                className="size-4 shrink-0 cursor-pointer accent-action" />
              <span className="flex-1">{option.name}</span>
              <span className="text-soft">{option.count}</span>
            </label>
          </li>
        ))}
      </ul>
      {options.length > SHOWN && (
        <button type="button" onClick={() => setShowAll(!showAll)} className="mt-3 cursor-pointer text-sm font-extrabold text-action">
          {showAll ? 'Show less' : `${options.length - SHOWN} more`}
        </button>
      )}
    </>
  )
}

function PriceFields({ params, onChange }: Pick<Props, 'params' | 'onChange'>) {
  return (
    <div className="flex items-center gap-2">
      <PriceField name="price_from" label="Minimum price" params={params} onChange={onChange} />
      <span aria-hidden="true">-</span>
      <PriceField name="price_to" label="Maximum price" params={params} onChange={onChange} />
    </div>
  )
}

function PriceField({ name, label, params, onChange }: { name: 'price_from' | 'price_to'; label: string } & Pick<Props, 'params' | 'onChange'>) {
  const saved = params.get(name) ?? ''
  const [text, setText] = useState(saved)
  const [lastSaved, setLastSaved] = useState(saved)
  // "Clear all" or Back changes the address, and the field follows it.
  if (saved !== lastSaved) {
    setLastSaved(saved)
    setText(saved)
  }

  const isValid = text === '' || isPrice(text)
  const apply = () => {
    if (isValid && text.replace(',', '.') !== saved) onChange(setValue(params, name, text))
  }

  return (
    <input type="text" inputMode="decimal" aria-label={label} placeholder={name === 'price_from' ? 'From' : 'To'} value={text}
      aria-invalid={!isValid} onChange={(event) => setText(event.target.value.trim())} onBlur={apply}
      onKeyDown={(event) => event.key === 'Enter' && apply()}
      className="h-10 w-full min-w-0 bg-black/20 px-3 text-sm font-semibold placeholder:text-muted aria-invalid:outline-2 aria-invalid:outline-warning" />
  )
}
