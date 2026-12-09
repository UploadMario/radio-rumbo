import { expect, test } from '@playwright/test';

const email = process.env.E2E_EDITORIAL_EMAIL;
const password = process.env.E2E_EDITORIAL_PASSWORD;
const configured = typeof email === 'string' && email !== '' && typeof password === 'string' && password !== '';
const authRequired = process.env.E2E_AUTH_REQUIRED === '1';

if (authRequired && !configured) {
  throw new Error('La suite autenticada requiere E2E_EDITORIAL_* cuando E2E_AUTH_REQUIRED=1.');
}

test.describe('rol Editorial E2E', () => {
  test.skip(!configured, 'Requiere E2E_EDITORIAL_EMAIL y E2E_EDITORIAL_PASSWORD protegidos externamente.');

  test('solo ve dashboard y noticias', async ({ page }) => {
    await page.goto('/admin/login/');
    await page.locator('input[name="identifier"]').fill(email);
    await page.locator('input[name="password"]').fill(password);
    await page.locator('form[action="/admin/login/"]').locator('button[type="submit"]').click();
    await expect(page).toHaveURL(/\/admin\/dashboard\/?$/);
    await expect(page.locator('#admin-navigation a[href="/admin/news/"]')).toBeVisible();
    await expect(page.locator('#admin-navigation a[href="/admin/programs/"]')).toHaveCount(0);
    await expect(page.locator('#admin-navigation a[href="/admin/banners/"]')).toHaveCount(0);

    const denied = await page.goto('/admin/programs/');
    expect(denied?.status()).toBe(403);
    const news = await page.goto('/admin/news/');
    expect(news?.status()).toBe(200);
  });
});
