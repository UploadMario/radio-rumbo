import { expect, test } from '@playwright/test';
import { execFileSync } from 'node:child_process';
import path from 'node:path';

const credentials = {
  superAdmin: { email: process.env.E2E_SUPERADMIN_EMAIL, password: process.env.E2E_SUPERADMIN_PASSWORD },
  admin: { email: process.env.E2E_ADMIN_EMAIL, password: process.env.E2E_ADMIN_PASSWORD },
  editorial: { email: process.env.E2E_EDITORIAL_EMAIL, password: process.env.E2E_EDITORIAL_PASSWORD },
};
const authRequired = process.env.E2E_AUTH_REQUIRED === '1';
const configured = Object.values(credentials).every((account) => (
  typeof account.email === 'string' && account.email !== ''
  && typeof account.password === 'string' && account.password !== ''
)) && authRequired;
const php = process.env.E2E_PHP || 'C:\\Tools\\PHP84\\php.exe';
const fixtureHelper = path.resolve('tests/e2e/support/authorization-fixtures.php');

function runFixture(payload) {
  const output = execFileSync(php, [fixtureHelper], {
    cwd: path.resolve('.'),
    input: JSON.stringify(payload),
    env: process.env,
    encoding: 'utf8',
    stdio: ['pipe', 'pipe', 'pipe'],
  }).trim();
  return output === '' ? null : JSON.parse(output);
}

function uniqueLabel() {
  return `E2E-AUTH-${Date.now()}${Math.floor(Math.random() * 100000)}`;
}

if (authRequired && !configured) {
  throw new Error('La matriz RBAC requiere credenciales E2E de Super Admin, Admin y Editorial.');
}

const matrix = {
  superAdmin: {
    allowed: ['/admin/settings/', '/admin/programs/', '/admin/team/', '/admin/banners/', '/admin/urgent-notices/', '/admin/news/'],
    denied: [{ path: '/admin/messages/', status: 404 }],
  },
  admin: {
    allowed: ['/admin/programs/', '/admin/team/', '/admin/banners/', '/admin/urgent-notices/'],
    denied: [
      { path: '/admin/settings/', status: 403 },
      { path: '/admin/news/', status: 403 },
      { path: '/admin/messages/', status: 404 },
    ],
  },
  editorial: {
    allowed: ['/admin/news/'],
    denied: [
      { path: '/admin/settings/', status: 403 },
      { path: '/admin/programs/', status: 403 },
      { path: '/admin/team/', status: 403 },
      { path: '/admin/banners/', status: 403 },
      { path: '/admin/urgent-notices/', status: 403 },
      { path: '/admin/messages/', status: 404 },
    ],
  },
};

const dashboardExpectations = {
  superAdmin: {
    links: ['/admin/news/', '/admin/programs/', '/admin/team/', '/admin/banners/', '/admin/urgent-notices/'],
    quickActions: ['/admin/news/create/', '/admin/programs/create/', '/admin/team/create/', '/admin/banners/create/', '/admin/urgent-notices/create/'],
    metrics: ['Noticias en gestión', 'Programas activos', 'Integrantes activos', 'Banners activos', 'Avisos activos'],
  },
  admin: {
    links: ['/admin/programs/', '/admin/team/', '/admin/banners/', '/admin/urgent-notices/'],
    quickActions: ['/admin/programs/create/', '/admin/team/create/', '/admin/banners/create/', '/admin/urgent-notices/create/'],
    metrics: ['Programas activos', 'Integrantes activos', 'Banners activos', 'Avisos activos'],
  },
  editorial: {
    links: ['/admin/news/'],
    quickActions: ['/admin/news/create/'],
    metrics: ['Noticias en gestión'],
  },
};

async function login(page, account) {
  await page.goto('/admin/login/');
  await page.locator('input[name="identifier"]').fill(account.email);
  await page.locator('input[name="password"]').fill(account.password);
  await page.locator('form[action="/admin/login/"] button[type="submit"]').click();
  await expect(page).toHaveURL(/\/admin\/dashboard\/?$/);
}

test.describe('matriz RBAC administrativa E2E', () => {
  test.skip(!configured, 'Requiere E2E_AUTH_REQUIRED=1 y credenciales externas de los tres roles.');

  for (const role of Object.keys(matrix)) {
    test(`${role} respeta accesos GET de la matriz`, async ({ page }) => {
      await login(page, credentials[role]);

      await page.goto('/admin/dashboard/');
      await expect(page.locator('.admin-stats')).toBeVisible();
      await expect(page.locator('.dashboard-actions')).toBeVisible();
      await expect(page.locator('.dashboard-list')).toBeVisible();
      await expect(page.locator('.module-links')).toBeVisible();
      await expect(page.getByRole('heading', { name: 'Publicación y vigencia' })).toBeVisible();
      for (const route of dashboardExpectations[role].links) {
        await expect(page.locator(`.module-links a[href="${route}"]`)).toHaveCount(1);
      }
      for (const route of dashboardExpectations[role].quickActions) {
        await expect(page.locator(`.dashboard-actions a[href="${route}"]`)).toHaveCount(1);
      }
      for (const label of dashboardExpectations[role].metrics) {
        await expect(page.locator('.admin-stats').getByText(label, { exact: true })).toHaveCount(1);
      }
      const restrictedLinks = ['/admin/news/', '/admin/programs/', '/admin/team/', '/admin/banners/', '/admin/urgent-notices/']
        .filter((route) => !dashboardExpectations[role].links.includes(route));
      for (const route of restrictedLinks) {
        await expect(page.locator(`.module-links a[href="${route}"]`)).toHaveCount(0);
      }
      const restrictedMetrics = ['Noticias en gestión', 'Programas activos', 'Integrantes activos', 'Banners activos', 'Avisos activos']
        .filter((label) => !dashboardExpectations[role].metrics.includes(label));
      for (const label of restrictedMetrics) {
        await expect(page.locator('.admin-stats').getByText(label, { exact: true })).toHaveCount(0);
      }
      for (const route of matrix[role].allowed) {
        await expect(page.locator(`#admin-navigation a[href="${route}"]`)).toHaveCount(1);
      }
      for (const route of [...matrix[role].denied, { path: '/admin/settings/' }, { path: '/admin/news/' }, { path: '/admin/programs/' }, { path: '/admin/team/' }, { path: '/admin/banners/' }, { path: '/admin/urgent-notices/' }]) {
        if (!matrix[role].allowed.includes(route.path)) {
          await expect(page.locator(`#admin-navigation a[href="${route.path}"]`)).toHaveCount(0);
        }
      }

      for (const route of matrix[role].allowed) {
        const response = await page.goto(route);
        expect(response?.status(), `${role} debería acceder a ${route}`).toBe(200);
      }
      for (const route of matrix[role].denied) {
        const response = await page.goto(route.path);
        expect(response?.status(), `${role} debería recibir ${route.status} en ${route.path}`).toBe(route.status);
      }
    });
  }

  test('Admin rechaza POST de Noticias incluso con CSRF válido', async ({ page }) => {
    const label = uniqueLabel();
    const fixture = runFixture({ action: 'create', kind: 'news', label });
    const id = Number(fixture?.id || 0);
    expect(id).toBeGreaterThan(0);
    try {
      await login(page, credentials.admin);
      await page.goto('/admin/programs/create/');
      const token = await page.locator('#contenido input[name="_csrf_token"]').inputValue();
      const before = runFixture({ action: 'read', kind: 'news', label, id });
      expect(before?.id).toBe(id);
      expect(before?.title).toBe(label);
      expect(before?.status).toBe('draft');
      const response = await page.request.post('/admin/news/', {
        form: { _csrf_token: token, _action: 'archive', id: String(id) },
      });
      expect(response.status()).toBe(403);
      const after = runFixture({ action: 'read', kind: 'news', label, id });
      expect(after?.id).toBe(id);
      expect(after?.title).toBe(label);
      expect(after?.status).toBe('draft');
      expect(after).toEqual(before);
    } finally {
      runFixture({ action: 'delete', kind: 'news', label, id });
    }
  });

  test('Editorial rechaza POST de Programación incluso con CSRF válido', async ({ page }) => {
    const label = uniqueLabel();
    const fixture = runFixture({ action: 'create', kind: 'program', label });
    const id = Number(fixture?.id || 0);
    expect(id).toBeGreaterThan(0);
    try {
      await login(page, credentials.editorial);
      await page.goto('/admin/news/create/');
      const token = await page.locator('#contenido input[name="_csrf_token"]').inputValue();
      const before = runFixture({ action: 'read', kind: 'program', label, id });
      expect(before?.id).toBe(id);
      expect(before?.name).toBe(label);
      expect(before?.is_active).toBe(1);
      const response = await page.request.post('/admin/programs/', {
        form: { _csrf_token: token, _action: 'archive', id: String(id) },
      });
      expect(response.status()).toBe(403);
      const after = runFixture({ action: 'read', kind: 'program', label, id });
      expect(after?.id).toBe(id);
      expect(after?.name).toBe(label);
      expect(after?.is_active).toBe(1);
      expect(after).toEqual(before);
    } finally {
      runFixture({ action: 'delete', kind: 'program', label, id });
    }
  });

  test('Admin puede filtrar la programación sin perder acciones', async ({ page }) => {
    const label = `E2E-AUTH-${Date.now()}`;
    const fixture = runFixture({ action: 'create', kind: 'program', label });
    const id = Number(fixture?.id || 0);
    expect(id).toBeGreaterThan(0);
    try {
      await login(page, credentials.admin);
      await page.goto('/admin/programs/');
      const filter = page.locator('[data-admin-filter]');
      await expect(filter).toHaveAccessibleName('Buscar programación');
      const firstRow = page.locator('[data-admin-row]', { hasText: label });
      await expect(firstRow).toBeVisible();
      const searchTerm = (await firstRow.getAttribute('data-search-text')) || '';
      expect(searchTerm.toLowerCase()).toContain(label.toLowerCase());
      await filter.fill(label);
      await expect(page.locator('[data-admin-row][data-filter-hidden="false"]', { hasText: label })).toHaveCount(1);
      await expect(page.locator('[data-admin-count="program-table"]')).toContainText('resultado');
      await page.locator('[data-admin-filter-select="day"]').selectOption('monday');
      await expect(page.locator('[data-admin-row][data-filter-hidden="false"]', { hasText: label })).toHaveCount(1);
      await page.locator('[data-admin-filter-select="status"]').selectOption('inactive');
      await expect(page.locator('[data-admin-row][data-filter-hidden="false"]')).toHaveCount(0);
      await filter.fill('sin-coincidencias-04e7');
      await expect(page.locator('[data-admin-row][data-filter-hidden="false"]')).toHaveCount(0);
    } finally {
      runFixture({ action: 'delete', kind: 'program', label, id });
    }
  });
});
