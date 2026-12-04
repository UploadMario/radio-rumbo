import { expect, test } from '@playwright/test';
import { execFileSync } from 'node:child_process';
import path from 'node:path';

const credentials = {
  email: process.env.E2E_SUPERADMIN_EMAIL,
  password: process.env.E2E_SUPERADMIN_PASSWORD,
};
const configured = Object.values(credentials).every((value) => typeof value === 'string' && value !== '');
const isolated = process.env.APP_ENV === 'e2e' && process.env.DB_DATABASE === 'radio_rumbo_e2e';
const authenticated = configured && isolated;
const fixture = path.resolve('public/assets/img/radio-rumbo-claim.png');
const php = process.env.E2E_PHP || 'C:\\Tools\\PHP84\\php.exe';
const createdTitles = [];

async function login(page) {
  await page.goto('/admin/login/');
  await page.locator('input[name="identifier"]').fill(credentials.email);
  await page.locator('input[name="password"]').fill(credentials.password);
  await page.locator('form[action="/admin/login/"] button[type="submit"]').click();
  await expect(page).toHaveURL(/\/admin\/dashboard\/?$/);
}

test.describe('banners públicos', () => {
  test('el formulario administrativo requiere autenticación', async ({ page }) => {
    await page.goto('/admin/banners/create/');
    await expect(page).toHaveURL(/\/admin\/login\/?$/);
  });

  test('la página pública mantiene el bloque de publicidad accesible', async ({ page }) => {
    await page.goto('/');
    const carousel = page.locator('[data-banner-carousel]');
    if (await carousel.count()) {
      await expect(carousel).toHaveAttribute('aria-label', /Publicidad/);
      await expect(carousel.locator('.splide__track')).toBeVisible();
    }
  });
});

test.describe('ciclo E2E de banners', () => {
  test.skip(!authenticated, 'Requiere E2E_SUPERADMIN_* y APP_ENV=e2e con radio_rumbo_e2e.');
  test.describe.configure({ mode: 'serial' });

  test.afterAll(() => {
    if (!authenticated || createdTitles.length === 0) return;
    execFileSync(php, [path.resolve('tests/e2e/support/cleanup-banners.php')], {
      cwd: path.resolve('.'),
      input: JSON.stringify({ titles: createdTitles }),
      env: process.env,
      stdio: ['pipe', 'ignore', 'pipe'],
    });
  });

  test('rechaza campos obligatorios antes de persistir', async ({ page }) => {
    await login(page);
    await page.goto('/admin/banners/create/');
    await page.locator('select[name="status"]').selectOption('active');
    await page.locator('form[enctype="multipart/form-data"] button[type="submit"]').click();
    await expect(page.locator('text=El titulo es obligatorio.')).toBeVisible();
  });

  test('rechaza un archivo con extensión no permitida', async ({ page }) => {
    await login(page);
    await page.goto('/admin/banners/create/');
    await page.locator('input[name="title"]').fill(`E2E Invalid ${Date.now()}`);
    await page.locator('input[name="image"]').setInputFiles({
      name: 'not-an-image.php',
      mimeType: 'application/x-php',
      buffer: Buffer.from('<?php echo "blocked";'),
    });
    await page.locator('form[enctype="multipart/form-data"] button[type="submit"]').click();
    await expect(page.locator('text=Formato no permitido. Usa JPG, PNG o WebP.')).toBeVisible();
  });

  test('crea un banner con imagen multipart y permite archivarlo', async ({ page }) => {
    const title = `E2E Banner ${Date.now()}`;
    createdTitles.push(title);
    await login(page);
    await page.goto('/admin/banners/create/');
    await expect(page.locator('form[enctype="multipart/form-data"] input[name="image"]')).toBeAttached();
    await page.locator('input[name="title"]').fill(title);
    await page.locator('textarea[name="subtitle"]').fill('Fixture aislado');
    await page.locator('select[name="position"]').selectOption('home_middle');
    await page.locator('select[name="status"]').selectOption('active');
    await page.locator('input[name="image"]').setInputFiles(fixture);
    await page.locator('form[enctype="multipart/form-data"] button[type="submit"]').click();
    await expect(page).toHaveURL(/\/admin\/banners\/?$/);
    const row = page.locator('tr', { hasText: title });
    await expect(row).toBeVisible();
    const editUrl = await row.locator('a[href*="/admin/banners/edit/"]').getAttribute('href');
    expect(editUrl).toBeTruthy();
    await page.goto(editUrl);
    const imageUrl = await page.locator('input[name="image_path"]').inputValue();
    const response = await page.request.get(imageUrl);
    expect(response.ok()).toBeTruthy();
    expect(response.headers()['content-type']).toMatch(/^image\//);
    await page.goto('/admin/banners/');
    await row.locator('form[action="/admin/banners/"] input[name="_action"][value="archive"]').evaluate((input) => input.form.submit());
    await expect(page).toHaveURL(/\/admin\/banners\/?$/);
  });

  test('edita campos y reemplaza la imagen conservando una referencia servible', async ({ page }) => {
    const title = `E2E Edit ${Date.now()}`;
    createdTitles.push(title);
    await login(page);
    await page.goto('/admin/banners/create/');
    await page.locator('input[name="title"]').fill(title);
    await page.locator('select[name="position"]').selectOption('home_middle');
    await page.locator('select[name="status"]').selectOption('active');
    await page.locator('input[name="image"]').setInputFiles(fixture);
    await page.locator('form[enctype="multipart/form-data"] button[type="submit"]').click();
    const row = page.locator('tr', { hasText: title });
    await expect(row).toBeVisible();
    const id = await row.locator('a[href*="/admin/banners/edit/"]').getAttribute('href');
    expect(id).toBeTruthy();
    await page.goto(id);
    const previousImageUrl = await page.locator('input[name="image_path"]').inputValue();
    expect(previousImageUrl).toMatch(/^\/uploads\/e2e\/banners\//);
    expect((await page.request.get(previousImageUrl)).ok()).toBeTruthy();
    await page.locator('textarea[name="subtitle"]').fill('Actualizado por E2E');
    await page.locator('input[name="image"]').setInputFiles(fixture);
    await page.locator('form[enctype="multipart/form-data"] button[type="submit"]').click();
    await expect(page.locator('tr', { hasText: title })).toBeVisible();
    await page.reload();
    await expect(page.locator('tr', { hasText: title })).toBeVisible();
    await page.goto(id);
    const replacementImageUrl = await page.locator('input[name="image_path"]').inputValue();
    expect(replacementImageUrl).toMatch(/^\/uploads\/e2e\/banners\//);
    expect(replacementImageUrl).not.toBe(previousImageUrl);
    expect((await page.request.get(replacementImageUrl)).ok()).toBeTruthy();
    expect((await page.request.get(previousImageUrl)).status()).toBe(404);
  });

  test('edita campos sin nueva imagen y conserva la referencia vigente', async ({ page }) => {
    const title = `E2E Keep ${Date.now()}`;
    createdTitles.push(title);
    await login(page);
    await page.goto('/admin/banners/create/');
    await page.locator('input[name="title"]').fill(title);
    await page.locator('select[name="position"]').selectOption('home_middle');
    await page.locator('select[name="status"]').selectOption('active');
    await page.locator('input[name="image"]').setInputFiles(fixture);
    await page.locator('form[enctype="multipart/form-data"] button[type="submit"]').click();

    const row = page.locator('tr', { hasText: title });
    await expect(row).toBeVisible();
    const editUrl = await row.locator('a[href*="/admin/banners/edit/"]').getAttribute('href');
    expect(editUrl).toBeTruthy();
    await page.goto(editUrl);
    const previousImageUrl = await page.locator('input[name="image_path"]').inputValue();
    await page.locator('textarea[name="subtitle"]').fill('Solo texto actualizado');
    await page.locator('form[enctype="multipart/form-data"] button[type="submit"]').click();
    await expect(page.locator('tr', { hasText: title })).toBeVisible();

    await page.goto(editUrl);
    await expect(page.locator('input[name="image_path"]')).toHaveValue(previousImageUrl);
    expect((await page.request.get(previousImageUrl)).ok()).toBeTruthy();
  });
});
