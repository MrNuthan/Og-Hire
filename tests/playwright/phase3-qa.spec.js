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

test.describe('OG Hire Phase 3 Candidate Operations QA', () => {
  test('9. Candidate Create, Duplicate Mobile Validation, Edit, and Filtered CSV Export', async ({ page }) => {
    const errors = attachErrorCollectors(page);

    // Create candidate with duplicate active mobile -> blocked
    await page.goto('/candidates/create');
    await page.fill('#cf-name', 'Test Duplicate');
    await page.fill('#cf-phone', '9845012345'); // Active on CND_01
    await page.selectOption('#cf-designation', 'DSG_07');
    await page.click('#candidate-edit-form button[type="submit"]');
    await expect(page.locator('#candidate-edit-form .field-error')).toContainText('already active');

    // Create valid candidate with unique mobile
    await page.fill('#cf-name', 'ಪ್ರಿಯಾ ಶರ್ಮಾ');
    await page.fill('#cf-phone', '9880011223');
    await page.fill('#cf-city', 'Mysuru');
    await page.click('#candidate-edit-form button[type="submit"]');
    await page.waitForURL('**/candidates/CND_*');
    await expect(page.locator('#cnd-name')).toContainText('ಪ್ರಿಯಾ ಶರ್ಮಾ');

    // Edit CND_01
    await page.goto('/candidates/CND_01/edit');
    await expect(page.locator('#cf-name')).toHaveValue('Ramesh Iyer');
    await page.fill('#cf-city', 'Bengaluru Urban');
    await page.click('#candidate-edit-form button[type="submit"]');
    await page.waitForURL('**/candidates/CND_01');
    await expect(page.locator('#cnd-facts-wrap')).toContainText('Bengaluru Urban');

    // Filtered CSV Export
    await page.goto('/candidates');
    const [download] = await Promise.all([
      page.waitForEvent('download'),
      page.click('#btn-cnd-export'),
    ]);
    expect(download.suggestedFilename()).toBe('og-hire-candidates-export.csv');

    assertNoLocalErrors(errors);
  });

  test('10. Import Dry-Run Preview, Loose Designation Match, Duplicate Inactive Handling & Capability Gate', async ({ page }) => {
    const errors = attachErrorCollectors(page);
    await page.goto('/candidates/import');

    // Capability gate check
    await page.selectOption('#mock-persona-select', 'recruiter');
    await expect(page.locator('#imp-denied')).toBeVisible();
    await page.selectOption('#mock-persona-select', 'hr');
    await expect(page.locator('#imp-content')).toBeVisible();

    // Load sample batch & run dry-run
    await page.click('#btn-load-sample-import');
    await expect(page.locator('#imp-preview-card')).toBeVisible();
    await expect(page.locator('#imp-summary-kpis .kpi')).toHaveCount(5);
    await expect(page.locator('#imp-preview-table')).toContainText('BDERealEstateSales');
    await expect(page.locator('#imp-preview-table')).toContainText('DUPLICATE_INACTIVE');

    // Confirm mock import
    await page.click('#btn-confirm-import');
    await expect(page.locator('#imp-result-card')).toBeVisible();
    await expect(page.locator('#imp-result-body')).toContainText('duplicates preserved');

    assertNoLocalErrors(errors);
  });

  test('11. Assignment: Unassigned Pool, 50-across-3-Callers Round-Robin, Bulk Assignment, Workload & History', async ({ page }) => {
    const errors = attachErrorCollectors(page);
    await page.goto('/assignments');

    // Capability gate check
    await page.selectOption('#mock-persona-select', 'recruiter');
    await expect(page.locator('#asg-denied')).toBeVisible();
    await page.selectOption('#mock-persona-select', 'hr');
    await expect(page.locator('#asg-content')).toBeVisible();

    // Verify >= 50 unassigned pool & select first 50
    await expect(page.locator('#asg-pool-count')).toContainText('unassigned in pool');
    await page.click('#btn-select-50');
    await expect(page.locator('#asg-selected-count')).toContainText('50 selected');

    // Distribute 50 across 3 callers via Round-Robin
    await expect(page.locator('.rr-caller-cb:checked')).toHaveCount(3);
    await page.click('#btn-assign-rr');
    await expect(page.locator('#toast')).toContainText('Assigned 50 candidate(s) across 3 caller(s).');

    // Reassignment history & workload updated
    await expect(page.locator('#asg-history-table tbody tr').first()).toContainText('Pool Candidate');
    const deepaOpen = await page.locator('#asg-workload-wrap tbody tr').first().locator('td').nth(1).textContent();
    expect(Number(deepaOpen?.trim())).toBeGreaterThanOrEqual(15);

    assertNoLocalErrors(errors);
  });

  test('12. Phase 3 Responsive Layouts & Screenshots (1920px and 400px)', async ({ page }) => {
    const errors = attachErrorCollectors(page);
    const routes = [
      { name: 'candidate-create', url: '/candidates/create' },
      { name: 'candidate-import', url: '/candidates/import' },
      { name: 'assignments', url: '/assignments' },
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
        expect(
          overflow.scrollWidth,
          `Overflow on ${r.url} at ${width}px`
        ).toBeLessThanOrEqual(overflow.innerWidth);

        await page.screenshot({
          path: path.join(SCREENSHOT_DIR, `${r.name}-${width}px.png`),
          fullPage: false,
        });
      }
    }

    assertNoLocalErrors(errors);
  });
});
