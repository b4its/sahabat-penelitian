import { expect, test } from '@playwright/test';

test.use({ baseURL: 'http://127.0.0.1:8123', channel: 'chromium', viewport: { width: 1280, height: 800 } });

test('review tools fit a phone and dim paper only affects screens', async ({ page }) => {
    await page.goto('/editor');
    await page.locator('#btn-status-theme-toggle').click();
    await page.locator('[data-ribbon-tab=view]').click();
    await page.locator('#dim-paper').click();
    const paper = page.locator('#document-page-canvas');
    await expect(paper).toHaveCSS('background-color', 'rgb(234, 230, 220)');
    await page.emulateMedia({ media: 'print' });
    await expect(paper).not.toHaveCSS('background-color', 'rgb(234, 230, 220)');
    await page.emulateMedia({ media: 'screen' });
    await page.reload();
    await expect(paper).toHaveCSS('background-color', 'rgb(234, 230, 220)');
    await page.locator('#status-bar [data-layout-mode=zen]').click();
    await page.mouse.move(350, 360);
    await page.locator('#leave-focus').click();
    await expect(page.locator('#ruler-bar')).toBeVisible();

    await page.setViewportSize({ width: 390, height: 844 });
    await page.locator('#review-mode').click();
    await expect(page.locator('#ribbon-bar')).toBeHidden();
    for (const width of [320, 390, 480]) {
        await page.setViewportSize({ width, height: 844 });
        await expect(page.locator('#review-tools')).toBeVisible();
        expect((await paper.boundingBox()).width).toBeLessThanOrEqual(width);
        for (const selector of ['#review-tools', '#status-bar']) {
            expect(await page.locator(selector).evaluate(el => el.scrollWidth - el.clientWidth)).toBeLessThanOrEqual(1);
        }
    }
    const editor = page.locator('#document-editor');
    await editor.pressSequentially('Data pengamatan');
    await editor.press('Control+a');
    await page.locator('#review-note').click();
    await expect(page.locator('#review-comments-panel')).toContainText('Data pengamatan');
    await page.locator('#btn-close-review-comments').click();
    await page.locator('#review-save').click();
    await expect(page).toHaveURL(/doc=/);
    await page.locator('#review-ai').click();
    await expect(page.locator('#wordcraft-sidebar')).toBeVisible();
    await page.evaluate(() => window.uiController.toggleWordcraftSidebar(false));
    await page.locator('#review-mode').click();
    await expect(page.locator('#ribbon-bar')).toBeVisible();
});

test('AI suggestions can be dismissed, applied and undone without following another selection', async ({ page }) => {
    await page.route('**/api/documents/ai-assistant', route => route.fulfill({ json: {
        success: true, action: 'rewrite', title: 'Parafrase', options: ['Data diperiksa.'],
    } }));
    await page.goto('/editor');
    const editor = page.locator('#document-editor');
    await editor.fill('Data ditinjau.');
    await editor.press('Control+a');
    await page.locator('#office-addins').click();
    const rewrite = page.locator('[data-wordcraft-action=rewrite]:visible').first();
    await rewrite.click();
    const card = page.locator('.writing-result');
    await expect(card.locator('del')).toHaveText('ditinjau.');
    await expect(card.locator('ins')).toHaveText('diperiksa.');
    await card.getByText('Abaikan').click();
    await expect(editor).toHaveText('Data ditinjau.');
    await rewrite.click();
    await expect(card).toBeVisible();
    await editor.press('Control+End');
    await card.getByText('Terapkan').click();
    await expect(editor).toHaveText('Data diperiksa.');
    await editor.press('Control+z');
    await expect(editor).toHaveText('Data ditinjau.');
    await editor.press('Control+a');
    await rewrite.click();
    await expect(card).toBeVisible();
    await editor.fill('Versi terbaru.');
    await card.getByText('Terapkan').click();
    await expect(editor).toHaveText('Versi terbaru.');
    await expect(page.locator('#wordcraft-results-container')).toContainText('Teks asli berubah');
});

test('typed and unlinked references show a local detail card without changing the manuscript', async ({ page }) => {
    await page.goto('/editor');
    const editor = page.locator('#document-editor');
    await editor.fill('(Sari, 2024)');
    await expect.poll(() => page.evaluate(() => CSS.highlights.get('citation-missing')?.size)).toBe(1);
    await editor.click({ position: { x: 25, y: 12 } });
    const preview = page.locator('#citation-preview');
    await expect(preview).toBeVisible();
    await expect(preview).toContainText('belum terhubung');
    await page.keyboard.press('Escape');
    await expect(preview).toBeHidden();
    await editor.fill('Data tersedia.');
    await editor.press('Control+a');
    await page.evaluate(() => window.documentEngine.insertInTextCitation({ title: 'Data terbuka', author: 'Sari', year: '2024' }));
    await page.locator('.citation-mark').click();
    await expect(preview).toContainText('Data terbuka');
    await expect(preview).toContainText('Belum ada DOI');
    await expect(page.locator('#citation-open')).toBeHidden();
    await expect(editor).toContainText('Data tersedia.');
});

test('resume restores a saved caret and the command palette switches pages', async ({ page }) => {
    await page.goto('/editor');
    const editor = page.locator('#document-editor');
    await page.locator('#document-title-input').fill('Studi salinitas');
    await editor.fill('Hasil pengamatan pesisir');
    await editor.press('Home');
    await editor.press('Control+ArrowRight');
    const offset = await page.evaluate(() => getSelection().focusOffset);
    expect(offset).toBeGreaterThan(0);
    await editor.press('Control+s');
    await expect(page).toHaveURL(/doc=/);
    await page.goto('/panel/dashboard');
    await expect(page.locator('.resume-work')).toContainText('Hasil pengamatan pesisir');
    await expect(page.locator('.resume-work')).toContainText('3 kata');
    await page.locator('.resume-work a').click();
    await expect(editor).toBeFocused();
    expect(await page.evaluate(() => getSelection().focusOffset)).toBe(offset);
    for (const url of ['/panel/dashboard','/panel/documents','/panel/ai-studio?tab=connections','/panel/ai-studio/personalize']) {
        await page.goto(url);
        await page.keyboard.press('Control+k');
        const palette = page.locator('#command-palette');
        await expect(palette).toBeVisible();
        await palette.locator('input').fill('salinitas');
        await expect(palette.locator('#palette-documents a').first()).toHaveText('Studi salinitas');
        await page.keyboard.press('Escape');
        await expect(palette).toBeHidden();
    }
    await page.keyboard.press('Meta+k');
    await page.locator('#command-palette input').fill('buat naskah');
    await page.keyboard.press('Enter');
    await expect(page.locator('#modal-create-document')).toBeVisible();
});
