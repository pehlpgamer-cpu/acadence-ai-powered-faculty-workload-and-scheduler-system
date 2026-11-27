import { expect, test } from '@playwright/test'

test('a rejected publish lists every scheduling issue and keeps the draft visible', async ({ page }) => {
  const version = { id: 1, version: 1, status: 'draft', published_at: null }
  const term = {
    id: 'term-1', academic_year: '2026-2027', semester: 1, status: 'active',
    start_date: '2026-08-10', end_date: '2026-12-18', archived_at: null,
  }
  const issues = [
    'IT101 for BSIT 1-F1 needs 120 more minutes per week (0 of 120 scheduled).',
    'IT102 for BSIT 1-F1 needs 180 more minutes per week (0 of 180 scheduled).',
  ]
  await page.addInitScript(() => sessionStorage.setItem('token', 'test-token'))
  await page.route('**/api/v1/auth/me', (route) => route.fulfill({ json: { data: {
    id: 1, name: 'Registrar', email: 'registrar@example.com', roles: ['registrar'],
    permissions: ['academic-terms.index', 'schedule-versions.index', 'schedule-versions.publish'],
  } } }))
  await page.route('**/api/v1/academic-terms?*', (route) =>
    route.fulfill({ json: { data: [term], last_page: 1 } }),
  )
  const versions = `**/api/v1/academic-terms/${term.id}/schedule-versions`
  await page.route(`${versions}?*`, (route) =>
    route.fulfill({ json: { data: [version], last_page: 1 } }),
  )
  await page.route(`${versions}/1`, (route) =>
    route.fulfill({ json: { ...version, snapshot: { entries: [], faculty_workloads: [] } } }),
  )
  await page.route(`${versions}/1/publish`, (route) => route.fulfill({
    status: 422,
    json: { errors: { course_offerings: issues } },
  }))

  await page.goto('/schedule-versions')
  await page.getByRole('button', { name: 'Review draft' }).click()
  await page.getByRole('button', { name: 'Publish', exact: true }).click()
  await page.getByRole('dialog', { name: 'Publish workload?' }).getByRole('button', { name: 'Publish' }).click()

  const alert = page.getByRole('alert').filter({ hasText: 'Unable to publish this draft.' })
  await expect(alert.getByRole('listitem')).toHaveText(issues)
  await expect(page.getByRole('cell', { name: /^draft$/i })).toBeVisible()
})
