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

test('login administrativo conserva etiquetas, autofill y control de contraseña', async ({ page }) => {
  await page.goto('/admin/login/', { waitUntil: 'domcontentloaded' });
  const identifier = page.locator('#admin-identifier');
  const password = page.locator('#admin-password');
  await expect(identifier).toHaveAttribute('autocomplete', 'username');
  await expect(identifier).toHaveAttribute('required', '');
  await expect(password).toHaveAttribute('autocomplete', 'current-password');
  await expect(password).toHaveAttribute('required', '');
  await expect(page.getByRole('button', { name: 'Mostrar' })).toBeVisible();
  await page.getByRole('button', { name: 'Mostrar' }).click();
  await expect(password).toHaveAttribute('type', 'text');
  await expect(page.getByRole('button', { name: 'Ocultar' })).toHaveAttribute('aria-pressed', 'true');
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

  await page.goto('/', { waitUntil: 'domcontentloaded' });
  const finalCta = page.locator('.final-cta .btn-primary');
  await expect(finalCta).toBeVisible();
  const finalStyles = await finalCta.evaluate((element) => {
    const computed = getComputedStyle(element);
    return { color: computed.color, background: computed.backgroundColor };
  });
  const [finalRed, finalGreen, finalBlue] = parseRgb(finalStyles.color);
  const [finalBackgroundRed, finalBackgroundGreen, finalBackgroundBlue] = parseRgb(finalStyles.background);
  const finalTextLuminance = 0.2126 * finalRed + 0.7152 * finalGreen + 0.0722 * finalBlue;
  const finalBackgroundLuminance = 0.2126 * finalBackgroundRed + 0.7152 * finalBackgroundGreen + 0.0722 * finalBackgroundBlue;
  const finalContrast = (Math.max(finalTextLuminance, finalBackgroundLuminance) + 0.05)
    / (Math.min(finalTextLuminance, finalBackgroundLuminance) + 0.05);

  expect(finalContrast).toBeGreaterThanOrEqual(4.5);
});

test('las noticias públicas mantienen contraste en sus acciones', async ({ page }) => {
  await page.goto('/noticias/', { waitUntil: 'domcontentloaded' });
  const link = page.locator('.news-card .btn-soft').first();
  if (await link.count() === 0) {
    await expect(page.locator('.news-page')).toContainText('Noticias');
    await expect(page.locator('.facebook-news-panel')).toBeVisible();
    return;
  }
  await expect(link).toBeVisible();

  const styles = await link.evaluate((element) => {
    const computed = getComputedStyle(element);
    return { color: computed.color, background: computed.backgroundColor };
  });
  const parseRgb = (value) => value.match(/([\d.]+)/g).slice(0, 3).map(Number).map((channel) => {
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
  await expect(page.locator('.header-live-link')).toHaveAccessibleName(/Abrir la señal en vivo/i);
});

test('el footer diferencia señales informativas, contacto accionable y redes oficiales', async ({ page }) => {
  await page.goto('/', { waitUntil: 'domcontentloaded' });

  await expect(page.locator('.footer-signal')).toHaveAttribute('role', 'group');
  await expect(page.locator('.footer-signal span')).toHaveCount(4);
  await expect(page.locator('.footer-signal a')).toHaveCount(0);

  const contactLinks = page.locator('.footer-contact address a');
  for (let index = 0; index < await contactLinks.count(); index += 1) {
    await expect(contactLinks.nth(index)).toHaveAttribute('href', /^(tel:|mailto:|https:\/\/wa\.me\/)/);
  }

  const socialLinks = page.locator('.footer-social-links a');
  await expect(socialLinks.first()).toBeVisible();
  for (let index = 0; index < await socialLinks.count(); index += 1) {
    const socialLink = socialLinks.nth(index);
    await expect(socialLink).toHaveAttribute('data-network', /\S+/);
    await expect(socialLink.locator('.footer-social-icon')).toHaveAttribute('aria-hidden', 'true');
    await expect(socialLink).toHaveAttribute('target', '_blank');
    await expect(socialLink).toHaveAttribute('rel', /noopener/);
  }
});

test('la iconografía compartida se sirve localmente y conserva nombres accesibles', async ({ page }) => {
  await page.goto('/', { waitUntil: 'domcontentloaded' });

  await expect(page.locator('.header-live-icon')).toHaveAttribute('aria-hidden', 'true');
  await expect(page.locator('[data-player-icon] svg')).toHaveCount(2);
  await expect(page.locator('.footer-social-icon')).not.toHaveCount(0);
  await expect(page.locator('.footer-contact-icon')).not.toHaveCount(0);

  await expect(page.locator('.home-news-grid')).toBeVisible();
  await page.goto('/publicidad-contacto/', { waitUntil: 'domcontentloaded' });
  await expect(page.locator('.service-icon')).not.toHaveCount(0);
});

test('cada zona publicitaria con varios banners conserva su carrusel accesible', async ({ page }) => {
  // Los embeds de terceros pueden mantener conexiones abiertas; la condición
  // funcional es la inicialización de Splide, no una red completamente ociosa.
  await page.goto('/', { waitUntil: 'domcontentloaded' });
  const zones = page.locator('[data-banner-carousel]');
  const count = await zones.count();

  for (let index = 0; index < count; index += 1) {
    const zone = zones.nth(index);
    const slides = zone.locator('.splide__slide');
    if (await slides.count() < 2) continue;

    await expect(zone.locator('.splide')).toHaveClass(/is-initialized/);
    await expect(zone.locator('.splide__arrow')).toHaveCount(2);
    await expect(zone.locator('.splide__pagination__page')).toHaveCount(await slides.count());
  }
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

test('los controles compartidos muestran foco y estado deshabilitado', async ({ page }) => {
  await page.goto('/podcasts/', { waitUntil: 'domcontentloaded' });
  const disabled = await page.evaluate(() => {
    const element = document.createElement('button');
    element.className = 'btn';
    element.disabled = true;
    document.body.append(element);
    const styles = getComputedStyle(element);
    return { cursor: styles.cursor, opacity: styles.opacity, boxShadow: styles.boxShadow };
  });
  expect(disabled).toEqual({ cursor: 'not-allowed', opacity: '0.58', boxShadow: 'none' });

  await page.goto('/publicidad-contacto/', { waitUntil: 'domcontentloaded' });
  const button = page.locator('.service-card .btn').first();
  await button.focus();
  const focusStyles = await button.evaluate((element) => {
    const computed = getComputedStyle(element);
    return { boxShadow: computed.boxShadow, outline: computed.outlineStyle };
  });
  expect(focusStyles.boxShadow).not.toBe('none');
  expect(focusStyles.outline).toBe('none');
});

test('el selector de programación conserva foco visible', async ({ page }) => {
  await page.goto('/programacion/', { waitUntil: 'domcontentloaded' });
  const dayLink = page.locator('.schedule-day-filter a').first();
  await expect(page.locator('.schedule-day-filter')).toHaveCSS('overflow-x', 'auto');
  await expect(page.locator('.schedule-day-icon').first()).toBeVisible();
  if (await page.locator('.schedule-time-icon').count() > 0) {
    await expect(page.locator('.schedule-time-icon').first()).toBeVisible();
    await expect(page.locator('.schedule-meta-icon').first()).toBeVisible();
  } else {
    await expect(page.locator('.presentation-empty')).toBeVisible();
  }
  await dayLink.focus();
  const focusStyles = await dayLink.evaluate((element) => {
    const computed = getComputedStyle(element);
    return { boxShadow: computed.boxShadow, outline: computed.outlineStyle };
  });
  expect(focusStyles.boxShadow).not.toBe('none');
  expect(focusStyles.outline).toBe('none');
});

test('QA público mantiene reflow a 320px y contraste de controles', async ({ page }) => {
  await page.setViewportSize({ width: 320, height: 800 });
  const calculateRatio = (foreground, background) => {
    const parse = (value) => value.match(/[\d.]+/g).slice(0, 3).map(Number).map((channel) => {
      const normalized = channel / 255;
      return normalized <= 0.03928 ? normalized / 12.92 : ((normalized + 0.055) / 1.055) ** 2.4;
    });
    const [r1, g1, b1] = parse(foreground);
    const [r2, g2, b2] = parse(background);
    const l1 = 0.2126 * r1 + 0.7152 * g1 + 0.0722 * b1;
    const l2 = 0.2126 * r2 + 0.7152 * g2 + 0.0722 * b2;
    return (Math.max(l1, l2) + 0.05) / (Math.min(l1, l2) + 0.05);
  };

  for (const route of publicRoutes) {
    await page.goto(route.path, { waitUntil: 'domcontentloaded' });
    const result = await page.evaluate((ratioFunction) => {
      const visible = (element) => {
        const rect = element.getBoundingClientRect();
        return rect.width > 0 && rect.height > 0 && getComputedStyle(element).visibility !== 'hidden';
      };
      const controls = [...document.querySelectorAll('a, button, input[type="range"]')].filter(visible);
      const failures = controls.flatMap((element) => {
        const styles = getComputedStyle(element);
        const backgroundChannels = styles.backgroundColor.match(/[\d.]+/g) || [];
        const backgroundAlpha = backgroundChannels.length > 3 ? Number(backgroundChannels[3]) : 1;
        if (styles.backgroundColor === 'rgba(0, 0, 0, 0)' || styles.backgroundColor === 'transparent' || backgroundAlpha < 0.95) return [];
        const ratio = Function(`return (${ratioFunction})`)()(styles.color, styles.backgroundColor);
        return ratio < 4.5 ? [{ text: element.textContent?.trim().slice(0, 40), ratio }] : [];
      });
      return {
        overflow: document.documentElement.scrollWidth > window.innerWidth + 1,
        failures,
      };
    }, calculateRatio.toString());
    expect(result.overflow, `Overflow a 320px en ${route.path}`).toBe(false);
    expect(result.failures, `Contraste insuficiente en ${route.path}`).toEqual([]);
  }
});

test('dashboard administrativo exige sesión', async ({ page }) => {
  const response = await page.goto('/admin/dashboard/', { waitUntil: 'domcontentloaded' });
  expect(response?.status()).toBeLessThan(400);
  await expect(page).toHaveURL(/\/admin\/login\/?$/);
});
