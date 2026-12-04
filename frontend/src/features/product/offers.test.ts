import { expect, test } from 'vitest'
import { ratingWord } from './offers'

test.each([
  [10, 'Superb'],
  [9.7, 'Superb'],
  [9.69, 'Excellent'],
  [9, 'Excellent'],
  [8.5, 'Very good'],
  [7, 'Good'],
  [6.99, 'Fair'],
  [0, 'Fair'],
])('a seller rated %s is "%s"', (rating, word) => {
  expect(ratingWord(rating)).toBe(word)
})
