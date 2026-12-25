import { expect, test } from '@playwright/test';

test.use({ baseURL: 'http://127.0.0.1:8123', channel: 'chromium', viewport: { width: 1128, height: 900 } });

test('autosave keeps layout, retries after failure and restores the caret across dialogs', async ({ page }) => {
    await page.goto('/editor');
    await page.locator('#document-editor').fill('kiri kanan');
    await page.locator('[data-ribbon-tab="layout"]').click();
    await page.locator('#layout-margins').selectOption('skripsi');
    const status = page.locator('#document-save-status');
    await expect(status).toContainText('Tersimpan di server pukul');
    await expect(page).toHaveURL(/doc=/);
    await page.reload();
    await expect(page.locator('#layout-margins')).toHaveValue('skripsi');
    await expect(page.locator('#document-editor')).toContainText('kiri kanan');

    await page.locator('#document-editor').press('Control+Home');
    for (let i = 0; i < 5; i++) await page.keyboard.press('ArrowRight');
    await page.locator('[data-ribbon-tab="insert"]').click();
    await page.locator('[data-action="insert-link-modal"]:visible').first().click();
    await page.locator('#link-url-input').fill('bukan-url');
    await page.locator('#btn-confirm-link').click();
    await expect(page.locator('#link-url-input')).toBeVisible();
    await page.locator('#link-url-input').fill('https://example.org/');
    await page.locator('#link-text-input').fill('contoh');
    await page.locator('#btn-confirm-link').click();
    await expect(page.locator('#document-editor')).toHaveText('kiri contohkanan');
    await page.keyboard.press('Control+z');
    await expect(page.locator('#document-editor')).toHaveText('kiri kanan');
    await page.route('**/versions', route => route.abort());
    await page.locator('#document-editor').fill('perubahan luring');
    await expect(status).toContainText('Tersimpan lokal saja');
    await page.unroute('**/versions');
    await status.click();
    await expect(status).toContainText('Tersimpan di server pukul');
    await page.reload();
    await expect(page.locator('#document-editor')).toHaveText('perubahan luring');
});

test('citation styles can cycle back to APA and theme persists', async ({ page }) => {
    await page.goto('/');
    for (const [style, text] of [['apa', '(GO FAIR Foundation, n.d.)'], ['ieee', '[1]'], ['harvard', '(GO FAIR Foundation n.d.)'], ['apa', '(GO FAIR Foundation, n.d.)']]) {
        await page.locator('[data-style="' + style + '"]').click();
        await expect(page.locator('#demo-inline-citation')).toHaveText(text);
    }
    await page.locator('#theme-toggle').click();
    await expect(page.locator('html')).toHaveClass(/dark/);
    await page.reload();
    await expect(page.locator('html')).toHaveClass(/dark/);
});

test('tracked replacements can be rejected or accepted, and PUEBI always reports a result', async ({ page }) => {
    await page.goto('/editor');
    const body = page.locator('#document-editor');
    await body.fill('uji lama');
    await page.locator('[data-ribbon-tab="review"]').click();
    await page.locator('#btn-toggle-track-changes').click();
    await body.press('Control+End');
    await page.keyboard.press('Control+Shift+ArrowLeft');
    await page.keyboard.insertText('baru');
    await expect(body.locator('del')).toHaveText('lama');
    await expect(body.locator('.docx-revision.insert')).toHaveText('baru');
    await page.locator('#btn-review-reject-all').click();
    await expect(body).toHaveText('uji lama');
    await body.press('Control+End');
    await page.keyboard.insertText(' lagi');
    await page.locator('#btn-review-accept-all').click();
    await expect(body.locator('.docx-revision')).toHaveCount(0);
    await expect(body).toHaveText('uji lama lagi');
    await page.locator('#btn-puebi-check').click();
    await expect(page.locator('#puebi-result')).toContainText('Tidak ada temuan');
});

test('a blank document has no references, and DOCX and printed PDF contain the manuscript', async ({ page }) => {
    await page.goto('/editor');
    await expect(page.locator('#stat-words')).toHaveText('0 kata');
    expect(await page.evaluate(() => window.documentEngine.getSources())).toEqual([]);
    const marker = 'Penanda ekspor penelitian';
    await page.locator('#document-editor').fill(marker);
    await expect(page.locator('#stat-words')).toHaveText('3 kata');
    const download = page.waitForEvent('download');
    await page.evaluate(() => window.documentEngine.exportAs('docx'));
    const docx = await download;
    const mammoth = await import('mammoth');
    const content = await mammoth.extractRawText({ path: await docx.path() });
    expect(content.value).toContain(marker);

    const pdf = await page.pdf({ format: 'A4' });
    const { getDocument } = await import('pdfjs-dist/legacy/build/pdf.mjs');
    const task = getDocument({ data: new Uint8Array(pdf) });
    const parsed = await task.promise;
    const first = await parsed.getPage(1);
    const text = (await first.getTextContent()).items.map(item => item.str).join(' ');
    expect(text).toContain(marker);
    await task.destroy();
});

test('the desktop ribbon and paper align at the reference viewport', async ({ page }) => {
    await page.setViewportSize({ width: 1919, height: 1026 });
    await page.goto('/editor');
    await expect(page.locator('#document-editor')).toBeFocused();
    const sheet = await page.locator('#document-page-canvas').boundingBox();
    expect(Math.round(sheet.x)).toBe(567);
    expect(Math.round(sheet.y)).toBe(219);
    expect(Math.round(sheet.width)).toBe(794);
    await expect(page.locator('#outline-sidebar')).toBeHidden();
    await expect(page.locator('#wordcraft-sidebar')).toBeHidden();
    for (const tab of ['file', 'insert', 'layout', 'review', 'view', 'ai', 'home']) {
        await page.locator('[data-ribbon-tab="' + tab + '"]').click();
        const panel = page.locator('[data-ribbon-panel="' + tab + '"]');
        expect(await panel.evaluate(el => el.scrollWidth - el.clientWidth)).toBeLessThanOrEqual(1);
        expect((await page.locator('#document-page-canvas').boundingBox()).y).toBe(sheet.y);
    }
    await expect(page.locator('#wordcraft-sidebar')).toBeVisible();
    await page.locator('#btn-zoom-in').click();
    const enlarged = await page.locator('#document-page-canvas').boundingBox();
    const scale = await page.locator('#ruler-container').boundingBox();
    expect(enlarged.width).toBeCloseTo(sheet.width * 1.1, 0);
    expect(scale.width).toBeCloseTo(enlarged.width, 0);
    expect(scale.x).toBeCloseTo(enlarged.x, 0);
    await page.locator('#btn-zoom-out').click();
    await page.locator('#office-addins').click();
    await page.locator('[data-ribbon-tab="view"]').click();
    await expect(page.locator('#btn-toggle-outline input')).not.toBeChecked();
    await page.locator('#btn-toggle-ruler').click();
    await expect(page.locator('#ruler-bar')).toBeHidden();
    await expect(page.locator('#vertical-ruler')).toBeHidden();
    await page.locator('#btn-toggle-ruler').click();
    await expect(page.locator('#ruler-bar')).toBeVisible();
    await page.locator('[data-ribbon-tab="home"]').click();
    for (const width of [1919, 1128, 768, 390]) {
        await page.setViewportSize({ width, height: 900 });
        const status = await page.locator('#status-bar').boundingBox();
        expect(status.y + status.height).toBeLessThanOrEqual(900);
        const ribbon = page.locator('.office-home');
        expect(await ribbon.evaluate(el => el.clientWidth <= window.innerWidth)).toBe(true);
        await expect(page.locator('#office-addins')).toBeVisible();
        await page.locator('#btn-line-spacing-dropdown').click();
        const menu = page.locator('#line-spacing-dropdown-menu');
        await expect(menu).toBeInViewport({ ratio: 0.99 });
        await page.keyboard.press('Escape');
        await expect(menu).toBeHidden();
    }
});

test('browser tabs identify each workspace, AI view and open manuscript', async ({ page }) => {
    for (const [path, label] of [
        ['/', 'Penulisan Naskah Ilmiah'],
        ['/landing', 'Penulisan Naskah Ilmiah'],
        ['/panel', 'Dashboard Riset'],
        ['/panel/dashboard', 'Dashboard Riset'],
        ['/panel/documents', 'Manajemen Dokumen'],
        ['/panel/ai-studio/personalize', 'Personalisasi AI'],
        ['/panel/ai-studio?tab=connections', 'Koneksi AI'],
        ['/panel/ai-studio?tab=chat', 'Obrolan AI'],
    ]) {
        await page.goto(path);
        await expect(page).toHaveTitle(label + ' | Sahabat Penelitian');
        await expect(page.locator('link[rel=icon][type="image/svg+xml"]')).toHaveCount(1);
    }
    await page.locator('#tab-btn-connections').click();
    await expect(page).toHaveTitle('Koneksi AI | Sahabat Penelitian');
    await page.locator('#tab-btn-chat').click();
    await expect(page).toHaveTitle('Obrolan AI | Sahabat Penelitian');

    await page.goto('/editor/workspace');
    await expect(page).toHaveTitle('Editor Naskah | Sahabat Penelitian');
    await page.goto('/editor');
    await expect(page).toHaveTitle('Editor Naskah | Sahabat Penelitian');
    const icons = await page.locator('link[rel=icon]').evaluateAll(links => Promise.all(links.map(async link => {
        const icon = new Image();
        icon.src = link.href;
        await icon.decode();
        return new URL(link.href).pathname;
    })));
    expect(icons).toEqual(['/favicon.ico', '/favicon.svg']);
    const name = page.locator('#document-title-input');
    await name.fill('Data & Metode');
    await expect(page).toHaveTitle('Data & Metode | Sahabat Penelitian');
    await name.fill('');
    await expect(page).toHaveTitle('Editor Naskah | Sahabat Penelitian');
    await name.fill('Data & Metode');
    await expect(page).toHaveURL(/doc=/);
    await page.reload();
    await expect(page).toHaveTitle('Data & Metode | Sahabat Penelitian');
});
