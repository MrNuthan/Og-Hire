import { test, expect } from '@playwright/test';
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);
const SCREENSHOT_DIR = path.join(__dirname, 'screenshots');
fs.mkdirSync(SCREENSHOT_DIR, { recursive: true });

function attachErrorCollectors(page) {
  const errors = {
    pageErrors: [],
    consoleErrors: [],
    failedRequests: [],
    httpErrors: [],
  };

  page.on('pageerror', (err) => {
    errors.pageErrors.push(err.message);
  });

  page.on('console', (msg) => {
    if (msg.type() === 'error') {
      errors.consoleErrors.push(msg.text());
    }
  });

  page.on('requestfailed', (req) => {
    const url = req.url();
    // Ignore external Google Fonts if sandboxed/offline; record local failures
    if (url.startsWith('http://127.0.0.1:8099')) {
      errors.failedRequests.push(`${req.method()} ${url} (${req.failure()?.errorText || 'failed'})`);
    }
  });

  page.on('response', (res) => {
    const url = res.url();
    if (url.startsWith('http://127.0.0.1:8099') && res.status() >= 400) {
      errors.httpErrors.push(`${res.status()} ${url}`);
    }
  });

  return errors;
}

function assertNoLocalErrors(errors) {
  expect(errors.pageErrors, 'Uncaught page errors').toEqual([]);
  expect(errors.consoleErrors, 'Console errors').toEqual([]);
  expect(errors.failedRequests, 'Failed local network requests').toEqual([]);
  expect(errors.httpErrors, 'HTTP >= 400 local responses').toEqual([]);
}

test.describe('OG Hire Phase 2 Browser QA', () => {
  test('1. Foundation shell, jQuery, toast, and modal interactions', async ({ page }) => {
    const errors = attachErrorCollectors(page);
    await page.goto('/');
    await expect(page.locator('h1')).toContainText('OG Hire — Phase 1 Foundation');

    const hasJquery = await page.evaluate(() => typeof window.jQuery === 'function');
    expect(hasJquery).toBe(true);

    await page.click('#btn-test-toast');
    await expect(page.locator('#toast')).toBeVisible();
    await expect(page.locator('#toast')).toContainText('Centralized toast notification working.');

    await page.click('#btn-test-modal');
    await expect(page.locator('#foundation-sample-modal')).toBeVisible();
    await page.keyboard.press('Escape');
    await expect(page.locator('#foundation-sample-modal')).toBeHidden();

    assertNoLocalErrors(errors);
  });

  test('2. Authentication: login, expired banner, visibility toggle, lockout, and forced password change', async ({ page }) => {
    const errors = attachErrorCollectors(page);
    await page.goto('/login?expired=1');
    await expect(page.locator('#auth-session-expired')).toBeVisible();

    // Empty validation
    await page.click('#login-form button[type="submit"]');
    await expect(page.locator('#login-form .field-error')).toHaveCount(2);

    // Password visibility toggle
    const pwInput = page.locator('#login-password');
    const toggleBtn = page.locator('[data-toggle-pw="#login-password"]');
    await expect(pwInput).toHaveAttribute('type', 'password');
    await toggleBtn.click();
    await expect(pwInput).toHaveAttribute('type', 'text');
    await toggleBtn.click();
    await expect(pwInput).toHaveAttribute('type', 'password');

    // Locked account
    await page.fill('#login-username', 'locked');
    await page.fill('#login-password', 'oghire123');
    await page.click('#login-form button[type="submit"]');
    await expect(page.locator('#auth-feedback')).toContainText('Account locked');

    // Forced password change redirect
    await page.fill('#login-username', 'reset');
    await page.fill('#login-password', 'oghire123');
    await page.click('#login-form button[type="submit"]');
    await page.waitForURL('**/password/change');
    await expect(page.locator('h1')).toContainText('Password Change Required');

    // Mismatch validation on password change
    await page.fill('#pw-current', 'temp1234');
    await page.fill('#pw-new', 'newpass123');
    await page.fill('#pw-confirm', 'different123');
    await page.click('#password-change-form button[type="submit"]');
    await expect(page.locator('#password-change-form .field-error')).toContainText('Passwords do not match.');

    // Valid login redirect to /work
    await page.goto('/login');
    await page.fill('#login-username', 'deepa');
    await page.fill('#login-password', 'oghire123');
    await page.click('#login-form button[type="submit"]');
    await page.waitForURL('**/work');

    assertNoLocalErrors(errors);
  });

  test('3. Dashboard: KPIs, SVG chart, funnel, 16 designations, date filters, and capability restriction', async ({ page }) => {
    const errors = attachErrorCollectors(page);
    await page.goto('/dashboard');
    await expect(page.locator('#dash-kpis .kpi')).toHaveCount(6);
    await expect(page.locator('#dash-chart svg.chart rect')).not.toHaveCount(0);
    await expect(page.locator('#dash-funnel .frow')).toHaveCount(6);
    await expect(page.locator('#dash-designation-table tbody tr')).toHaveCount(16);

    // Date presets
    await page.click('[data-range="7"]');
    await expect(page.locator('#dash-range-label')).toContainText('7 days');
    await page.click('[data-range="90"]');
    await expect(page.locator('#dash-range-label')).toContainText('90 days');

    // Custom invalid date range
    await page.fill('#d-from', '2026-11-26');
    await page.fill('#d-to', '2026-11-01');
    await page.click('#btn-apply-range');
    await expect(page.locator('#toast')).toContainText('Start date cannot be after end date.');

    // Custom valid date range
    await page.fill('#d-from', '2026-11-01');
    await page.fill('#d-to', '2026-11-26');
    await page.click('#btn-apply-range');
    await expect(page.locator('#dash-range-label')).toContainText('26 days');

    // Capability restriction for Recruiter
    await page.selectOption('#mock-persona-select', 'recruiter');
    await expect(page.locator('#dash-denied')).toBeVisible();
    await expect(page.locator('#dash-content')).toBeHidden();

    // Restore HR persona
    await page.selectOption('#mock-persona-select', 'hr');
    await expect(page.locator('#dash-content')).toBeVisible();

    assertNoLocalErrors(errors);
  });

  test('4. Your Work: 6 clickable tiles and filtered navigation', async ({ page }) => {
    const errors = attachErrorCollectors(page);
    await page.goto('/work');
    await expect(page.locator('#work-tiles .tile')).toHaveCount(6);

    await page.locator('#work-tiles .tile', { hasText: 'Missing mobile numbers' }).click();
    await page.waitForURL('**/candidates?missing_mobile=1');
    await expect(page.locator('#f-missing-mobile')).toBeChecked();

    assertNoLocalErrors(errors);
  });

  test('5. Call Queue: CAL-6 priority ordering, missing-mobile exclusion, and My/Everyone toggle', async ({ page }) => {
    const errors = attachErrorCollectors(page);
    await page.goto('/calls/queue');
    await expect(page.locator('#queue-missing-note')).toBeVisible();

    const rowDates = await page.locator('#queue-table-wrap tbody tr').evaluateAll((rows) =>
      rows.map((r) => {
        const name = r.querySelector('.nm')?.textContent?.trim() || '';
        const col = r.querySelectorAll('td')[4]?.textContent?.trim() || '';
        return { name, col };
      })
    );
    expect(rowDates[0].col).toContain('24/11/2026');
    expect(rowDates[1].col).toContain('24/11/2026');
    expect(rowDates[2].col).toContain('24/11/2026');
    expect(rowDates[3].name).toBe('Lakshmi Narayanan');
    expect(rowDates[3].col).toContain('25/11/2026');
    const neverCalledIdx = rowDates.findIndex((r) => r.col.includes('Never called'));
    const lastCalledIdx = rowDates.findIndex((r) => r.col.startsWith('Last:'));
    expect(neverCalledIdx).toBeGreaterThan(3);
    expect(lastCalledIdx).toBeGreaterThan(neverCalledIdx);

    await page.click('#btn-toggle-mine');
    await expect(page.locator('#btn-toggle-mine')).toContainText('Show everyone');

    assertNoLocalErrors(errors);
  });

  test('6. Candidates: UTF-8 Kannada/Tamil, search, filters, sorting, pagination, detail, and Call Logging', async ({ page }) => {
    const errors = attachErrorCollectors(page);
    await page.goto('/candidates');

    // Check pagination & sorting
    await expect(page.locator('#cnd-table-wrap tbody tr')).toHaveCount(10);
    await page.click('#cnd-table-wrap [data-page="2"]');
    await expect(page.locator('#cnd-table-wrap .pager-summary, #cnd-table-wrap .pager')).toContainText('Showing 11–20');

    await page.click('#cnd-table-wrap [data-sort="name"]');
    await expect(page.locator('#cnd-table-wrap [data-sort="name"]')).toHaveAttribute('aria-sort', 'descending');

    // Search Kannada name
    await page.fill('#f-q', 'ಅನಿತಾ');
    await page.click('#btn-cnd-filter');
    await expect(page.locator('#cnd-table-wrap tbody tr')).toHaveCount(1);
    await expect(page.locator('#cnd-table-wrap tbody tr').first()).toContainText('ಅನಿತಾ ರಾವ್');

    // Inactive / merged filter
    await page.click('#btn-cnd-reset');
    await page.selectOption('#f-status', 'inactive');
    await page.click('#btn-cnd-filter');
    await expect(page.locator('#cnd-table-wrap tbody tr').first()).toContainText('Inactive → CND_01');

    // Open candidate detail & test Call Logging validation + submission
    await page.goto('/candidates/CND_01');
    await expect(page.locator('#cnd-name')).toContainText('Ramesh Iyer');
    await expect(page.locator('#cnd-facts-wrap')).toContainText('Designation Probe:');

    // Callback without next-call date must fail
    await page.selectOption('#call-outcome', 'CALLBACK');
    await page.click('#call-log-form button[type="submit"]');
    await expect(page.locator('#call-log-form .field-error')).toContainText('Next-call date is required');

    // Submit valid callback
    await page.fill('#call-notes', 'Playwright verified callback');
    await page.fill('#call-next-date', '2026-11-30');
    await page.click('#call-log-form button[type="submit"]');
    await expect(page.locator('#toast')).toContainText('Call #1 logged');
    await expect(page.locator('#cnd-call-history')).toContainText('Playwright verified callback');

    assertNoLocalErrors(errors);
  });

  test('7. Interviews: upcoming/completed lists, My/All toggle, and Panel scoping', async ({ page }) => {
    const errors = attachErrorCollectors(page);
    await page.goto('/interviews');
    await expect(page.locator('#itv-upcoming-wrap tbody tr')).toHaveCount(2);
    await expect(page.locator('#itv-completed-wrap tbody tr')).toHaveCount(3);

    await page.click('#btn-itv-toggle');
    await expect(page.locator('#btn-itv-toggle')).toContainText('All interviews');

    await page.selectOption('#mock-persona-select', 'panel');
    await expect(page.locator('#itv-upcoming-wrap tbody tr')).toHaveCount(2); // Sandhya Hegde is on both
    await page.selectOption('#mock-persona-select', 'hr');

    assertNoLocalErrors(errors);
  });

  test('8. Responsive layout checks & screenshots at 1920, 1366, 1024, 768, 520, and 400px', async ({ page }) => {
    const errors = attachErrorCollectors(page);
    const widths = [1920, 1366, 1024, 768, 520, 400];
    const routes = [
      { name: 'dashboard', url: '/dashboard' },
      { name: 'queue', url: '/calls/queue' },
      { name: 'candidates', url: '/candidates' },
      { name: 'candidate-detail', url: '/candidates/CND_01' },
      { name: 'interviews', url: '/interviews' },
    ];

    for (const width of widths) {
      await page.setViewportSize({ width, height: 900 });
      for (const r of routes) {
        await page.goto(r.url);
        await page.waitForTimeout(220);

        const overflow = await page.evaluate(() => ({
          scrollWidth: document.documentElement.scrollWidth,
          innerWidth: window.innerWidth,
        }));
        expect(
          overflow.scrollWidth,
          `Horizontal overflow on ${r.url} at ${width}px (scrollWidth=${overflow.scrollWidth}, innerWidth=${overflow.innerWidth})`
        ).toBeLessThanOrEqual(overflow.innerWidth);

        if (r.name === 'dashboard' || width === 400) {
          await page.screenshot({
            path: path.join(SCREENSHOT_DIR, `${r.name}-${width}px.png`),
            fullPage: false,
          });
        }
      }
    }

    // Mobile drawer interaction at 400px
    await page.setViewportSize({ width: 400, height: 800 });
    await page.goto('/dashboard');
    await expect(page.locator('.appbar')).toBeVisible();
    await page.click('.burger');
    await expect(page.locator('body')).toHaveClass(/menu/);
    await page.keyboard.press('Escape');
    await expect(page.locator('body')).not.toHaveClass(/menu/);

    assertNoLocalErrors(errors);
  });
});
