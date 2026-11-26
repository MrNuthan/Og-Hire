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

function assertNoLocalErrors(errors) {
  expect(errors.pageErrors, 'Uncaught page errors').toEqual([]);
  expect(errors.consoleErrors, 'Console errors').toEqual([]);
  expect(errors.failedRequests, 'Failed local requests').toEqual([]);
  expect(errors.httpErrors, 'HTTP >= 400 local responses').toEqual([]);
}

test.describe('OG Hire Phase 6 Administration & Reporting QA', () => {
  test('19. User Management: capability gate, create user, reset password, and USR-3 deactivation warning', async ({ page }) => {
    const errors = attachErrorCollectors(page);
    await page.goto('/users');

    // HR denied; Admin allowed
    await expect(page.locator('#usr-denied')).toBeVisible();
    await page.selectOption('#mock-persona-select', 'admin');
    await expect(page.locator('#usr-content')).toBeVisible();

    // Create user
    await page.click('#btn-usr-new');
    await expect(page.locator('#usr-form-modal')).toBeVisible();
    await page.fill('#usr-username', 'kavya.rec');
    await page.fill('#usr-name', 'Kavya Hegde');
    await page.selectOption('#usr-role', 'Recruiter / Caller');
    await expect(page.locator('#usr-role-caps')).toContainText('can_log_calls');
    await page.click('#usr-form button[type="submit"]');
    await expect(page.locator('#usr-table-wrap')).toContainText('Kavya Hegde');

    // Deactivation warning on Deepa K (has assigned candidates)
    const deepaRow = page.locator('#usr-table-wrap tbody tr', { hasText: 'Deepa K' });
    await deepaRow.locator('[data-usr-toggle]').click();
    await expect(page.locator('#usr-deactivate-modal')).toBeVisible();
    await expect(page.locator('#usr-deactivate-body')).toContainText('Assigned Candidates Warning (USR-3)');
    await page.click('#btn-confirm-deactivate');
    await expect(deepaRow).toContainText('Inactive');

    await page.selectOption('#mock-persona-select', 'hr');
    assertNoLocalErrors(errors);
  });

  test('20. Master Data: 16 designations, edit CEO flag/probe, and add call outcome', async ({ page }) => {
    const errors = attachErrorCollectors(page);
    await page.goto('/masters');

    await expect(page.locator('#mst-denied')).toBeVisible();
    await page.selectOption('#mock-persona-select', 'admin');
    await expect(page.locator('#mst-content')).toBeVisible();

    await expect(page.locator('#mst-designations-wrap tbody tr')).toHaveCount(16);

    // Edit designation
    await page.locator('[data-mst-des="DSG_02"]').click();
    await expect(page.locator('#mst-des-modal')).toBeVisible();
    await page.fill('#mst-des-probe', 'Updated RERA & site visit probe');
    await page.click('#mst-des-form button[type="submit"]');
    await expect(page.locator('#mst-designations-wrap')).toContainText('Updated RERA & site visit probe');

    // Add call outcome
    await page.click('#btn-mst-new-outcome');
    await page.fill('#mst-out-code', 'DOCUMENTS_PENDING');
    await page.fill('#mst-out-label', 'Documents pending');
    await page.click('#mst-out-form button[type="submit"]');
    await expect(page.locator('#mst-outcomes-wrap')).toContainText('DOCUMENTS_PENDING');

    await page.selectOption('#mock-persona-select', 'hr');
    assertNoLocalErrors(errors);
  });

  test('21. Read-Only Audit Log (redaction + filters) & Dashboard Report CSV Export', async ({ page }) => {
    const errors = attachErrorCollectors(page);

    // Audit log
    await page.goto('/audit');
    await page.selectOption('#mock-persona-select', 'panel');
    await expect(page.locator('#aud-denied')).toBeVisible();

    await page.selectOption('#mock-persona-select', 'admin');
    await expect(page.locator('#aud-content')).toBeVisible();
    await expect(page.locator('#aud-table-wrap')).toContainText('[REDACTED]');
    // Confirm read-only (no Edit/Delete buttons inside audit table)
    await expect(page.locator('#aud-table-wrap button')).toHaveCount(0);

    await page.selectOption('#aud-type', 'Offer');
    await page.click('#btn-aud-filter');
    await expect(page.locator('#aud-table-wrap tbody tr')).toHaveCount(1);

    // Dashboard Report CSV Export
    await page.goto('/dashboard');
    await expect(page.locator('#dash-designation-table tbody tr')).toHaveCount(16);
    const [download] = await Promise.all([
      page.waitForEvent('download'),
      page.click('#btn-dash-export'),
    ]);
    expect(download.suggestedFilename()).toBe('og-hire-dashboard-report.csv');

    await page.selectOption('#mock-persona-select', 'hr');
    assertNoLocalErrors(errors);
  });

  test('22. Phase 6 Responsive Layouts & Screenshots (1920px and 400px)', async ({ page }) => {
    const errors = attachErrorCollectors(page);
    await page.goto('/users');
    await page.selectOption('#mock-persona-select', 'admin');

    const routes = [
      { name: 'users', url: '/users' },
      { name: 'masters', url: '/masters' },
      { name: 'audit', url: '/audit' },
    ];

    for (const width of [1920, 400]) {
      await page.setViewportSize({ width, height: 900 });
      for (const r of routes) {
        await page.goto(r.url);
        await page.waitForTimeout(220);
        const overflow = await page.evaluate(() => ({
          scrollWidth: document.documentElement.scrollWidth,
          innerWidth: window.innerWidth,
        }));
        expect(overflow.scrollWidth, `Overflow on ${r.url} at ${width}px`).toBeLessThanOrEqual(overflow.innerWidth);
        await page.screenshot({
          path: path.join(SCREENSHOT_DIR, `${r.name}-${width}px.png`),
          fullPage: false,
        });
      }
    }

    await page.selectOption('#mock-persona-select', 'hr');
    assertNoLocalErrors(errors);
  });
});
