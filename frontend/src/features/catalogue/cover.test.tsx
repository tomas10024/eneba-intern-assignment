import { render } from '@testing-library/react'
import { expect, test } from 'vitest'
import { Cover } from './Cover'
import { inkFor, motifs, scenes } from './coverArt'

// The same lists as backend/database/seeders/Covers.php: every name the store can send must have a drawing.
const MOTIFS = [
  'axe', 'ball', 'biohazard', 'car', 'castle', 'city', 'crosshair', 'crown', 'cup', 'diamond', 'dice', 'dino',
  'eye', 'fish', 'fist', 'flag', 'flame', 'flashlight', 'ghost', 'gift', 'globe', 'hammer', 'hat', 'heart',
  'hood', 'horns', 'katana', 'mask', 'mountain', 'neon-city', 'pickaxe', 'planet', 'plane', 'portal', 'ring',
  'ship', 'shield', 'skull', 'snowflake', 'sprout', 'star', 'sword', 'tree', 'truck', 'web', 'wolf',
]
const SCENES = ['fantasy', 'burst', 'hills', 'radar', 'forest', 'map', 'blueprint', 'road', 'field', 'fog', 'pixels', 'tiles', 'shine', 'neon', 'sea', 'space', 'sky']

test('every symbol and scene the store can send is drawn', () => {
  expect(Object.keys(motifs).sort()).toEqual([...MOTIFS].sort())
  expect(Object.keys(scenes).sort()).toEqual([...SCENES].sort())

  for (const motif of MOTIFS) {
    const { container, unmount } = render(<Cover cover={{ title: 'Game', color: '#8b1e1e', pattern: SCENES[MOTIFS.indexOf(motif) % SCENES.length], motif }} />)
    const drawing = container.querySelector(`svg[data-motif="${motif}"]`)
    expect(drawing?.querySelectorAll('path, rect, circle, ellipse, polygon, line').length).toBeGreaterThan(1)
    unmount()
  }
})

test('a game without a symbol, a symbol we cannot draw and a banner keep the plain pattern', () => {
  for (const cover of [
    { title: 'Game', color: '#112233', pattern: 'dots' },
    { title: 'Game', color: '#112233', pattern: 'dots', motif: null },
    { title: 'Game', color: '#112233', pattern: 'dots', motif: 'unknown' },
  ]) {
    const { container, unmount } = render(<Cover cover={cover} />)
    expect(container.querySelector('svg')).toBeNull()
    expect(container.querySelector('[style*="radial-gradient"]')).not.toBeNull()
    unmount()
  }
})

test('the symbol is dark on light colours and white on dark ones', () => {
  expect(inkFor('#f3e600')).toBe('#141414')
  expect(inkFor('#8b1e1e')).toBe('#ffffff')
  expect(inkFor('#1b2838')).toBe('#ffffff')
})
