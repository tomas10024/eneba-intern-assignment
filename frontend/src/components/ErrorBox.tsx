import { messageOf } from '../lib/errors'
import { secondButton } from './buttons'

export function ErrorBox({ error, onRetry }: { error: Error; onRetry?: () => void }) {
  return (
    <div role="alert" className="bg-section p-5">
      <p className="font-semibold">{messageOf(error)}</p>
      {onRetry && (
        <button type="button" onClick={onRetry} className={`${secondButton} mt-4`}>
          Try again
        </button>
      )}
    </div>
  )
}
