import { test, expect } from '@playwright/test'

test('login validates input and signs in', async ({ page }) => {
  await page.route('**/api/v1/auth/login', (route) =>
    route.fulfill({ json: { data: { access_token: 'test-token' } } }),
  )
  await page.route('**/api/v1/buildings**', (route) =>
    route.fulfill({
      json: { data: [], current_page: 1, last_page: 1, total: 0 },
    }),
  )
  await page.goto('/login')
  await page.getByRole('button', { name: 'Sign in' }).click()
  await expect(page.getByRole('alert')).toContainText('valid email')
  await page.getByLabel('Email').fill('admin@example.com')
  await page.getByLabel('Password').fill('password')
  await page.getByRole('button', { name: 'Sign in' }).click()
  await expect(page).toHaveURL(/buildings/)
  await expect(page.getByText('No buildings found.')).toBeVisible()
})

test('building create, search, pagination, edit and delete', async ({
  page,
}) => {
  await page.addInitScript(() => sessionStorage.setItem('token', 'test-token'))
  let buildings = [
    {
      id: '1',
      name: 'Library',
      floors: 2,
      rooms: 10,
      google_map_link: null as string | null,
    },
  ]
  await page.route('**/api/v1/buildings**', async (route) => {
    const request = route.request()
    const url = new URL(request.url())
    const method = request.method()
    if (method === 'POST')
      buildings.push({ id: '2', ...request.postDataJSON() })
    if (method === 'PATCH')
      buildings = buildings.map((b) =>
        b.id === '2' ? { ...b, ...request.postDataJSON() } : b,
      )
    if (method === 'DELETE') buildings = buildings.filter((b) => b.id !== '2')
    if (method !== 'GET') return route.fulfill({ json: {} })
    const filtered = buildings.filter((b) =>
      b.name
        .toLowerCase()
        .includes((url.searchParams.get('filter[name]') || '').toLowerCase()),
    )
    const current = Number(url.searchParams.get('page') || 1)
    return route.fulfill({
      json: {
        data: filtered.slice(current - 1, current),
        current_page: current,
        last_page: Math.max(1, filtered.length),
        total: filtered.length,
      },
    })
  })
  await page.goto('/buildings')
  await expect(
    page.getByRole('cell', { name: 'Library', exact: true }),
  ).toBeVisible()
  await page.getByRole('button', { name: 'Add building' }).click()
  await page.getByLabel('Name', { exact: true }).fill('Science')
  await page.getByRole('button', { name: 'Save building' }).click()
  await expect(page.getByText('2 buildings')).toBeVisible()
  await page.getByRole('button', { name: 'Next' }).click()
  await expect(
    page.getByRole('cell', { name: 'Science', exact: true }),
  ).toBeVisible()
  await page.getByRole('button', { name: 'Edit Science' }).click()
  await page.getByLabel('Name', { exact: true }).fill('Science Hall')
  await page.getByRole('button', { name: 'Save building' }).click()
  await expect(
    page.getByRole('cell', { name: 'Science Hall', exact: true }),
  ).toBeVisible()
  await page.getByLabel('Search buildings').fill('Science')
  await expect(page.getByText('1 buildings')).toBeVisible()
  await page.getByRole('button', { name: 'Delete Science Hall' }).click()
  await page.getByRole('button', { name: 'Delete building' }).click()
  await expect(page.getByText('No buildings found.')).toBeVisible()
})

test('registration validates passwords and creates an account', async ({
  page,
}) => {
  await page.route('**/api/v1/auth/register', (route) =>
    route.fulfill({ json: { data: { access_token: 'test-token' } } }),
  )
  await page.route('**/api/v1/buildings**', (route) =>
    route.fulfill({
      json: { data: [], current_page: 1, last_page: 1, total: 0 },
    }),
  )
  await page.goto('/register')
  await page.getByLabel('Name', { exact: true }).fill('Jane Doe')
  await page.getByLabel('Email').fill('jane@example.com')
  await page.getByLabel('Password', { exact: true }).fill('short')
  await page.getByLabel('Confirm password').fill('short')
  await page.getByRole('button', { name: 'Create account' }).click()
  await expect(page.getByRole('alert')).toContainText('15–64')
  await page.getByLabel('Password', { exact: true }).fill('StrongPassword123!')
  await page.getByLabel('Confirm password').fill('StrongPassword123!')
  await page.getByRole('button', { name: 'Create account' }).click()
  await expect(page).toHaveURL(/buildings/)
})
