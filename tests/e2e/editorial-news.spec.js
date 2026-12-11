import { expect, test } from '@playwright/test';
import { execFileSync } from 'node:child_process';
import path from 'node:path';

const credentials = {
  email: process.env.E2E_EDITORIAL_EMAIL,
  password: process.env.E2E_EDITORIAL_PASSWORD,
};
const isolated = process.env.APP_ENV === 'e2e' && process.env.DB_DATABASE === 'radio_rumbo_e2e';
const configured = isolated && process.env.E2E_AUTH_REQUIRED === '1'
  && Object.values(credentials).every((value) => typeof value === 'string' && value !== '');
const php = process.env.E2E_PHP || 'C:\\Tools\\PHP84\\php.exe';
const fixtures = [];
const authFixtureHelper = path.resolve('tests/e2e/support/authorization-fixtures.php');
const newsStateHelper = path.resolve('tests/e2e/support/news-state.php');
const adminCredentials = {
  email: process.env.E2E_ADMIN_EMAIL,
  password: process.env.E2E_ADMIN_PASSWORD,
};
const adminConfigured = Object.values(adminCredentials).every((value) => typeof value === 'string' && value !== '');
const imageFixture = path.resolve('public/assets/img/radio-rumbo-isotype-web.png');

function runJsonHelper(helper, payload) {
  const output = execFileSync(php, [helper], {
    cwd: path.resolve('.'),
    input: JSON.stringify(payload),
    env: process.env,
    encoding: 'utf8',
    stdio: ['pipe', 'pipe', 'pipe'],
  }).trim();
  return output === '' ? null : JSON.parse(output);
}

async function login(page) {
  await page.goto('/admin/login/');
  await page.locator('input[name="identifier"]').fill(credentials.email);
  await page.locator('input[name="password"]').fill(credentials.password);
  await page.locator('form[action="/admin/login/"] button[type="submit"]').click();
  await expect(page).toHaveURL(/\/admin\/dashboard\/?$/);
}

function idFromEditUrl(url) {
  const value = new URL(url, 'http://127.0.0.1').searchParams.get('id');
  if (!value || !/^\d+$/.test(value)) throw new Error('La URL de edición no contiene un id válido.');
  return Number(value);
}

test.describe('ciclo editorial E2E', () => {
  test.skip(!configured, 'Requiere APP_ENV=e2e, radio_rumbo_e2e y credenciales Editorial externas.');
  test.describe.configure({ mode: 'serial' });

  test.afterAll(() => {
    if (!configured || fixtures.length === 0) return;
    execFileSync(php, [path.resolve('tests/e2e/support/cleanup-news.php')], {
      cwd: path.resolve('.'),
      input: JSON.stringify({ fixtures }),
      env: process.env,
      stdio: ['pipe', 'ignore', 'pipe'],
    });
  });

  test('crea, consulta, edita, publica y archiva una noticia pública', async ({ page }) => {
    const unique = Date.now();
    const draftTitle = `E2E Editorial ${unique}`;
    const publishedTitle = `${draftTitle} publicada`;
    await login(page);

    await page.goto('/admin/news/create/');
    await page.locator('input[name="title"]').fill(draftTitle);
    await page.locator('input[name="category"]').fill('fixture');
    await page.locator('textarea[name="summary"]').fill('Resumen de prueba aislada.');
    await page.locator('textarea[name="body"]').fill('Contenido de prueba aislada.');
    await page.locator('select[name="status"]').selectOption('draft');
    fixtures.push({ id: 0, titles: [draftTitle, publishedTitle] });
    await page.locator('form.admin-form button[type="submit"]').click();
    await expect(page).toHaveURL(/\/admin\/news\/?$/);

    let row = page.locator('tr', { hasText: draftTitle });
    await expect(row).toBeVisible();
    const editUrl = await row.locator('a[href*="/admin/news/edit/"]').getAttribute('href');
    expect(editUrl).toBeTruthy();
    const id = idFromEditUrl(editUrl);
    fixtures[0].id = id;

    const readState = (title) => runJsonHelper(newsStateHelper, { id, title });
    expect(readState(draftTitle).status).toBe('draft');

    await page.goto(editUrl);
    await expect(page.locator('input[name="title"]')).toHaveValue(draftTitle);
    await page.locator('input[name="title"]').fill(publishedTitle);
    await page.locator('select[name="status"]').selectOption('published');
    await page.locator('form.admin-form button[type="submit"]').click();
    await expect(page).toHaveURL(/\/admin\/news\/?$/);
    row = page.locator('tr', { hasText: publishedTitle });
    await expect(row).toContainText('Publicada');
    expect(readState(publishedTitle).status).toBe('published');

    await page.goto('/noticias/');
    await expect(page.locator('body')).toContainText(publishedTitle);
    const publicLink = page.locator(`a[href^="/noticias/"]`, { hasText: 'Leer noticia' }).first();
    await expect(publicLink).toBeVisible();
    await publicLink.click();
    await expect(page).toHaveURL(/\/noticias\/[^/]+\/?$/);
    await expect(page.locator('h1')).toContainText(publishedTitle);
    await expect(page.locator('body')).toContainText('Contenido de prueba aislada.');

    await page.goto('/admin/news/');
    row = page.locator('tr', { hasText: publishedTitle });
    await row.locator('form[action="/admin/news/"] input[name="_action"][value="archive"]').evaluate((input) => input.form.submit());
    await expect(page).toHaveURL(/\/admin\/news\/?$/);
    await expect(page.locator('tr', { hasText: publishedTitle })).toContainText('Archivada');
    expect(readState(publishedTitle).status).toBe('archived');

    await page.goto('/noticias/');
    await expect(page.locator('body')).not.toContainText(publishedTitle);
  });

  test('Admin no puede abrir ni modificar Noticias', async ({ page }) => {
    test.skip(!adminConfigured, 'Requiere credenciales E2E Admin externas.');
    const label = `E2E-AUTH-${Date.now()}`;
    const created = runJsonHelper(authFixtureHelper, { action: 'create', kind: 'news', label });
    const id = Number(created?.id || 0);
    expect(id).toBeGreaterThan(0);
    try {
      await loginAs(page, adminCredentials);
      const getResponse = await page.goto('/admin/news/create/');
      expect(getResponse?.status()).toBe(403);
      await page.goto('/admin/programs/create/');
      const token = await page.locator('#contenido input[name="_csrf_token"]').inputValue();
      const before = runJsonHelper(authFixtureHelper, { action: 'read', kind: 'news', label, id });
      const postResponse = await page.request.post('/admin/news/', {
        form: { _csrf_token: token, _action: 'archive', id: String(id) },
      });
      expect(postResponse.status()).toBe(403);
      const after = runJsonHelper(authFixtureHelper, { action: 'read', kind: 'news', label, id });
      expect(after).toEqual(before);
    } finally {
      runJsonHelper(authFixtureHelper, { action: 'delete', kind: 'news', label, id });
    }
  });

  test('crea una noticia con portada y verifica su referencia privada y autorizada', async ({ page, browser }) => {
    const title = `E2E Media News ${Date.now()}`;
    fixtures.push({ id: 0, titles: [title] });
    await login(page);
    await page.goto('/admin/news/create/');
    await page.locator('input[name="title"]').fill(title);
    await page.locator('input[name="category"]').fill('fixture');
    await page.locator('textarea[name="summary"]').fill('Resumen multimedia aislado.');
    await page.locator('textarea[name="body"]').fill('Contenido multimedia aislado.');
    await page.locator('input[name="image_alt"]').fill('Imagen de prueba editorial');
    await page.locator('select[name="status"]').selectOption('published');
    await page.locator('input[name="image"]').setInputFiles(imageFixture);
    await page.locator('form.admin-form button[type="submit"]').click();
    await expect(page).toHaveURL(/\/admin\/news\/?$/);
    const row = page.locator('tr', { hasText: title });
    await expect(row).toBeVisible();
    const editUrl = await row.locator('a[href*="/admin/news/edit/"]').getAttribute('href');
    expect(editUrl).toBeTruthy();
    await page.goto(editUrl);
    const imageUrl = await page.locator('.admin-media-current img').getAttribute('src');
    expect(imageUrl).toMatch(/^\/admin\/news\/media\/\?id=\d+$/);
    const authorizedImage = await page.request.get(imageUrl);
    expect(authorizedImage.status()).toBe(200);
    expect(authorizedImage.headers()['content-type']).toMatch(/^image\//);
    expect(authorizedImage.headers()['cache-control']).toContain('private');
    await expect(page.locator('input[name="image_alt"]')).toHaveValue('Imagen de prueba editorial');

    await page.goto('/noticias/');
    const publicCard = page.locator('article.news-card', { hasText: title });
    await expect(publicCard).toBeVisible();
    const publicImageUrl = await publicCard.locator('img').getAttribute('src');
    expect(publicImageUrl).toMatch(/^\/noticias\/media\/\?id=\d+$/);
    const publicImage = await page.request.get(publicImageUrl);
    expect(publicImage.status()).toBe(200);
    expect(publicImage.headers()['content-type']).toMatch(/^image\//);

    const guestContext = await browser.newContext();
    try {
      const guestImage = await guestContext.request.get(imageUrl, { maxRedirects: 0 });
      expect(guestImage.status()).toBe(302);
      expect(guestImage.headers().location).toContain('/admin/login/');
    } finally {
      await guestContext.close();
    }

    if (adminConfigured) {
      const adminContext = await browser.newContext();
      try {
        const adminPage = await adminContext.newPage();
        await loginAs(adminPage, adminCredentials);
        const adminImage = await adminPage.request.get(imageUrl);
        expect(adminImage.status()).toBe(403);
      } finally {
        await adminContext.close();
      }
    }
  });
});

async function loginAs(page, account) {
  await page.goto('/admin/login/');
  await page.locator('input[name="identifier"]').fill(account.email);
  await page.locator('input[name="password"]').fill(account.password);
  await page.locator('form[action="/admin/login/"] button[type="submit"]').click();
  await expect(page).toHaveURL(/\/admin\/dashboard\/?$/);
}
