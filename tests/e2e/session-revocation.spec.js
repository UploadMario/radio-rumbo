import { expect, test } from '@playwright/test';
import { execFileSync } from 'node:child_process';
import path from 'node:path';

const isolated = process.env.APP_ENV === 'e2e' && process.env.DB_DATABASE === 'radio_rumbo_e2e';
const adminCredentials = {
  email: process.env.E2E_ADMIN_EMAIL,
  password: process.env.E2E_ADMIN_PASSWORD,
};
const configured = isolated && process.env.E2E_AUTH_REQUIRED === '1'
  && Object.values(adminCredentials).every((value) => typeof value === 'string' && value !== '');
const php = process.env.E2E_PHP || 'C:\\Tools\\PHP84\\php.exe';
const helper = path.resolve('tests/e2e/support/session-fixtures.php');

function runFixture(payload) {
  const output = execFileSync(php, [helper], {
    cwd: path.resolve('.'),
    input: JSON.stringify(payload),
    env: process.env,
    encoding: 'utf8',
    stdio: ['pipe', 'pipe', 'pipe'],
  }).trim();
  return output === '' ? null : JSON.parse(output);
}

function createFixture(role = 'Admin') {
  const suffix = `${Date.now()}-${Math.random().toString(36).slice(2, 8)}`;
  const fixture = {
    id: 0,
    email: `e2e-session-${suffix}@radiorumbo.test`,
    password: `Fixture-${suffix}-only`,
  };
  const result = runFixture({ action: 'create', email: fixture.email, password: fixture.password, role });
  fixture.id = Number(result?.id || 0);
  if (!Number.isInteger(fixture.id) || fixture.id < 1) {
    throw new Error('No se pudo crear el fixture temporal de sesión.');
  }
  return fixture;
}

async function login(page, fixture) {
  await page.goto('/admin/login/');
  await page.locator('input[name="identifier"]').fill(fixture.email);
  await page.locator('input[name="password"]').fill(fixture.password);
  await page.locator('form[action="/admin/login/"] button[type="submit"]').click();
  await expect(page).toHaveURL(/\/admin\/dashboard\/?$/);
}

test.describe('revocación de sesiones E2E', () => {
  test.skip(!configured, 'Requiere APP_ENV=e2e, radio_rumbo_e2e y credenciales Admin externas.');
  test('aplica un cambio de rol durante la sesión activa', async ({ page }) => {
    const fixture = createFixture();
    try {
      await login(page, fixture);
      runFixture({ action: 'set-role', id: fixture.id, email: fixture.email, role: 'Editorial' });

      const programs = await page.goto('/admin/programs/');
      expect(programs?.status()).toBe(403);
      const news = await page.goto('/admin/news/');
      expect(news?.status()).toBe(200);
    } finally {
      runFixture({ action: 'delete', id: fixture.id, email: fixture.email });
    }
  });

  test('invalida la sesión cuando la cuenta se desactiva', async ({ page }) => {
    const fixture = createFixture();
    try {
      await login(page, fixture);
      runFixture({ action: 'set-status', id: fixture.id, email: fixture.email, status: 'archived' });

      await page.goto('/admin/dashboard/');
      await expect(page).toHaveURL(/\/admin\/login\/?$/);
    } finally {
      runFixture({ action: 'delete', id: fixture.id, email: fixture.email });
    }
  });
});
