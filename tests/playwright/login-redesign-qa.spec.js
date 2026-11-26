import { test, expect } from '@playwright/test';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);
const SCREENSHOT_DIR = path.join(__dirname, 'screenshots');

function attachErrorCollectors(page) {
  const errors = { pageErrors: [], consoleErrors: [], failedRequests: [], httpErrors: [] };
  page.on('pageerror', (err) => errors.pageErrors.push(err.message));
  page.on('console', (msg) => { if (msg.type() === 'error') errors.consoleErrors.push(msg.text()); });
  page.on('requestfailed', (req) => {
    if (req.url().startsWith('http://127.0.0.1:8099')) {
      errors.failedRequests.push(`${req.method()} ${req.url()}`);
    }
  });
  page.on('response', (res) => {
    if (res.url().startsWith('http://127.0.0.1:8099') && res.status() >= 400) {
      errors.httpErrors.push(`${res.status()} ${res.url()}`);
    }
  });
  return errors;
}

test.describe('OG Hire Enterprise Login Redesign QA', () => {
  test('23. Split-screen layout, card width (420-460px), keyboard navigation, and no dev shell link', async ({ page }) => {
    const errors = attachErrorCollectors(page);
    await page.setViewportSize({ width: 1366, height: 900 });
    await page.goto('/login');

    await expect(page.locator('.auth-brand')).toBeVisible();
    await expect(page.locator('.auth-card')).toBeVisible();
    await expect(page.locator('a', { hasText: 'Return to application shell' })).toHaveCount(0);

    const cardBox = await page.locator('.auth-card').boundingBox();
    expect(cardBox).not.toBeNull();
    expect(cardBox.width).toBeGreaterThanOrEqual(420);
    expect(cardBox.width).toBeLessThanOrEqual(460);

    // Keyboard navigation & Enter submit
    await page.locator('#login-username').focus();
    await page.keyboard.type('deepa');
    await page.keyboard.press('Tab');
    await expect(page.locator('#login-password')).toBeFocused();
    await page.keyboard.type('oghire123');
    await page.keyboard.press('Enter');
    await page.waitForURL('**/work');

    expect(errors.pageErrors).toEqual([]);
    expect(errors.consoleErrors).toEqual([]);
    expect(errors.failedRequests).toEqual([]);
    expect(errors.httpErrors).toEqual([]);
  });

  test('24. Login responsive checks & screenshots at 1920, 1366, 1024, 768, 520, and 400px', async ({ page }) => {
    const errors = attachErrorCollectors(page);
    const widths = [1920, 1366, 1024, 768, 520, 400];

    for (const width of widths) {
      await page.setViewportSize({ width, height: 900 });
      await page.goto('/login');
      await page.waitForTimeout(150);

      const overflow = await page.evaluate(() => ({
        scrollWidth: document.documentElement.scrollWidth,
        innerWidth: window.innerWidth,
      }));
      expect(overflow.scrollWidth, `Overflow on /login at ${width}px`).toBeLessThanOrEqual(overflow.innerWidth);

      if (width === 1920 || width === 1366 || width === 400) {
        await page.screenshot({
          path: path.join(SCREENSHOT_DIR, `login-${width}px.png`),
          fullPage: false,
        });
      }
    }

    expect(errors.pageErrors).toEqual([]);
    expect(errors.consoleErrors).toEqual([]);
    expect(errors.failedRequests).toEqual([]);
    expect(errors.httpErrors).toEqual([]);
  });
});
