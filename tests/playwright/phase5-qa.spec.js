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

test.describe('OG Hire Phase 5 Offers & Resumes QA', () => {
  test('16. Offers: blocking reasons (OFR-3), HR CTC proposal (OFR-1), and MD approve/reject (OFR-2, OFR-4)', async ({ page }) => {
    const errors = attachErrorCollectors(page);
    await page.goto('/offers');

    // Capability gate
    await page.selectOption('#mock-persona-select', 'panel');
    await expect(page.locator('#ofr-denied')).toBeVisible();
    await page.selectOption('#mock-persona-select', 'hr');
    await expect(page.locator('#ofr-content')).toBeVisible();

    // Blocked candidate CND_05 (missing deciding + CEO final rounds)
    await page.selectOption('#ofr-candidate', 'CND_05');
    await expect(page.locator('#ofr-blocking-box')).toBeVisible();
    await expect(page.locator('#ofr-blocking-box')).toContainText('Deciding interview round has not been cleared');
    await expect(page.locator('#ofr-blocking-box')).toContainText('Mandatory CEO Final Round');
    await expect(page.locator('#btn-ofr-propose')).toBeDisabled();

    // Eligible candidate CND_09 (both deciding + CEO rounds cleared)
    await page.selectOption('#ofr-candidate', 'CND_09');
    await expect(page.locator('#ofr-eligible-box')).toBeVisible();
    await expect(page.locator('#btn-ofr-propose')).toBeEnabled();

    await page.fill('#ofr-ctc', '1250000');
    await expect(page.locator('#ofr-ctc-preview')).toHaveText('₹12,50,000');
    await page.fill('#ofr-notes', 'Phase 5 offer proposal');
    await page.click('#btn-ofr-propose');

    await expect(page.locator('#ofr-table-wrap tbody tr').first()).toContainText('Anand Krishnan');
    await expect(page.locator('#ofr-table-wrap tbody tr').first()).toContainText('Pending MD Approval');

    // Switch to Admin/MD to Approve new offer & Reject OFR_01
    await page.selectOption('#mock-persona-select', 'admin');
    const firstRow = page.locator('#ofr-table-wrap tbody tr').first();
    await firstRow.locator('[data-decision="Approved"]').click();
    await expect(firstRow).toContainText('Approved');

    const pendingRow = page.locator('#ofr-table-wrap tbody tr', { hasText: 'OFR_01' });
    await pendingRow.locator('[data-decision="Rejected"]').click();
    await expect(pendingRow).toContainText('Rejected');

    await page.selectOption('#mock-persona-select', 'hr');
    assertNoLocalErrors(errors);
  });

  test('17. Resumes: PDF/DOCX validation, version history (v1->v3), and authorized download UI', async ({ page }) => {
    const errors = attachErrorCollectors(page);
    await page.goto('/resumes');

    await expect(page.locator('#res-table-wrap tbody tr')).toHaveCount(3);

    // Invalid .txt file blocked
    await page.setInputFiles('#res-file', {
      name: 'bad-file.txt',
      mimeType: 'text/plain',
      buffer: Buffer.from('not a resume'),
    });
    await page.click('#resume-upload-form button[type="submit"]');
    await expect(page.locator('#resume-upload-form .field-error')).toContainText('Only PDF and DOCX files are allowed.');

    // Valid .pdf upload for CND_05 creates v3 while preserving v2 and v1
    await page.selectOption('#res-candidate', 'CND_05');
    await page.setInputFiles('#res-file', {
      name: 'Priya_Menon_Final_v3.pdf',
      mimeType: 'application/pdf',
      buffer: Buffer.from('%PDF-1.4 mock'),
    });
    await page.click('#resume-upload-form button[type="submit"]');
    await expect(page.locator('#res-table-wrap tbody tr').first()).toContainText('v3');
    await expect(page.locator('#res-table-wrap tbody tr')).toHaveCount(4);

    // Authorized download uses controller endpoint
    await page.locator('#res-table-wrap tbody tr').first().locator('[data-res-download]').click();
    await expect(page.locator('#toast')).toContainText('/resumes/download/');

    assertNoLocalErrors(errors);
  });

  test('18. Phase 5 Responsive Layouts & Screenshots (1920px and 400px)', async ({ page }) => {
    const errors = attachErrorCollectors(page);
    const routes = [
      { name: 'offers', url: '/offers' },
      { name: 'resumes', url: '/resumes' },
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
