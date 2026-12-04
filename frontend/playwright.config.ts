import { defineConfig, devices } from '@playwright/test'

/**
 * Journeys in a real browser (decisions 138 to 140). The built frontend runs on 4173 and forwards
 * API calls to a Laravel with its own seeded database: e2e-api in Docker locally, `php artisan serve` in the check.
 */
const isCheck = Boolean(process.env.CI)

export default defineConfig({
  testDir: './e2e',
  forbidOnly: isCheck,
  // A journey that fails once is a bug or a flaky test, both worth seeing.
  retries: 0,
  reporter: isCheck ? [['github'], ['html', { open: 'never' }]] : [['list']],
  use: {
    baseURL: 'http://localhost:4173',
    trace: 'retain-on-failure',
    screenshot: 'only-on-failure',
  },
  projects: [
    { name: 'desktop', use: { ...devices['Desktop Chrome'] } },
    // Only the main journey again, at phone size (decision 140).
    { name: 'phone', use: { ...devices['Pixel 7'] }, grep: /@phone/ },
  ],
  webServer: {
    command: 'npm run build && npm run preview -- --port 4173 --strictPort',
    url: 'http://localhost:4173',
    reuseExistingServer: !isCheck,
    timeout: 180_000,
    env: { API_TARGET: process.env.API_TARGET ?? 'http://127.0.0.1:8001' },
  },
})
