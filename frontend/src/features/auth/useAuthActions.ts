import { useMutation, useQueryClient } from '@tanstack/react-query'
import { api } from '../../lib/api'
import { clearCart } from '../cart/cartStorage'
import { forgetCheckout } from '../checkout/checkoutStorage'
import { AUTH_MUTATION_KEY, setUser, stopPersonalRequests } from './authCache'
import { announceAuthChange } from './authChannel'
import type { User } from './useUser'

export type SignInValues = { email: string; password: string }
export type RegisterValues = SignInValues & { password_confirmation: string }

export function useSignIn() {
  return useBecomeUser<SignInValues>('/login')
}

/** Needs no password: the server knows the demo buyer (decision 150). */
export function useDemoSignIn() {
  return useBecomeUser<void>('/login/demo')
}

export function useRegister() {
  return useBecomeUser<RegisterValues>('/register')
}

function useBecomeUser<Values>(path: string) {
  const client = useQueryClient()

  return useMutation({
    mutationKey: AUTH_MUTATION_KEY,
    mutationFn: async (values: Values) => {
      await stopPersonalRequests(client)
      return api<User>(path, { method: 'POST', body: values })
    },
    onSuccess: async (user) => {
      await setUser(client, user)
      announceAuthChange()
    },
  })
}

export function useSignOut() {
  const client = useQueryClient()

  return useMutation({
    mutationKey: AUTH_MUTATION_KEY,
    mutationFn: async () => {
      await stopPersonalRequests(client)
      await api('/logout', { method: 'POST' })
    },
    // Only after the server agreed. Otherwise the page would claim something untrue.
    onSuccess: async () => {
      clearCart()
      forgetCheckout()
      await setUser(client, null)
      announceAuthChange()
    },
  })
}
