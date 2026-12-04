import { ApiError } from './api'

/** Text for the visitor. Server errors and lost connections get the same one. */
export function messageOf(error: Error): string {
  if (error instanceof ApiError && (error.status < 500 || error.reason)) return error.message
  return 'The server cannot be reached. Please try again.'
}
