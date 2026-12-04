import { useEffect, useRef } from 'react'
import { CloseIcon } from './icons'

type Props = { title: string; isOpen: boolean; onClose: () => void; children: React.ReactNode; placement?: 'left' | 'center' }

/**
 * A panel over a darkened page, from the left or in the middle. Escape closes it and focus goes back to what opened it.
 */
export function Drawer({ title, isOpen, onClose, children, placement = 'left' }: Props) {
  const closeButton = useRef<HTMLButtonElement>(null)

  useEffect(() => {
    if (!isOpen) return
    const opener = document.activeElement as HTMLElement | null
    closeButton.current?.focus()
    document.body.style.overflow = 'hidden'
    const onKey = (event: KeyboardEvent) => event.key === 'Escape' && onClose()
    document.addEventListener('keydown', onKey)

    return () => {
      document.removeEventListener('keydown', onKey)
      document.body.style.overflow = ''
      opener?.focus()
    }
  }, [isOpen, onClose])

  if (!isOpen) return null

  return (
    <div className="fixed inset-0 z-50">
      <div className="absolute inset-0 bg-black/60" onClick={onClose} aria-hidden="true" />
      <div role="dialog" aria-modal="true" aria-label={title}
        className={`absolute flex flex-col bg-panel ${placement === 'left' ? 'inset-y-0 left-0 w-80 max-w-[90vw]' : 'top-1/2 left-1/2 max-h-[80vh] w-[32rem] max-w-[90vw] -translate-1/2'}`}>
        <div className="flex items-center justify-between p-5">
          <h2 className="text-lg font-extrabold">{title}</h2>
          <button ref={closeButton} type="button" aria-label="Close" onClick={onClose} className="cursor-pointer">
            <CloseIcon className="size-6" />
          </button>
        </div>
        <div className="flex-1 overflow-y-auto px-5 pb-5">{children}</div>
      </div>
    </div>
  )
}
