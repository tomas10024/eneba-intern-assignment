import { useEffect, useRef, useState } from 'react'
import { flushSync } from 'react-dom'
import { Link, useLocation, useNavigate } from 'react-router'
import { mainButton } from '../../components/buttons'
import { SearchIcon } from '../../components/icons'
import { ApiError } from '../../lib/api'
import { formatPrice } from '../../lib/money'
import { Cover } from '../catalogue/Cover'
import { MIN_LETTERS, resultsLink, searchKey, useDebouncedValue, useSuggestions } from './useSuggestions'

const TOO_MANY_REQUESTS = 429

/**
 * The search box in the header, with suggestions while typing (decisions 128 and 131).
 * On a phone an icon opens it under the logo.
 * Down and Up move a highlight through the suggestions while the cursor stays in the box, Enter opens it (decision 151).
 */
export function SearchBox() {
  const navigate = useNavigate()
  const location = useLocation()
  const urlText = location.pathname === '/store' ? (new URLSearchParams(location.search).get('q') ?? '') : ''

  const [text, setText] = useState(urlText)
  const [isOpen, setOpen] = useState(false)
  const [isPhoneOpen, setPhoneOpen] = useState(urlText !== '')
  const input = useRef<HTMLInputElement>(null)
  // The highlighted suggestion, -1 for none. The panel tells where each one leads.
  const [active, setActive] = useState(-1)
  const optionsRef = useRef<string[]>([])

  // A new page closes the suggestions, and the results page shows its text in the box.
  const [seenPage, setSeenPage] = useState(location.key)
  if (seenPage !== location.key) {
    setSeenPage(location.key)
    setText(urlText)
    setOpen(false)
    setActive(-1)
    setPhoneOpen(urlText !== '')
  }

  const key = useDebouncedValue(searchKey(text), 250)
  const isShown = isOpen && searchKey(text).length >= MIN_LETTERS

  const close = () => {
    setOpen(false)
    setActive(-1)
  }

  function moveHighlight(event: React.KeyboardEvent<HTMLInputElement>) {
    const count = isShown ? optionsRef.current.length : 0
    const target = optionsRef.current[active]

    if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
      event.preventDefault()
      setOpen(true)
      if (count === 0) return
      // Past the last one or before the first one the highlight leaves the list, as in most search boxes.
      const next = event.key === 'ArrowDown' ? active + 1 : active === -1 ? count - 1 : active - 1
      setActive(next >= count ? -1 : next)
    } else if (event.key === 'Enter' && isShown && target) {
      event.preventDefault()
      close()
      input.current?.blur()
      void navigate(target)
    }
  }
  const openOnPhone = () => {
    flushSync(() => setPhoneOpen((open) => !open))
    input.current?.focus()
  }

  return (
    <>
      <button type="button" onClick={openOnPhone} aria-label="Search" aria-expanded={isPhoneOpen} aria-controls="search-form"
        className="ml-auto cursor-pointer p-2 md:hidden">
        <SearchIcon className="size-6" />
      </button>

      {isShown && <div className="fixed inset-0 z-30 bg-black/60" aria-hidden="true" onClick={close} />}

      <div
        className={`${isPhoneOpen ? 'order-last basis-full pb-3' : 'hidden'} relative z-40 md:order-none md:ml-8 md:block md:max-w-137.5 md:flex-1 md:basis-auto md:pb-0`}
        onKeyDown={(event) => {
          if (event.key === 'Escape' && isOpen) {
            close()
            input.current?.focus()
          }
        }}
        onBlur={(event) => {
          // Focus left the box and its suggestions, for example with Tab.
          if (!event.currentTarget.contains(event.relatedTarget)) close()
        }}
      >
        <form id="search-form" role="search" onSubmit={(event) => {
          event.preventDefault()
          close()
          input.current?.blur()
          void navigate(resultsLink(text))
        }}>
          <SearchIcon className="pointer-events-none absolute top-1/2 left-4 size-5 -translate-y-1/2 text-soft" />
          <input
            ref={input}
            type="search"
            aria-label="Search"
            role="combobox"
            aria-autocomplete="list"
            aria-expanded={isShown}
            aria-controls="search-suggestions"
            aria-activedescendant={isShown && active >= 0 ? optionId(active) : undefined}
            onKeyDown={moveHighlight}
            placeholder="Search games, DLC and gift cards"
            value={text}
            maxLength={100}
            autoComplete="off"
            enterKeyHint="search"
            onChange={(event) => {
              setText(event.target.value)
              setOpen(true)
              setActive(-1)
            }}
            onFocus={() => setOpen(true)}
            className="h-12 w-full border border-white bg-transparent pr-3 pl-12 font-semibold placeholder:text-soft md:h-14"
          />
        </form>

        {isShown && <SuggestionPanel text={text} searchKey={key} active={active} optionsRef={optionsRef} />}
      </div>
    </>
  )
}

const optionId = (index: number) => `search-option-${index}`

type PanelProps = { text: string; searchKey: string; active: number; optionsRef: React.RefObject<string[]> }

function SuggestionPanel({ text, searchKey: key, active, optionsRef }: PanelProps) {
  const suggestions = useSuggestions(key)
  const data = suggestions.data
  const isWaiting = key !== searchKey(text) || suggestions.isFetching
  const hasOptions = Boolean(data && data.total > 0 && !(suggestions.error && !suggestions.isPlaceholderData))

  // In the order they are shown: text suggestions, products, "Show all".
  const links = hasOptions && data ? [...data.texts.map((title) => resultsLink(title)), ...data.products.map((product) => `/products/${product.slug}`), resultsLink(text)] : []
  useEffect(() => {
    optionsRef.current = links
  })
  useEffect(() => {
    if (active >= 0) document.getElementById(optionId(active))?.scrollIntoView?.({ block: 'nearest' })
  }, [active])

  // Each suggestion is a link for the mouse and an option for the keyboard and screen readers.
  const option = (index: number) => ({ id: optionId(index), role: 'option', 'aria-selected': active === index, tabIndex: -1 })

  let content: React.ReactNode
  if (suggestions.error && !suggestions.isPlaceholderData) {
    // Too many suggestions (decision 132), or the server cannot be reached. Full results still work.
    content = (
      <p className="p-3 font-semibold">
        {suggestions.error instanceof ApiError && suggestions.error.status === TOO_MANY_REQUESTS ? 'Press Enter to see results' : 'Suggestions cannot be loaded. Press Enter to see results'}
      </p>
    )
  } else if (!data) {
    content = <p className="p-3 text-soft">Searching…</p>
  } else if (data.total === 0) {
    content = <p className="p-3 font-semibold">Nothing was found for '{text.trim()}'</p>
  } else {
    const texts = data.texts.length
    content = (
      <div role="listbox" id="search-suggestions" aria-label="Suggestions">
        <ul role="group" aria-label="Suggested searches">
          {data.texts.map((title, index) => (
            <li key={title} role="presentation">
              <Link to={resultsLink(title)} {...option(index)} className="flex items-center gap-3 px-3 py-2 font-semibold hover:bg-panel aria-selected:bg-panel">
                <SearchIcon className="size-4 shrink-0 text-soft" />
                {title}
              </Link>
            </li>
          ))}
        </ul>
        <ul role="group" aria-label="Suggested products" className="mt-2 border-t border-white/15 pt-2">
          {data.products.map((product, index) => (
            <li key={product.slug} role="presentation">
              <Link to={`/products/${product.slug}`} {...option(texts + index)} className="flex items-center gap-3 px-3 py-2 hover:bg-panel aria-selected:bg-panel">
                <Cover cover={product.cover} className="h-14 w-10 shrink-0" />
                <span className="line-clamp-2 flex-1 text-sm font-semibold">{product.title}</span>
                <span className="shrink-0 font-extrabold">{formatPrice(product.offer.price_cents)}</span>
              </Link>
            </li>
          ))}
        </ul>
        <Link to={resultsLink(text)} {...option(links.length - 1)} className={`${mainButton} mt-3 w-full aria-selected:outline-2 aria-selected:outline-offset-2 aria-selected:outline-white`}>
          Show all {data.total} {data.total === 1 ? 'result' : 'results'}
        </Link>
      </div>
    )
  }

  return (
    <div role="region" aria-label="Search suggestions" aria-busy={isWaiting} tabIndex={-1}
      className={`absolute inset-x-0 top-full mt-1 max-h-[75vh] overflow-y-auto bg-card p-2 shadow-2xl outline-none ${isWaiting && data ? 'opacity-80' : ''}`}>
      {content}
    </div>
  )
}
