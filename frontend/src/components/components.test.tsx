import { act, fireEvent, render, screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { expect, test, vi } from 'vitest'
import { trackRequest } from '../lib/pendingRequests'
import { Slider } from './Slider'
import { WakingUpNotice } from './WakingUpNotice'

test('a request slower than 4 seconds shows that the server is waking up, until it ends', () => {
  vi.useFakeTimers()
  try {
    render(<WakingUpNotice />)
    const finishFast = trackRequest()
    const finishSlow = trackRequest()
    act(() => finishFast())
    act(() => vi.advanceTimersByTime(4000))
    expect(screen.getByRole('status')).toHaveTextContent('The server is waking up')

    act(() => finishSlow())
    expect(screen.queryByRole('status')).not.toBeInTheDocument()
    // Ending twice changes nothing.
    act(() => finishSlow())
    expect(screen.queryByRole('status')).not.toBeInTheDocument()
  } finally {
    vi.useRealTimers()
  }
})

test('the slider shows only the arrows that can move, and an arrow moves almost one width', async () => {
  render(
    <Slider label="Top games">
      <li>One</li>
      <li>Two</li>
    </Slider>,
  )
  const row = screen.getByRole('list', { name: 'Top games' })
  expect(screen.queryByRole('button')).not.toBeInTheDocument()

  const scrollBy = vi.fn()
  Object.assign(row, { scrollBy })
  Object.defineProperties(row, { clientWidth: { value: 1000 }, scrollWidth: { value: 3000 }, scrollLeft: { value: 0, writable: true } })
  fireEvent(window, new Event('resize'))
  expect(screen.queryByRole('button', { name: 'Previous: Top games' })).not.toBeInTheDocument()

  await userEvent.click(screen.getByRole('button', { name: 'Next: Top games' }))
  expect(scrollBy).toHaveBeenCalledWith({ left: 900, behavior: 'smooth' })

  row.scrollLeft = 2000
  fireEvent.scroll(row)
  expect(screen.queryByRole('button', { name: 'Next: Top games' })).not.toBeInTheDocument()
  await userEvent.click(screen.getByRole('button', { name: 'Previous: Top games' }))
  expect(scrollBy).toHaveBeenLastCalledWith({ left: -900, behavior: 'smooth' })
})
