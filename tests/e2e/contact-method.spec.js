import { expect, test } from '@playwright/test';
import { execFileSync } from 'node:child_process';
import path from 'node:path';

const isolated = process.env.APP_ENV === 'e2e' && process.env.DB_DATABASE === 'radio_rumbo_e2e';
const php = process.env.E2E_PHP || 'C:\\Tools\\PHP84\\php.exe';
const countHelper = path.resolve('tests/e2e/support/contact-count.php');

function contactCount() {
  const output = execFileSync(php, [countHelper], {
    cwd: path.resolve('.'),
    env: process.env,
    encoding: 'utf8',
    stdio: ['ignore', 'pipe', 'pipe'],
  }).trim();
  return Number(output);
}

test('contacto institucional no acepta envíos internos', async ({ request }) => {
  const before = isolated ? contactCount() : null;
  const response = await request.post('/publicidad-contacto/', {
    form: { name: 'fixture', email: 'fixture@example.invalid', message: 'no debe persistir' },
  });
  expect(response.status()).toBe(405);
  expect(response.headers().allow).toBe('GET, HEAD');

  const putResponse = await request.put('/publicidad-contacto/', { data: 'fixture=1' });
  expect(putResponse.status()).toBe(405);
  expect(putResponse.headers().allow).toBe('GET, HEAD');

  const headResponse = await request.head('/publicidad-contacto/');
  expect(headResponse.status()).toBe(200);
  if (isolated) {
    expect(contactCount()).toBe(before);
  }
});
