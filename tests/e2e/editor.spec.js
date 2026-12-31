import { test, expect } from '@playwright/test';
import { createServer } from 'node:http';
import { once } from 'node:events';

test.use({
    baseURL: 'http://127.0.0.1:8123',
    channel: 'chromium',
    viewport: { width: 1440, height: 900 }
});

test('readiness and navigation on desktop and mobile', async ({ page }) => {
    await page.goto('/');
    const score = page.locator('#readiness-percentage');
    const advice = page.locator('#readiness-advice');
    await expect(score).toHaveText('75%');
    await page.locator('.readiness-check[data-weight="15"]:not(:checked)').check();
    await expect(score).toHaveText('90%');
    await expect(advice).toContainText('1 elemen yang belum dicentang');
    await page.locator('.readiness-check[data-weight="10"]').check();
    await expect(score).toHaveText('100%');
    await expect(advice).toContainText('Seluruh elemen');

    await page.locator('header a[href$="/editor"]').click();
    await expect(page.locator('#document-editor')).toBeVisible();
    await page.setViewportSize({ width: 390, height: 844 });
    await page.goto('/');
    await page.locator('#mobile-menu-toggle').click();
    await page.locator('header a[href$="/panel/dashboard"]:visible').click();
    await expect(page).toHaveURL(/\/panel\/dashboard$/);
    await expect(page).toHaveTitle(/Dashboard Riset/);
});

test('AI evidence from PDF survives saving, renaming and reopening the same manuscript', async ({ page, context }) => {
    const claim = 'Waktu pemrosesan berkurang 25 persen.';
    const quote = 'Processing time decreased by 25 percent.';
    const model = 'ci-reviewer';
    const provider = createServer(async (request, response) => {
        let body = '';
        for await (const chunk of request) body += chunk;
        const data = JSON.parse(body);
        const input = JSON.parse(data.messages.at(-1).content);
        const index = input.passages.findIndex(text => text.includes(quote));
        if (request.url !== '/api/chat' || data.model !== model || input.claim !== claim || index < 0) {
            response.writeHead(400).end();
            return;
        }
        const content = JSON.stringify({ status: 'supported', index, quote, reason: 'Angka sesuai.' });
        response.writeHead(200, { 'Content-Type': 'application/json' });
        response.end(JSON.stringify({ message: { content } }));
    });
    provider.listen(0, '127.0.0.1');
    await once(provider, 'listening');

    try {
        await page.setContent('<p>Introduction</p><p style="break-before:page">' + quote + '</p>');
        const pdf = await page.pdf();
        await page.goto('/editor');
        const token = await page.locator('meta[name="csrf-token"]').getAttribute('content');
        const registered = await page.request.post('/panel/ai-studio/providers', {
            headers: { Accept: 'application/json', 'X-CSRF-TOKEN': token },
            data: {
                name: 'CI provider', provider: 'ollama', models: [model], default_model: model,
                base_url: 'http://127.0.0.1:' + provider.address().port
            }
        });
        expect(registered.ok()).toBeTruthy();
        const { provider: { uuid } } = await registered.json();
        await page.reload();

        const initialTitle = 'Naskah CI ' + uuid;
        const updatedTitle = 'Revisi CI ' + uuid;
        await page.locator('#document-title-input').fill(initialTitle);
        await page.locator('#document-editor').fill(claim);
        await page.keyboard.press('Control+End');
        await page.keyboard.press('Shift+Home');
        await page.locator('[data-ribbon-tab="review"]').click();
        await page.locator('[data-ribbon-panel="review"] [data-action="insert-citation-modal"]').click();
        await expect(page.locator('#citation-selection')).toHaveText(claim);
        await page.locator('#citation-provider').selectOption(uuid);
        await page.locator('#citation-author').fill('Putri');
        await page.locator('#citation-title').fill('Processing Time');
        await page.locator('#citation-year').fill('2026');
        await page.locator('#citation-pdf').setInputFiles({ name: 'article.pdf', mimeType: 'application/pdf', buffer: pdf });
        await page.locator('#citation-ai-manual').click();
        await expect(page.locator('#citation-ai-result mark')).toHaveText(quote, { timeout: 15000 });
        await page.locator('#citation-ai-apply').click();
        await expect(page.locator('.citation-passage')).toHaveAttribute('data-page', '2');

        await page.keyboard.press('Control+s');
        await expect(page).toHaveURL(/\/editor\?doc=/);
        const savedUrl = page.url();
        await page.locator('#document-title-input').fill(updatedTitle);
        const version = page.waitForResponse(response => response.url().endsWith('/versions') && response.request().method() === 'POST');
        await page.keyboard.press('Control+s');
        expect((await version).status()).toBe(201);
        await page.reload();
        await expect(page).toHaveURL(savedUrl);
        await expect(page.locator('#document-title-input')).toHaveValue(updatedTitle);
        await expect(page.locator('.citation-claim')).toHaveText(claim);
        await page.locator('.citation-mark').click({ modifiers: ['Control', 'Shift'] });
        await expect(page.locator('#pdf-status')).toContainText('Kutipan ditemukan di halaman 2');
        await expect(page.locator('.pdf-hit').first()).toBeVisible();
        await expect(page.locator('#pdf-evidence blockquote')).toHaveText(quote);
        await page.keyboard.press('Escape');
        await expect(page.locator('#pdf-reader')).toBeHidden();
        const opened = context.waitForEvent('page');
        await page.locator('.citation-mark').click({ modifiers: ['Control'] });
        const source = await opened;
        await expect(source).toHaveURL(/#page=2&search=/);
        await source.close();

        await page.goto('/panel/documents');
        await expect(page.locator('tbody tr').filter({ hasText: updatedTitle })).toHaveCount(1);
        await expect(page.locator('tbody tr').filter({ hasText: initialTitle })).toHaveCount(0);
    } finally {
        provider.close();
    }
});
