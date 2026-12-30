import { expect, test } from '@playwright/test';
import { execFileSync } from 'node:child_process';
import path from 'node:path';

const credentials = { email: process.env.E2E_SUPERADMIN_EMAIL, password: process.env.E2E_SUPERADMIN_PASSWORD };
const configured = process.env.APP_ENV === 'e2e' && process.env.DB_DATABASE === 'radio_rumbo_e2e'
  && Object.values(credentials).every((value) => typeof value === 'string' && value !== '');
const php = process.env.E2E_PHP || 'C:\\Tools\\PHP84\\php.exe';
const fixture = path.resolve('public/assets/img/radio-rumbo-isotype-web.png');
const created = [];

async function login(page) {
  await page.goto('/admin/login/');
  await page.locator('input[name="identifier"]').fill(credentials.email);
  await page.locator('input[name="password"]').fill(credentials.password);
  await page.locator('form[action="/admin/login/"] button[type="submit"]').click();
  await expect(page).toHaveURL(/\/admin\/dashboard\/?$/);
}

test.describe('multimedia de equipo', () => {
  test.skip(!configured, 'Requiere entorno E2E aislado y credenciales Super Admin.');
  test.describe.configure({ mode: 'serial' });

  test.afterAll(() => {
    if (created.length === 0) return;
    execFileSync(php, [path.resolve('tests/e2e/support/cleanup-team.php')], {
      cwd: path.resolve('.'), input: JSON.stringify({ fixtures: created }), env: process.env,
      stdio: ['pipe', 'ignore', 'pipe'],
    });
  });

  test('crea un integrante con foto y verifica la referencia servible', async ({ page }) => {
    const name = `E2E Media Team ${Date.now()}`;
    created.push({ id: 0, name });
    await login(page);
    await page.goto('/admin/team/create/');
    await page.locator('input[name="name"]').fill(name);
    await page.locator('input[name="role"]').fill('Fixture multimedia');
    await page.locator('input[name="image"]').setInputFiles(fixture);
    await page.locator('form.admin-form button[type="submit"]').click();
    await expect(page).toHaveURL(/\/admin\/team\/?$/);
    const row = page.locator('tr', { hasText: name });
    await expect(row).toBeVisible();
    const editUrl = await row.locator('a[href*="/admin/team/edit/"]').getAttribute('href');
    expect(editUrl).toBeTruthy();
    await page.goto(editUrl);
    const imageUrl = await page.locator('input[name="photo_path"]').inputValue();
    expect(imageUrl).toMatch(/^\/uploads\/e2e\/team\//);
    expect((await page.request.get(imageUrl)).headers()['content-type']).toMatch(/^image\//);

    await page.locator('textarea[name="bio"]').fill('Actualización sin reemplazar la fotografía.');
    await page.locator('form.admin-form button[type="submit"]').click();
    await expect(page).toHaveURL(/\/admin\/team\/?$/);
    await page.goto(editUrl);
    await expect(page.locator('input[name="photo_path"]')).toHaveValue(imageUrl);
    await expect(page.locator('textarea[name="bio"]')).toHaveValue('Actualización sin reemplazar la fotografía.');

    await page.locator('input[name="image"]').setInputFiles(fixture);
    await page.locator('form.admin-form button[type="submit"]').click();
    await expect(page).toHaveURL(/\/admin\/team\/?$/);
    await page.goto(editUrl);
    const replacementUrl = await page.locator('input[name="photo_path"]').inputValue();
    expect(replacementUrl).toMatch(/^\/uploads\/e2e\/team\//);
    expect(replacementUrl).not.toBe(imageUrl);
    expect((await page.request.get(replacementUrl)).headers()['content-type']).toMatch(/^image\//);

    await page.locator('input[name="remove_photo"]').check();
    await page.locator('form.admin-form button[type="submit"]').click();
    await expect(page).toHaveURL(/\/admin\/team\/?$/);
    await page.goto(editUrl);
    await expect(page.locator('input[name="photo_path"]')).toHaveValue('');
  });
});
