import { useRef, useState } from 'react'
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
 */
export function SearchBox() {
  const navigate = useNavigate()
  const location = useLocation()
  const urlText = location.pathname === '/store' ? (new URLSearchParams(location.search).get('q') ?? '') : ''

  const [text, setText] = useState(urlText)
  const [isOpen, setOpen] = useState(false)
  const [isPhoneOpen, setPhoneOpen] = useState(urlText !== '')
  const input = useRef<HTMLInputElement>(null)

  // A new page closes the suggestions, and the results page shows its text in the box.
  const [seenPage, setSeenPage] = useState(location.key)
  if (seenPage !== location.key) {
    setSeenPage(location.key)
    setText(urlText)
    setOpen(false)
    setPhoneOpen(urlText !== '')
  }

  const key = useDebouncedValue(searchKey(text), 250)
  const isShown = isOpen && searchKey(text).length >= MIN_LETTERS

  const close = () => setOpen(false)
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
            placeholder="Search games, DLC and gift cards"
            value={text}
            maxLength={100}
            autoComplete="off"
            enterKeyHint="search"
            onChange={(event) => {
              setText(event.target.value)
              setOpen(true)
            }}
            onFocus={() => setOpen(true)}
            className="h-12 w-full border border-white bg-transparent pr-3 pl-12 font-semibold placeholder:text-soft md:h-14"
          />
        </form>

        {isShown && <SuggestionPanel text={text} searchKey={key} />}
      </div>
    </>
  )
}

function SuggestionPanel({ text, searchKey: key }: { text: string; searchKey: string }) {
  const suggestions = useSuggestions(key)
  const data = suggestions.data
  const isWaiting = key !== searchKey(text) || suggestions.isFetching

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
    content = (
      <>
        <ul aria-label="Suggested searches">
          {data.texts.map((title) => (
            <li key={title}>
              <Link to={resultsLink(title)} className="flex items-center gap-3 px-3 py-2 font-semibold hover:bg-panel">
                <SearchIcon className="size-4 shrink-0 text-soft" />
                {title}
              </Link>
            </li>
          ))}
        </ul>
        <ul aria-label="Suggested products" className="mt-2 border-t border-white/15 pt-2">
          {data.products.map((product) => (
            <li key={product.slug}>
              <Link to={`/products/${product.slug}`} className="flex items-center gap-3 px-3 py-2 hover:bg-panel">
                <Cover cover={product.cover} className="h-14 w-10 shrink-0" />
                <span className="line-clamp-2 flex-1 text-sm font-semibold">{product.title}</span>
                <span className="shrink-0 font-extrabold">{formatPrice(product.offer.price_cents)}</span>
              </Link>
            </li>
          ))}
        </ul>
        <Link to={resultsLink(text)} className={`${mainButton} mt-3 w-full`}>
          Show all {data.total} {data.total === 1 ? 'result' : 'results'}
        </Link>
      </>
    )
  }

  return (
    <div role="region" aria-label="Search suggestions" aria-busy={isWaiting} tabIndex={-1}
      className={`absolute inset-x-0 top-full mt-1 max-h-[75vh] overflow-y-auto bg-card p-2 shadow-2xl outline-none ${isWaiting && data ? 'opacity-80' : ''}`}>
      {content}
    </div>
  )
}
