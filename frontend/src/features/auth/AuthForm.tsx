import { useEffect, useRef, type FormEvent, type ReactNode } from 'react'
import { Link } from 'react-router'
import { ApiError } from '../../lib/api'

type Props = {
  title: string
  question: string
  link: { to: string; text: string }
  button: string
  isPending: boolean
  error: Error | null
  onSubmit: (form: FormData) => void
  children: ReactNode
}

/** The same box for sign in and register. Server messages about fields are shown by the fields. */
export function AuthForm({ title, question, link, button, isPending, error, onSubmit, children }: Props) {
  const form = useRef<HTMLFormElement>(null)

  // Screen readers and keyboards land on the first problem.
  useEffect(() => {
    if (error) form.current?.querySelector<HTMLElement>('[aria-invalid="true"]')?.focus()
  }, [error])

  useEffect(() => {
    document.title = `${title} | Ameba`
    return () => {
      document.title = 'Ameba'
    }
  }, [title])

  function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault()
    if (!isPending) onSubmit(new FormData(event.currentTarget))
  }

  const hasFieldErrors = error instanceof ApiError && Object.keys(error.fields).length > 0

  return (
    <form ref={form} onSubmit={submit} noValidate className="flex flex-col gap-4">
      <h1 className="text-2xl font-extrabold md:text-title">{title}</h1>
      <p>
        {question}{' '}
        <Link to={link.to} className="font-extrabold text-action hover:underline">
          {link.text}
        </Link>
      </p>
      {error && !hasFieldErrors && (
        <p role="alert" className="bg-section p-4 text-sm font-semibold">
          {messageOf(error)}
        </p>
      )}
      {children}
      <button
        type="submit"
        disabled={isPending}
        className="h-12 bg-action text-button font-extrabold text-black transition-opacity duration-150 hover:opacity-90 disabled:opacity-60"
      >
        {isPending ? 'Please wait…' : button}
      </button>
    </form>
  )
}

function messageOf(error: Error): string {
  if (error instanceof ApiError && error.status < 500) return error.message
  return 'The server cannot be reached. Please try again.'
}
