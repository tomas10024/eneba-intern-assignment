import { beforeEach, expect, test, vi } from 'vitest'
import { guestId } from './guest'

beforeEach(() => localStorage.clear())

test('one ID per browser, kept in storage', () => {
  const id = guestId()
  expect(id).toMatch(/^[0-9a-f-]{36}$/)
  expect(guestId()).toBe(id)
  expect(localStorage.getItem('ameba.guest')).toBe(id)
})

test('a changed stored value is replaced', () => {
  localStorage.setItem('ameba.guest', 'not an ID')
  expect(guestId()).toMatch(/^[0-9a-f-]{36}$/)
})

test('blocked storage gives one ID for as long as the page is open', () => {
  vi.spyOn(Storage.prototype, 'getItem').mockImplementation(() => {
    throw new DOMException('blocked')
  })
  const id = guestId()
  expect(id).toMatch(/^[0-9a-f-]{36}$/)
  expect(guestId()).toBe(id)
})
