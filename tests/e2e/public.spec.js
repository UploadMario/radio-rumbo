import { expect, test } from '@playwright/test';

const publicRoutes = [
  { name: 'home', path: '/' },
  { name: 'en-vivo', path: '/en-vivo/' },
  { name: 'programacion', path: '/programacion/' },
  { name: 'noticias', path: '/noticias/' },
  { name: 'equipo', path: '/equipo/' },
  { name: 'publicidad-contacto', path: '/publicidad-contacto/' },
];

for (const route of publicRoutes) {
  test(`${route.name} carga sin errores críticos ni overflow`, async ({ page }, testInfo) => {
    const errors = [];
    const missingResources = [];
    page.on('pageerror', (error) => errors.push(error.message));
    page.on('console', (message) => {
      if (message.type() === 'error') errors.push(message.text());
    });
    page.on('response', (response) => {
      if (response.status() < 400) return;
      const url = new URL(response.url());
      const currentUrl = page.url();
      const localOrigin = currentUrl.startsWith('http') ? new URL(currentUrl).origin : '';
      if (localOrigin !== '' && url.origin === localOrigin) {
        missingResources.push(`${response.status()} ${url.pathname}`);
      }
    });

    await page.goto(route.path, { waitUntil: 'domcontentloaded' });
    await expect(page.locator('body')).toBeVisible();
    expect(errors, `Errores JavaScript en ${route.path}`).toEqual([]);
    expect(missingResources, `Recursos locales con error en ${route.path}`).toEqual([]);

    const overflow = await page.evaluate(() => document.documentElement.scrollWidth > window.innerWidth + 1);
    expect(overflow, `Overflow horizontal en ${route.path}`).toBe(false);

    await page.screenshot({ path: testInfo.outputPath(`${route.name}.png`), fullPage: true });
  });
}

test('login administrativo carga sin exponer autenticación', async ({ page }, testInfo) => {
  const errors = [];
  page.on('pageerror', (error) => errors.push(error.message));
  page.on('console', (message) => {
    if (message.type() === 'error') errors.push(message.text());
  });

  await page.goto('/admin/login/', { waitUntil: 'domcontentloaded' });
  await expect(page.locator('input[name="identifier"]')).toBeVisible();
  await expect(page.locator('input[name="password"]')).toBeVisible();
  await expect(page.locator('input[name="_csrf_token"]')).toHaveCount(1);
  expect(errors).toEqual([]);

  const overflow = await page.evaluate(() => document.documentElement.scrollWidth > window.innerWidth + 1);
  expect(overflow).toBe(false);
  await page.screenshot({ path: testInfo.outputPath('admin-login.png'), fullPage: true });
});

test('publicidad mantiene contraste en acciones secundarias', async ({ page }) => {
  await page.goto('/publicidad-contacto/', { waitUntil: 'domcontentloaded' });
  const secondaryButtons = page.locator('.service-card .btn-soft');
  await expect(secondaryButtons.first()).toBeVisible();

  const styles = await secondaryButtons.first().evaluate((element) => {
    const computed = getComputedStyle(element);
    return { color: computed.color, background: computed.backgroundColor };
  });

  const parseRgb = (value) => value.match(/[\d.]+/g).slice(0, 3).map(Number).map((channel) => {
    const normalized = channel / 255;
    return normalized <= 0.03928 ? normalized / 12.92 : ((normalized + 0.055) / 1.055) ** 2.4;
  });
  const [red, green, blue] = parseRgb(styles.color);
  const [backgroundRed, backgroundGreen, backgroundBlue] = parseRgb(styles.background);
  const textLuminance = 0.2126 * red + 0.7152 * green + 0.0722 * blue;
  const backgroundLuminance = 0.2126 * backgroundRed + 0.7152 * backgroundGreen + 0.0722 * backgroundBlue;
  const contrast = (Math.max(textLuminance, backgroundLuminance) + 0.05)
    / (Math.min(textLuminance, backgroundLuminance) + 0.05);

  expect(contrast).toBeGreaterThanOrEqual(4.5);
});

test('los embeds externos describen su contenido con referencias válidas', async ({ page }) => {
  for (const route of ['/noticias/', '/en-vivo/']) {
    await page.goto(route, { waitUntil: 'domcontentloaded' });
    const descriptions = await page.locator('iframe[aria-describedby]').evaluateAll((frames) => frames.map((frame) => {
      const ids = (frame.getAttribute('aria-describedby') || '').split(/\s+/).filter(Boolean);
      return ids.map((id) => document.getElementById(id)?.textContent?.trim() || '');
    }));
    expect(descriptions.flat(), `Descripciones inválidas en ${route}`).not.toContain('');
  }
});

test('la navegación nombra claramente publicidad y contacto', async ({ page }) => {
  await page.goto('/publicidad-contacto/', { waitUntil: 'domcontentloaded' });
  await expect(page.locator('#main-nav a[href="/publicidad-contacto/"]')).toHaveText('Publicidad y contacto');
});

test('navegación pública mantiene estados accesibles en móvil y escritorio', async ({ page }) => {
  const errors = [];
  page.on('pageerror', (error) => errors.push(error.message));
  page.on('console', (message) => {
    if (message.type() === 'error') errors.push(message.text());
  });

  await page.goto('/', { waitUntil: 'domcontentloaded' });
  const toggle = page.locator('[data-nav-toggle]');
  const nav = page.locator('#main-nav');
  const isMobile = (page.viewportSize()?.width || 0) < 900;

  if (!isMobile) {
    await expect(nav).toBeVisible();
    await expect(toggle).toBeHidden();
    expect(errors).toEqual([]);
    return;
  }

  await expect(toggle).toHaveAttribute('aria-expanded', 'false');
  await toggle.click();
  await expect(toggle).toHaveAttribute('aria-expanded', 'true');
  await expect(nav).toHaveClass(/is-open/);

  await page.keyboard.press('Escape');
  await expect(nav).not.toHaveClass(/is-open/);
  await expect(toggle).toHaveAttribute('aria-expanded', 'false');
  await expect(toggle).toBeFocused();

  await toggle.click();
  await nav.locator('a[href="/noticias/"]').click();
  await expect(page).toHaveURL(/\/noticias\/?$/);
  await expect(page.locator('#main-nav')).not.toHaveClass(/is-open/);
  expect(errors).toEqual([]);
});

test('dashboard administrativo exige sesión', async ({ page }) => {
  const response = await page.goto('/admin/dashboard/', { waitUntil: 'domcontentloaded' });
  expect(response?.status()).toBeLessThan(400);
  await expect(page).toHaveURL(/\/admin\/login\/?$/);
});
