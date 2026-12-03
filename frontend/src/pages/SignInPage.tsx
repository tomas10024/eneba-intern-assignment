import { Navigate, useLocation } from 'react-router'
import { TextField } from '../components/TextField'
import { AuthForm } from '../features/auth/AuthForm'
import { nextPath, withNext } from '../features/auth/nextPath'
import { useSignIn } from '../features/auth/useAuthActions'
import { useUser } from '../features/auth/useUser'
import { ApiError } from '../lib/api'

export function SignInPage() {
  const next = nextPath(useLocation().search)
  const { data: user } = useUser()
  const { mutate, isPending, error } = useSignIn()
  const fields = error instanceof ApiError ? error.fields : {}

  // Also after signing in: the user is in the cache first, so the next page never sends them back here.
  if (user) return <Navigate replace to={next} />

  return (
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
  )
}
