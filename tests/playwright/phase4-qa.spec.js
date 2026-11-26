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

test.describe('OG Hire Phase 4 Interview Management QA', () => {
  test('13. Schedule Interview: valid rounds, non-blocking panel clash warning, and CEO Final Round', async ({ page }) => {
    const errors = attachErrorCollectors(page);
    await page.goto('/interviews/schedule');

    // Capability gate
    await page.selectOption('#mock-persona-select', 'recruiter');
    await expect(page.locator('#sch-denied')).toBeVisible();
    await page.selectOption('#mock-persona-select', 'hr');
    await expect(page.locator('#sch-content')).toBeVisible();

    // CND_05 (HeadOfLegalA) has R1, R2 [Deciding], CEO [CEO Final]
    await page.selectOption('#sch-candidate', 'CND_05');
    await expect(page.locator('#sch-round option')).toHaveCount(3);

    // Trigger panel clash warning (Sandhya Hegde at 2026-11-27T15:30 clashes with ITV_01)
    await page.fill('#sch-datetime', '2026-11-27T15:30');
    await page.locator('.sch-panel-cb[value="Sandhya Hegde"]').check();
    await expect(page.locator('#sch-clash-warning')).toBeVisible();
    await expect(page.locator('#sch-clash-warning')).toContainText('Panel Clash Warning');

    // Select CEO Final Round and schedule (non-blocking)
    await page.selectOption('#sch-round', 'CEO');
    await expect(page.locator('.sch-panel-cb[value="CEO (Oraiyan Groups)"]')).toBeChecked();
    await page.click('#btn-sch-submit');
    await page.waitForURL('**/interviews/ITV_*');

    // Verify CEO Final Round badge & CEO-only scorecard rule (INT-4)
    await expect(page.locator('#itv-facts-wrap')).toContainText('CEO Final Round');
    await expect(page.locator('#itv-ceo-note')).toBeVisible();

    // Switch persona to CEO and submit scorecard once (INT-4 & INT-6)
    await page.selectOption('#mock-persona-select', 'ceo');
    await expect(page.locator('#itv-feedback-form')).toBeVisible();
    await page.selectOption('#fb-verdict', 'Cleared');
    await page.fill('#fb-notes', 'CEO approved for offer stage.');
    await page.click('#btn-fb-submit');

    await expect(page.locator('#itv-feedback-list')).toContainText('CEO approved for offer stage.');
    await expect(page.locator('#itv-locked-note')).toContainText('Resubmission is blocked');
    await expect(page.locator('#itv-feedback-form')).toBeHidden();

    // Restore HR persona
    await page.selectOption('#mock-persona-select', 'hr');
    assertNoLocalErrors(errors);
  });

  test('14. Panel Scorecard One-Time Lock (INT-6) & Reschedule Lineage (INT-7)', async ({ page }) => {
    const errors = attachErrorCollectors(page);

    // Panel member submits feedback once on ITV_01
    await page.goto('/interviews/ITV_01');
    await page.selectOption('#mock-persona-select', 'panel');
    await expect(page.locator('#itv-feedback-form')).toBeVisible();
    await page.selectOption('#fb-verdict', 'Cleared');
    await page.fill('#fb-notes', 'Strong RERA & title verification.');
    await page.click('#btn-fb-submit');
    await expect(page.locator('#itv-feedback-list')).toContainText('Strong RERA & title verification.');
    await expect(page.locator('#itv-locked-note')).toContainText('Resubmission is blocked');

    // HR reschedules ITV_02 and preserves original record
    await page.selectOption('#mock-persona-select', 'hr');
    await page.goto('/interviews/ITV_02');
    await page.click('#btn-open-reschedule');
    await expect(page.locator('#reschedule-modal')).toBeVisible();
    await page.fill('#rs-datetime', '2026-11-29T11:30');
    await page.click('#reschedule-form button[type="submit"]');
    await page.waitForURL('**/interviews/ITV_*');

    await expect(page.locator('#itv-lineage-note')).toContainText('Rescheduled from ITV_02');
    await page.goto('/interviews/ITV_02');
    await expect(page.locator('#itv-facts-wrap')).toContainText('Rescheduled');
    await expect(page.locator('#itv-lineage-note')).toContainText('Rescheduled to');

    assertNoLocalErrors(errors);
  });

  test('15. Phase 4 Responsive Layouts & Screenshots (1920px and 400px)', async ({ page }) => {
    const errors = attachErrorCollectors(page);
    const routes = [
      { name: 'interview-schedule', url: '/interviews/schedule' },
      { name: 'interview-detail', url: '/interviews/ITV_01' },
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

    assertNoLocalErrors(errors);
  });
});
