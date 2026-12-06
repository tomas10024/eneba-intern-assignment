import { Navigate, useLocation } from 'react-router'
import { secondButton } from '../components/buttons'
import { TextField } from '../components/TextField'
import { AuthForm } from '../features/auth/AuthForm'
import { DEMO_BUYER } from '../features/auth/demo'
import { nextPath, withNext } from '../features/auth/nextPath'
import { useDemoSignIn, useSignIn } from '../features/auth/useAuthActions'
import { useUser } from '../features/auth/useUser'
import { ApiError } from '../lib/api'
import { messageOf } from '../lib/errors'

export function SignInPage() {
  const next = nextPath(useLocation().search)
  const { data: user } = useUser()
  const { mutate, isPending, error } = useSignIn()
  const fields = error instanceof ApiError ? error.fields : {}
  const demo = useDemoSignIn()

  // Also after signing in: the user is in the cache first, so the next page never sends them back here.
  if (user) return <Navigate replace to={next} />

  return (
    <>
      <AuthForm
        title="Sign in"
        question="New user?"
        link={{ to: withNext('/register', next), text: 'Create account' }}
        button="Sign in"
        isPending={isPending}
        error={error}
        onSubmit={(form) => mutate({ email: String(form.get('email')), password: String(form.get('password')) })}
      >
        <TextField label="Email" name="email" type="email" autoComplete="username" required errors={fields.email} />
        <TextField label="Password" name="password" type="password" autoComplete="current-password" required errors={fields.password} />
      </AuthForm>
      {/* Decision 150: reviewers get in with one click. */}
      <section aria-labelledby="demo-heading" className="mt-8 flex flex-col gap-3 border-t border-white/20 pt-6">
        <h2 id="demo-heading" className="font-extrabold">
          Just looking around?
        </h2>
        <p className="text-sm text-soft">
          Use the shared demo buyer. It already has one finished order. Email {DEMO_BUYER.email}, password {DEMO_BUYER.password}.
        </p>
        {demo.error && (
          <p role="alert" className="bg-section p-4 text-sm font-semibold">
            {messageOf(demo.error)}
          </p>
        )}
        <button type="button" disabled={demo.isPending || isPending} onClick={() => demo.mutate()} className={secondButton}>
          {demo.isPending ? 'Please wait…' : 'Sign in as demo buyer'}
        </button>
      </section>
    </>
  )
}
