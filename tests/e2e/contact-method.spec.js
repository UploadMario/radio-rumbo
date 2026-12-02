import { expect, test } from '@playwright/test';

test('contacto institucional no acepta envíos internos', async ({ request }) => {
  const response = await request.post('/publicidad-contacto/', {
    form: { name: 'fixture', email: 'fixture@example.invalid', message: 'no debe persistir' },
  });
  expect(response.status()).toBe(405);
  expect(response.headers().allow).toBe('GET, HEAD');
});
