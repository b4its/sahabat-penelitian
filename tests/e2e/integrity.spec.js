import { expect, test } from '@playwright/test';

test.use({ baseURL: 'http://127.0.0.1:8123', channel: 'chromium', viewport: { width: 1280, height: 800 } });

test('private and disabled modes persist and block cloud requests from the editor', async ({ page }) => {
    await page.goto('/panel/ai-studio?tab=connections');
    for (const mode of ['local', 'off']) {
        await page.locator('#usage-mode').selectOption(mode);
        await page.locator('#ai-usage button').click();
        await page.waitForLoadState();
        await expect(page.locator('#usage-mode')).toHaveValue(mode);
        await page.goto('/editor');
        const result = await page.evaluate(async () => {
            const response = await fetch('/api/documents/ai-assistant', {
                method: 'POST', headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                    'Content-Type': 'application/json', Accept: 'application/json',
                }, body: JSON.stringify({ action: 'grammar', selection: 'Naskah lokal' }),
            });
            return response.status;
        });
        expect(result).toBe(403);
        if (mode === 'off') await expect(page.locator('#wordcraft-provider-select option:not([value=""])')).toHaveCount(0);
        await page.goto('/panel/ai-studio?tab=chat');
        await expect(page.locator('#usage-mode')).toHaveValue(mode);
    }
});

test('citations survive a rewrite and the old assessment expires across save and reload', async ({ page }) => {
    await page.goto('/editor');
    const editor = page.locator('#document-editor');
    const source = 'https://example.org/source';
    await editor.fill('Data meningkat 15%.');
    await editor.press('Control+a');
    await page.evaluate(url => {
        window.documentEngine.insertInTextCitation({ title: 'Riset pesisir', author: 'Dewi', year: '2025', url }, null,
            { quote: 'A rise of 15%.', assessment: 'Didukung', verdict: 'supported', url });
    }, source);
    const mark = page.locator('.citation-mark');
    const original = await mark.evaluate(el => el.outerHTML);
    await editor.press('Control+a');
    let bad = true;
    let selection;
    await page.route('**/api/documents/ai-assistant', route => {
        selection = route.request().postDataJSON().selection;
        const text = bad ? 'Data naik 51%.' : selection.replace('meningkat', 'naik');
        return route.fulfill({ json: { success: true, action: 'rewrite', title: 'Parafrase', options: [text] } });
    });
    await page.locator('#office-addins').click();
    await page.locator('[data-wordcraft-action=rewrite]:visible').first().click();
    const card = page.locator('.writing-result');
    await expect(card.getByRole('button', { name: 'Terapkan' })).toBeDisabled();
    expect(selection).not.toContain('Dewi');
    expect(selection).not.toContain('15%');
    bad = false;
    await page.locator('#wordcraft-retry-btn').click();
    await expect(card.getByRole('button', { name: 'Terapkan' })).toBeEnabled();
    await card.getByRole('button', { name: 'Terapkan' }).click();
    await expect(editor).toContainText('Data naik 15%.');
    expect(await mark.evaluate(el => el.outerHTML)).toEqual(original);
    await page.evaluate(() => window.uiController.toggleWordcraftSidebar(false));
    await page.keyboard.press('Control+s');
    await expect(page).toHaveURL(/doc=/);
    await expect(page.locator('#document-save-status')).toContainText('Tersimpan di server');
    await page.reload();
    await mark.click();
    await expect(page.locator('#citation-assessment')).toContainText('Perlu verifikasi ulang');
    await page.keyboard.press('Escape');
    await page.locator('[data-ribbon-tab=references]').click();
    await page.locator('#open-citation-audit').click();
    await expect(page.locator('#audit-list')).toContainText('Perlu verifikasi ulang');
    await page.route('**/api/documents/citation-source', route => route.fulfill({
        json: { url: source, passages: [{ text: 'The result actually fell by 15%.', paragraph: 2 }] },
    }));
    await page.route('**/api/documents/citation-evidence', route => route.fulfill({
        json: { status: 'contradicted', index: 0, quote: 'The result actually fell by 15%.', reason: 'Arah berbeda.' },
    }));
    await page.locator('#audit-run').click();
    await expect(page.locator('#audit-list strong')).toHaveText('Bertentangan');
    await expect(page.locator('#audit-list')).toContainText('Arah berbeda.');
    await page.keyboard.press('Control+s');
    await expect(page.locator('#document-save-status')).toContainText('Tersimpan di server');
    await page.reload();
    await page.locator('[data-ribbon-tab=references]').click();
    await page.locator('#open-citation-audit').click();
    await expect(page.locator('#audit-list strong')).toHaveText('Bertentangan');
    await page.route('**/api/documents/citation-evidence', route => route.fulfill({ json: { status: 'not_found' } }));
    await page.locator('#audit-run').click();
    await expect(page.locator('#audit-list strong')).toHaveText('Bukti belum ditemukan');
    await expect(page.locator('#audit-list blockquote')).toContainText('Kutipan sebelumnya');
    await page.route('**/api/documents/citation-source', route => route.fulfill({ status: 502, json: { message: 'Sumber tidak tersedia.' } }));
    await page.locator('#audit-run').click();
    await expect(page.locator('#audit-list strong')).toHaveText('Pemeriksaan gagal');
    await page.locator('#audit-preflight summary').click();
    await expect(page.locator('#audit-preflight')).toContainText('Turnitin');
});

test('named snapshots compare the selected versions without restoring', async ({ page }) => {
    await page.goto('/editor');
    const editor = page.locator('#document-editor');
    for (const text of ['Data awal', 'Data sesudah bimbingan']) {
        await editor.fill(text);
        await page.evaluate(name => window.uiController.wordToolsSuite.saveDocument(name), text);
    }
    await page.locator('[data-ribbon-tab=file]').click();
    await page.locator('[data-action=open-version-history-modal]:visible').first().click();
    await expect(page.locator('#version-compare')).toBeVisible();
    await page.locator('#version-before').selectOption({ index: 1 });
    await page.locator('#version-diff').click();
    await expect(page.locator('#version-output del')).toContainText('Data awal');
    await expect(page.locator('#version-output ins')).toContainText('Data sesudah bimbingan');
    await expect(editor).toHaveText('Data sesudah bimbingan');
});
