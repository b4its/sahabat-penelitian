import { expect, test } from '@playwright/test';

test.use({ baseURL: 'http://127.0.0.1:8123', channel: 'chromium', viewport: { width: 1280, height: 800 } });

async function createPaper(page) {
    await page.setContent('<style>p {font: 17px serif; width: 240px; margin-top: 320px; break-before:page}</style>' +
        [1, 2, 3, 4, 5].map(n => '<p>Temuan nomor ' + n + ' membahas pengaruh umpan balik pada hasil pembelajaran.</p>').join(''));
    return { name: 'paper.pdf', mimeType: 'application/pdf', buffer: await page.pdf() };
}

async function selectClaim(page, index) {
    await page.locator('#document-editor p').nth(index).evaluate(el => {
        const range = document.createRange();
        range.selectNodeContents(el);
        window.getSelection().removeAllRanges();
        window.getSelection().addRange(range);
    });
    await page.locator('[data-ribbon-tab="review"]').click();
    await page.locator('[data-ribbon-panel="review"] [data-action="insert-citation-modal"]').click();
    await expect(page.locator('#citation-selection')).toContainText('Klaim');
}

test('manual evidence survives a failed AI call and opens two exact passages on a second device', async ({ page, browser }) => {
    const paper = await createPaper(page);
    await page.goto('/editor');
    await page.locator('#document-editor').evaluate(el => {
        el.focus();
        el.innerHTML = '<p>Klaim pertama.</p><p>Klaim kedua.</p>';
        el.dispatchEvent(new Event('input', { bubbles: true }));
    });
    await selectClaim(page, 0);
    await page.locator('#citation-author').fill('Dewi');
    await page.locator('#citation-title').fill('Pembelajaran');
    await page.locator('#citation-year').fill('2026');
    await page.locator('#citation-pdf').setInputFiles(paper);
    await expect(page.locator('#pdf-picker-status')).toContainText('5 halaman');
    await page.route('**/api/documents/citation-evidence', route =>
        route.fulfill({ status: 502, json: { message: 'Ollama tidak aktif.' } }));
    await page.locator('#citation-ai-manual').click();
    await expect(page.locator('#citation-ai-status')).toContainText('manual');
    await page.locator('#pdf-query').fill('nomor 2');
    await expect(page.locator('#pdf-hits button')).toHaveCount(1);
    await page.locator('#pdf-hits button').click();
    await expect(page.locator('#citation-page')).toHaveValue('2');
    await page.locator('#btn-confirm-citation').click();
    await expect(page.locator('.citation-passage')).toHaveAttribute('data-pdf-id', /^server-/);
    await selectClaim(page, 1);
    await page.locator('[data-citation-nav="manage"]').click();
    await page.locator('#citation-pdf').setInputFiles(paper);
    await page.locator('#citation-quote').fill('nomor 4 membahas pengaruh umpan balik');
    await page.locator('#citation-page').fill('4');
    await page.locator('.btn-manage-cite').first().click();
    await expect(page.locator('.citation-passage')).toHaveCount(2);
    expect(await page.locator('.citation-passage').evaluateAll(els => new Set(els.map(el => el.dataset.pdfId)).size)).toBe(1);
    await page.keyboard.press('Control+s');
    await expect(page).toHaveURL(/doc=/);
    await expect(page.locator('#document-save-status')).toContainText('Tersimpan di server');

    const other = await browser.newPage({ viewport: { width: 1280, height: 800 } });
    const errors = [];
    other.on('pageerror', error => errors.push(error.message));
    await other.goto(page.url());
    const marks = other.locator('.citation-mark');
    const status = other.locator('#pdf-status');
    const reader = other.locator('#pdf-reader');
    await marks.first().click();
    await expect(status).toHaveText('Kutipan ditemukan di halaman 2.');
    await expect(other.locator('#pdf-total')).toHaveText('/ 5');
    expect(await other.locator('.pdf-hit').count()).toBeGreaterThan(1);
    await marks.last().click({ modifiers: ['Control', 'Shift'] });
    await expect(status).toHaveText('Kutipan ditemukan di halaman 4.');
    await other.locator('#pdf-next').click();
    await expect(status).toContainText('tidak ditemukan');
    await expect(other.locator('.pdf-hit')).toHaveCount(0);
    await other.locator('#pdf-prev').click();
    await expect(status).toHaveText('Kutipan ditemukan di halaman 4.');
    await other.locator('#pdf-zoom-in').click();
    await expect(other.locator('.pdf-hit').first()).toBeVisible();
    await marks.first().click();
    await expect(status).toHaveText('Kutipan ditemukan di halaman 2.');
    await other.keyboard.press('Escape');
    await expect(reader).toBeHidden();
    await other.setViewportSize({ width: 390, height: 844 });
    await marks.last().click();
    await expect(status).toHaveText('Kutipan ditemukan di halaman 4.');
    await expect(other.locator('.pdf-hit').first()).toBeInViewport();
    expect(await reader.evaluate(el => el.scrollWidth - el.clientWidth)).toBe(0);
    await other.locator('#pdf-close').click();
    await expect(reader).toBeHidden();
    expect(errors).toEqual([]);
    await other.close();
});

test('a browser-only file needs no network request for insertion or lookup', async ({ page }) => {
    const file = await createPaper(page);
    await page.goto('/editor');
    await page.locator('#document-editor').fill('Klaim');
    await page.keyboard.press('Control+a');
    await page.locator('[data-ribbon-tab="review"]').click();
    await page.locator('[data-ribbon-panel="review"] [data-action="insert-citation-modal"]').click();
    await page.locator('#citation-author').fill('Putri');
    await page.locator('#citation-title').fill('Umpan balik');
    await page.locator('#citation-pdf').setInputFiles(file);
    await page.locator('#pdf-sync').uncheck();
    await page.locator('#citation-quote').fill('nomor 4 membahas');
    const requests = [];
    page.on('request', req => { if (req.url().includes('/citation-')) requests.push(req.url()); });
    await page.locator('#btn-confirm-citation').click();
    await page.locator('.citation-mark').click();
    await expect(page.locator('#pdf-status')).toHaveText('Kutipan ditemukan di halaman 4.');
    expect(requests.filter(url => url.includes('/api/'))).toEqual([]);
});
