import { expect, test, type Page } from '@playwright/test'

/**
 * What a buyer does most (decision 140), in a real browser against a real Laravel and Postgres.
 * Every run makes new accounts, so runs never depend on each other.
 */
const PASSWORD = 'amoeba river 42'
const GAME = 'Elden Ring (PC) Steam Key GLOBAL'

const newEmail = () => `buyer-${Date.now()}-${Math.random().toString(36).slice(2, 8)}@example.com`

async function search(page: Page, text: string) {
  const box = page.getByRole('combobox', { name: 'Search' })
  // On a phone the box opens from an icon.
  if (!(await box.isVisible())) await page.getByRole('button', { name: 'Search' }).click()
  await box.fill(text)
  await box.press('Enter')
}

async function register(page: Page, email: string) {
  // The sign-in form has an Email field too: wait for the right page before typing.
  await expect(page.getByRole('heading', { level: 1, name: 'Create account' })).toBeVisible()
  await page.getByLabel('Email').fill(email)
  await page.getByLabel('Password', { exact: true }).fill(PASSWORD)
  await page.getByLabel('Repeat password').fill(PASSWORD)
  await page.getByRole('button', { name: 'Create account' }).click()
}

test('search with a typo, buy, register, pay, reveal the key and find it in the orders @phone', async ({ page }) => {
  await page.goto('/')
  await search(page, 'eldn ring')
  await expect(page.getByRole('heading', { level: 1, name: "Results for 'eldn ring'" })).toBeVisible()

  await page.getByRole('link', { name: GAME }).first().click()
  await expect(page.getByRole('heading', { level: 1, name: GAME })).toBeVisible()
  await page.getByRole('button', { name: /^Buy now from / }).first().click()

  await expect(page.getByRole('heading', { level: 1, name: 'Cart' })).toBeVisible()
  await page.getByRole('link', { name: 'Proceed to checkout' }).click()

  // A guest is asked to sign in first, and comes back to the checkout after creating an account.
  await page.getByRole('link', { name: 'Create account' }).click()
  await register(page, newEmail())
  await expect(page.getByRole('heading', { level: 1, name: 'Payment' })).toBeVisible()
  await expect(page.getByRole('radio', { name: /Simulated payment/ })).toBeChecked()
  await page.getByRole('button', { name: 'Continue' }).click()

  await expect(page.getByRole('heading', { name: 'Simulated payment' })).toBeVisible()
  await page.getByRole('button', { name: /^Pay €/ }).click()

  await expect(page.getByRole('heading', { level: 1, name: 'Get your product' })).toBeVisible()
  await page.getByRole('button', { name: 'Reveal key' }).click()
  await expect(page.locator('code')).toHaveText(/\S{10,}/)

  await page.getByRole('link', { name: 'All orders' }).click()
  const order = page.getByRole('listitem').filter({ hasText: GAME })
  await expect(order).toContainText('Complete')

  // The cart was emptied by the purchase.
  await page.getByRole('link', { name: 'Cart', exact: true }).click()
  await expect(page.getByRole('heading', { name: 'Your cart is empty' })).toBeVisible()
})

test('sign out and sign in again', async ({ page }) => {
  const email = newEmail()
  await page.goto('/register')
  await register(page, email)
  await expect(page.getByText(email)).toBeVisible()

  await page.getByRole('button', { name: 'Sign out' }).click()
  await page.getByRole('link', { name: 'Sign in' }).click()
  await expect(page.getByRole('heading', { level: 1, name: 'Sign in' })).toBeVisible()
  await page.getByLabel('Email').fill(email)
  await page.getByLabel('Password').fill(PASSWORD)
  await page.getByRole('button', { name: 'Sign in', exact: true }).click()

  await expect(page.getByText(email)).toBeVisible()
  await page.getByRole('link', { name: 'Orders', exact: true }).click()
  await expect(page.getByText('No orders here yet.')).toBeVisible()
})

test('the demo buyer gets in with one click, and search suggestions open with the keyboard', async ({ page }) => {
  // Decision 150: the shared demo buyer already has a finished order.
  await page.goto('/login')
  await page.getByRole('button', { name: 'Sign in as demo buyer' }).click()
  await expect(page.getByText('demo@example.com')).toBeVisible()
  await page.getByRole('link', { name: 'Orders', exact: true }).click()
  await expect(page.getByRole('listitem').filter({ hasText: 'Elden Ring' }).first()).toContainText('Complete')

  // Decision 151: Down highlights the first suggestion while typing goes on in the box, Enter opens it.
  const box = page.getByRole('combobox', { name: 'Search' })
  await box.fill('eldn ring')
  await expect(page.getByRole('option').first()).toBeVisible()
  await box.press('ArrowDown')
  await expect(page.getByRole('option').first()).toHaveAttribute('aria-selected', 'true')
  await box.press('Enter')
  await expect(page.getByRole('heading', { level: 1, name: "Results for 'Elden Ring'" })).toBeVisible()
})

test('the home page blocks load, and an opened product appears in "Recently viewed"', async ({ page }) => {
  await page.goto('/')
  for (const title of ['Shop by type and platform', 'Recommended for you', 'Top games', 'Best deals', 'Best selling gift cards', 'Categories']) {
    const block = page.getByRole('region', { name: title })
    await expect(block).toBeVisible()
    await expect(block.getByRole('link').first()).toBeVisible()
  }
  await expect(page.getByRole('region', { name: 'Recently viewed' })).toHaveCount(0)

  const topGames = page.getByRole('region', { name: 'Top games' })
  const title = (await topGames.getByRole('heading', { level: 3 }).first().textContent())!
  await topGames.getByRole('link', { name: title, exact: true }).first().click()
  await expect(page.getByRole('heading', { level: 1, name: title })).toBeVisible()

  await page.getByRole('link', { name: 'Ameba home' }).click()
  await expect(page.getByRole('region', { name: 'Recently viewed' }).getByRole('heading', { name: title })).toBeVisible()
})
