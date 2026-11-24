import { test, expect, type Page } from '@playwright/test'

const ADMIN_PERMISSIONS = [
  'buildings.index',
  'buildings.show',
  'buildings.create',
  'buildings.update',
  'buildings.delete',
]

/** Mirrors GET /api/v1/auth/me (AuthController@me). */
async function mockMe(page: Page, permissions = ADMIN_PERMISSIONS, roles = ['registrar']) {
  await page.route('**/api/v1/academic-terms**', (route) =>
    route.fulfill({ json: { data: [], current_page: 1, last_page: 1, total: 0 } }),
  )
  await page.route('**/api/v1/auth/me', (route) =>
    route.fulfill({
      json: {
        data: { id: 1, name: 'Admin', email: 'admin@email.com', roles, permissions },
        message: 'User retrieved',
        status: 200,
      },
    }),
  )
}

test('login validates input and signs in', async ({ page }) => {
  await mockMe(page)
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
  await expect(page.getByText('Enter a valid email')).toBeVisible()
  await expect(page.getByText('Password is required')).toBeVisible()
  await page.getByLabel('Email').fill('admin@example.com')
  await page.getByLabel('Password', { exact: true }).fill('password')
  await page.getByRole('button', { name: 'Sign in' }).click()
  await expect(page).toHaveURL(/\/dashboard(?:\?|$)/)
  await page.getByRole('link', { name: 'Buildings', exact: true }).click()
  await expect(page.getByText('No buildings found.')).toBeVisible()
})

test('building create, search, pagination, edit and delete', async ({
  page,
}) => {
  await mockMe(page)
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
  await page.getByRole('dialog', { name: 'Delete building?' }).getByRole('button', { name: 'Delete', exact: true }).click()
  await expect(page.getByText('No buildings found.')).toBeVisible()
})

test('registration validates passwords and creates an account', async ({
  page,
}) => {
  await mockMe(page)
  await page.route('**/api/v1/auth/register', (route) =>
    route.fulfill({ json: { data: { access_token: 'test-token' } } }),
  )
  await page.route('**/api/v1/buildings**', (route) =>
    route.fulfill({
      json: { data: [], current_page: 1, last_page: 1, total: 0 },
    }),
  )
  await page.goto('/register')
  await page.getByLabel('First name', { exact: true }).fill('Jane')
  await page.getByLabel('Last name', { exact: true }).fill('Doe')
  await page.getByLabel('Email').fill('jane@example.com')
  await page.getByLabel('Password', { exact: true }).fill('short')
  await page.getByLabel('Confirm password').fill('short')
  await page.getByRole('button', { name: 'Create account' }).click()
  await expect(page.getByRole('alert')).toContainText('15–64')
  await page.getByLabel('Password', { exact: true }).fill('StrongPassword123!')
  await page.getByLabel('Confirm password').fill('StrongPassword123!')
  await page.getByRole('button', { name: 'Create account' }).click()
  await expect(page).toHaveURL(/\/dashboard(?:\?|$)/)
})

test('read-only roles do not see create, edit or delete actions', async ({
  page,
}) => {
  await mockMe(page, ['buildings.index', 'buildings.show'], ['professor'])
  await page.addInitScript(() => sessionStorage.setItem('token', 'test-token'))
  await page.route('**/api/v1/buildings**', (route) =>
    route.fulfill({
      json: {
        data: [{ id: '1', name: 'Library', floors: 2, rooms: 10, google_map_link: null }],
        current_page: 1,
        last_page: 1,
        total: 1,
      },
    }),
  )
  await page.goto('/buildings')
  await expect(page.getByRole('cell', { name: 'Library', exact: true })).toBeVisible()
  await expect(page.getByRole('button', { name: 'Add building' })).toHaveCount(0)
  await expect(page.getByRole('button', { name: /^Edit/ })).toHaveCount(0)
  await expect(page.getByRole('button', { name: /^Delete/ })).toHaveCount(0)
})

test('server validation errors show under the matching field', async ({
  page,
}) => {
  await mockMe(page)
  await page.addInitScript(() => sessionStorage.setItem('token', 'test-token'))
  await page.route('**/api/v1/buildings**', (route) =>
    route.request().method() === 'POST'
      ? route.fulfill({
          status: 422,
          json: {
            message: 'The name has already been taken.',
            errors: { name: ['The name has already been taken.'] },
          },
        })
      : route.fulfill({
          json: { data: [], current_page: 1, last_page: 1, total: 0 },
        }),
  )
  await page.goto('/buildings')
  await page.getByRole('button', { name: 'Add building' }).click()
  await page.getByLabel('Name', { exact: true }).fill('Library')
  await page.getByRole('button', { name: 'Save building' }).click()
  await expect(page.getByText('The name has already been taken.')).toBeVisible()
})

test('side nav shows allowed links, marks active page and signs out', async ({
  page,
}) => {
  await mockMe(page)
  await page.addInitScript(() => sessionStorage.setItem('token', 'test-token'))
  await page.route('**/api/v1/buildings**', (route) =>
    route.fulfill({ json: { data: [], current_page: 1, last_page: 1, total: 0 } }),
  )
  await page.route('**/api/v1/auth/logout', (route) =>
    route.fulfill({ json: { message: 'Successfully logged out' } }),
  )
  await page.goto('/buildings')
  const nav = page.getByRole('link', { name: 'Buildings', exact: true }).and(page.locator('a[href="/buildings"]'))
  await expect(nav).toHaveAttribute('aria-current', 'page')
  await page.getByRole('link', { name: 'About', exact: true }).click()
  await expect(page).toHaveURL(/about/)
  await expect(page.getByRole('heading', { name: 'About Acadence' })).toBeVisible()
  await page.getByRole('button', { name: 'Account menu' }).click()
  await page.getByRole('menuitem', { name: 'Sign out' }).click()
  await expect(page).toHaveURL(/login/)
})
