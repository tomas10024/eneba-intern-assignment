import { useState } from 'react'
import { Navigate, useLocation } from 'react-router'
import { TextField } from '../components/TextField'
import { AuthForm } from '../features/auth/AuthForm'
import { nextPath, withNext } from '../features/auth/nextPath'
import { useRegister } from '../features/auth/useAuthActions'
import { useUser } from '../features/auth/useUser'
import { ApiError } from '../lib/api'

export function RegisterPage() {
  const next = nextPath(useLocation().search)
  const { data: user } = useUser()
  const { mutate, isPending, error } = useRegister()
  const [differs, setDiffers] = useState(false)
  const fields = error instanceof ApiError ? error.fields : {}

  if (user) return <Navigate replace to={next} />

  function register(form: FormData) {
    const values = {
      email: String(form.get('email')),
      password: String(form.get('password')),
      password_confirmation: String(form.get('password_confirmation')),
    }
    const areDifferent = values.password !== values.password_confirmation
    setDiffers(areDifferent)
    if (!areDifferent) mutate(values)
  }

  return (
    <AuthForm
      title="Create account"
      question="Already have an account?"
      link={{ to: withNext('/login', next), text: 'Sign in' }}
      button="Create account"
      isPending={isPending}
      error={error}
      onSubmit={register}
    >
      <TextField label="Email" name="email" type="email" autoComplete="username" required errors={fields.email} />
      <TextField
        label="Password"
        name="password"
        type="password"
        autoComplete="new-password"
        required
        hint="At least 8 characters. It cannot be reset, so keep it safe."
        errors={fields.password}
      />
      <TextField
        label="Repeat password"
        name="password_confirmation"
        type="password"
        autoComplete="new-password"
        required
        errors={differs ? ['The two passwords are different.'] : []}
        onChange={() => setDiffers(false)}
      />
    </AuthForm>
  )
}
