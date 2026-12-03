import { useId, type ComponentProps, type Ref } from 'react'

type Props = ComponentProps<'input'> & { label: string; errors?: string[]; hint?: string; ref?: Ref<HTMLInputElement> }

export function TextField({ label, errors = [], hint, ...input }: Props) {
  const id = useId()
  const hasErrors = errors.length > 0

  return (
    <div>
      <label htmlFor={id} className="mb-1.5 block text-sm font-semibold">
        {label}
      </label>
      <input
        id={id}
        aria-invalid={hasErrors}
        aria-describedby={hasErrors ? `${id}-errors` : hint ? `${id}-hint` : undefined}
        className={`h-14 w-full border bg-black/15 px-4 text-text outline-offset-2 focus-visible:outline-2 focus-visible:outline-action ${hasErrors ? 'border-warning' : 'border-transparent'}`}
        {...input}
      />
      {hasErrors ? (
        <p id={`${id}-errors`} className="mt-1.5 text-sm font-semibold">
          <span aria-hidden="true">⚠ </span>
          {errors.join(' ')}
        </p>
      ) : (
        hint && (
          <p id={`${id}-hint`} className="mt-1.5 text-sm text-soft">
            {hint}
          </p>
        )
      )}
    </div>
  )
}
