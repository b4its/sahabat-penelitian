import { expect, test } from '@playwright/test';

test.use({ baseURL: 'http://127.0.0.1:8123', channel: 'chromium', viewport: { width: 390, height: 844 } });

async function fits(container) {
    expect(await container.evaluate(el => el.scrollWidth - el.clientWidth)).toBeLessThanOrEqual(1);
}

test('navigation, accordion and calculator respond on mobile', async ({ page }) => {
    await page.goto('/');
    await expect(page.locator('html')).toHaveAttribute('lang', 'id');
    const unnamed = await page.locator('a,button').evaluateAll(elements =>
        elements.filter(el => !el.textContent.trim() && !el.title && !el.getAttribute('aria-label')).length
    );
    expect(unnamed).toBe(0);
    await expect(page.locator('header a[href$="/panel/dashboard"]')).toHaveCount(1);
    await expect(page.locator('a:empty, button:empty')).toHaveCount(0);
    const menu = page.locator('#mobile-menu-toggle');
    await expect(menu).toBeInViewport({ ratio: 1 });
    await menu.click();
    await expect(menu).toHaveAttribute('aria-expanded', 'true');
    await page.keyboard.press('Escape');
    await expect(menu).toHaveAttribute('aria-expanded', 'false');
    await expect(menu).toBeFocused();
    for (const [target, score] of [['thesis', 70], ['conference', 65], ['scopus', 80], ['sinta', 75]]) {
        await page.locator('#target-type').selectOption(target);
        await expect(page.locator('#readiness-percentage')).toHaveText(score + '%');
    }
    const firstTopic = page.locator('.faq-toggle').first();
    await expect(firstTopic).toHaveAttribute('aria-expanded', 'true');
    await firstTopic.click();
    await expect(firstTopic).toHaveAttribute('aria-expanded', 'false');
    for (const button of await page.locator('.faq-toggle').all()) {
        await button.click();
        await expect(button).toHaveAttribute('aria-expanded', 'true');
        await expect(page.locator('#' + await button.getAttribute('aria-controls'))).toBeVisible();
        await expect(page.locator('.faq-toggle[aria-expanded=true]')).toHaveCount(1);
    }
});

test('landing controls stay in place as previews switch', async ({ page }) => {
    for (const width of [320, 390, 768, 1024, 1280, 1536]) {
        await page.setViewportSize({ width, height: 844 });
        await page.goto('/');
        await page.evaluate(() => document.fonts.ready);
        const shifts = await page.evaluate(() => {
            const watched = document.querySelectorAll(
                'h1, .sample-controls button, .claim, #evidence, #source-url, .sample-footer summary, ' +
                '#btn-toggle-demo-track, #features, [data-feature], #review-example, #workflow, #calculator, .checklist label, #faq, .faq-toggle, footer'
            );
            const positions = () => Array.from(watched, element => {
                const { left, top } = element.getBoundingClientRect();
                return [left, top + scrollY];
            });
            const initial = positions();
            const changes = [];
            function measure(action) {
                positions().forEach(([x, y], index) => {
                    const dx = x - initial[index][0];
                    const dy = y - initial[index][1];
                    if (Math.abs(dx) > 1 || Math.abs(dy) > 1) {
                        changes.push({ action, element: watched[index].id || watched[index].tagName, dx, dy });
                    }
                });
            }

            for (const id of ['mobile-menu-toggle', 'theme-toggle', 'review-example']) {
                const button = document.getElementById(id);
                if (!button.offsetWidth) continue;
                button.click();
                measure(id);
                button.click();
                measure(id + ' restored');
            }
            for (const button of document.querySelectorAll(
                '.sample-controls button, .claim, .sample-footer summary, #btn-toggle-demo-track, [data-feature], .faq-toggle'
            )) {
                button.click();
                measure(button.id || button.textContent.trim().slice(0, 20));
            }
            for (const box of [...document.querySelectorAll('.readiness-check')].reverse()) {
                box.click();
                measure('score');
            }
            const target = document.querySelector('#target-type');
            for (const option of target.options) {
                target.value = option.value;
                target.dispatchEvent(new Event('change'));
                measure(option.value);
            }
            return changes;
        });
        expect(shifts, 'Viewport ' + width).toEqual([]);
    }
});

test('document search and selection menu remain usable on mobile', async ({ page }) => {
    await page.goto('/panel/documents');
    await fits(page.locator('.document-table').locator('..'));
    const trigger = page.locator('#btn-select-options-dropdown');
    await trigger.click();
    const menu = page.locator('#menu-select-options');
    const rect = await menu.boundingBox();
    expect(rect.y + rect.height).toBeLessThanOrEqual((await page.locator('.document-table tbody input').first().boundingBox()).y);
    await page.keyboard.press('Escape');
    await expect(menu).toBeHidden();
    await page.locator('input[name=q]').fill('tidak-ditemukan-xyz');
    await page.getByRole('button', { name: 'Cari', exact: true }).click();
    await expect(page.getByText('Semua (0)', { exact: true })).toBeVisible();
});

test('provider readiness excludes failed and demo rows, provider dialog closes and masks its key', async ({ page }) => {
    await page.goto('/panel/ai-studio?tab=connections');
    await expect(page.locator('#stat-active-providers')).toHaveText('0');
    const demoRows = page.locator('.provider-table .test-timestamp').filter({ hasText: 'Mode demo' });
    const demoCount = Number(await page.locator('[data-connection-count=demo]').textContent());
    expect(demoCount).toBeGreaterThanOrEqual(await demoRows.count());
    await page.getByRole('button', { name: 'Tambah Provider Baru' }).first().click();
    const modal = page.locator('#modal-provider');
    await expect(modal).toBeVisible();
    await expect(page.locator('#btn-auto-fetch-models i:visible')).toHaveCount(1);
    await page.getByRole('button', { name: 'Tampilkan kunci API' }).click();
    await expect(page.locator('#input-provider-key')).toHaveAttribute('type', 'text');
    await page.keyboard.press('Escape');
    await expect(modal).toBeHidden();
    await expect(page.locator('#input-provider-key')).toHaveAttribute('type', 'password');
    await page.locator('#tab-btn-chat').click();
    await fits(page.locator('.provider-tabs'));
    await page.locator('#tab-btn-connections').click();
    for (const width of [390, 768, 1024, 1280]) {
        await page.setViewportSize({ width, height: 800 });
        await fits(page.locator('.provider-table').locator('..'));
        const actions = await page.locator('.provider-table tbody tr').first().locator('td').last().boundingBox();
        expect(actions.x + actions.width).toBeLessThanOrEqual(width);
    }
});

test('personalization has a single breadcrumb, title and responsive prompt details', async ({ page }) => {
    await page.goto('/panel/ai-studio/personalize');
    expect((await page.title()).match(/Sahabat Penelitian/g)).toHaveLength(1);
    await expect(page.locator('nav[aria-label="Lokasi halaman"]')).toContainText('Personalisasi Model');
    const detail = page.locator('[id^="btn-inspect-prompt-"]').first();
    await detail.click();
    await expect(detail).toHaveAttribute('aria-expanded', 'true');
    for (const width of [320, 390, 768, 1280]) {
        await page.setViewportSize({ width, height: 800 });
        await fits(page.locator('main'));
        await fits(page.locator('.flow-table').locator('..'));
        const row = page.locator('.flow-details:visible');
        await fits(row);
        await expect(row.getByText(/Tes Hasil Model/).first()).toBeVisible();
    }
});

test('new manuscript dialog has a name and returns keyboard focus', async ({ page }) => {
    await page.goto('/panel/dashboard');
    const open = page.locator('header [aria-label="Buat Naskah Baru"]');
    const modal = page.getByRole('dialog', { name: 'Buat Naskah Riset Baru' });
    for (const width of [390, 1280]) {
        await page.setViewportSize({ width, height: 800 });
        await open.click();
        await expect(modal).toHaveAttribute('aria-modal', 'true');
        await expect(modal.locator('#doc-title')).toBeFocused();
        await fits(modal);
        await modal.getByRole('button', { name: 'Tutup dialog' }).click();
        await expect(modal).toBeHidden();
        await expect(open).toBeFocused();
        await open.click();
        await page.keyboard.press('Escape');
        await expect(modal).toBeHidden();
        await expect(open).toBeFocused();
    }
});

test('focus mode preserves the print rulers, panels and responsive controls', async ({ page }) => {
    await page.goto('/editor');
    const focus = page.locator('#status-bar [data-layout-mode=zen]');
    const pages = page.locator('#document-pages-wrapper');
    const controls = page.locator('.office-search, .office-account, #ruler-bar, #vertical-ruler, #ribbon-bar');
    for (const width of [390, 1280]) {
        await page.setViewportSize({ width, height: 800 });
        const visibility = () => controls.evaluateAll(items => items.map(el => el.offsetWidth > 0));
        const before = await visibility();
        if (width === 1280) expect(before).toEqual([true, true, true, true, true]);
        for (const exit of ['click', 'Escape']) {
            await focus.click();
            await expect(pages).toHaveAttribute('data-view', 'zen');
            await expect(page.locator('#ribbon-bar, #ruler-bar, #vertical-ruler').filter({ visible: true })).toHaveCount(0);
            if (exit === 'click') await focus.click();
            else await page.keyboard.press('Escape');
            await expect(pages).toHaveAttribute('data-view', 'print');
            await expect(focus).toHaveAttribute('aria-pressed', 'false');
            await expect(page.locator('#toast-container')).not.toContainText('Mode fokus aktif');
            expect(await visibility()).toEqual(before);
        }
    }
    await page.locator('[data-ribbon-tab=view]').click();
    await page.locator('#btn-toggle-ruler').click();
    await focus.click();
    await focus.click();
    await expect(page.locator('#ruler-bar')).toBeHidden();
    await expect(page.locator('#vertical-ruler')).toBeHidden();
    await page.setViewportSize({ width: 1680, height: 900 });
    await page.locator('#btn-toggle-outline').click();
    await expect(page.locator('#outline-sidebar')).toBeVisible();
    await focus.click();
    await expect(page.locator('#outline-sidebar')).toBeHidden();
    await page.keyboard.press('Escape');
    await expect(page.locator('#outline-sidebar')).toBeVisible();
});

test('ribbon switches tools without opening dialogs and focus restores the preceding view', async ({ page }) => {
    await page.goto('/editor');
    await expect(page.locator('#office-autosave')).toHaveAccessibleName('AutoSave');
    await expect(page.getByRole('heading', { level: 1 })).toHaveAccessibleName('Editor Naskah');
    const emptyHeadings = await page.locator('h1,h2,h3,h4,h5,h6').evaluateAll(items =>
        items.filter(element => !element.textContent.trim()).map(element => element.outerHTML)
    );
    expect(emptyHeadings).toEqual([]);
    const picker = await page.locator('#ribbon-section').boundingBox();
    const arrow = await page.locator('.ribbon-picker > i').boundingBox();
    expect(arrow.y + arrow.height / 2).toBeCloseTo(picker.y + picker.height / 2, 0);
    expect(arrow.x + arrow.width).toBeLessThan(picker.x + picker.width);
    await expect(page.getByRole('heading', { name: '', exact: true })).toHaveCount(0);
    await fits(page.locator('.office-tabs'));
    const undersized = await page.locator('.office-home button:visible').evaluateAll(buttons =>
        buttons.filter(el => el.offsetWidth < 44 || el.offsetHeight < 44).map(el => el.id || el.title)
    );
    expect(undersized).toEqual([]);
    const next = page.getByRole('button', { name: 'Alat berikutnya' });
    await next.click();
    expect(await page.locator('.office-home').evaluate(el => el.scrollLeft)).toBeGreaterThan(0);
    await page.locator('#ribbon-section').selectOption('references');
    await expect(page.locator('[data-ribbon-panel=references]')).toBeVisible();
    await expect(page.locator('#modal-citation')).toBeHidden();
    await page.setViewportSize({ width: 1280, height: 800 });
    for (const tab of ['design', 'references', 'mailings', 'help']) {
        await page.locator('[data-ribbon-tab=' + tab + ']').click();
        await expect(page.locator('[data-ribbon-panel=' + tab + ']')).toBeVisible();
        await expect(page.locator('.editor-modal:visible')).toHaveCount(0);
    }
    for (const [tab, action, dialog] of [
        ['design', 'open-theme-modal', 'theme-selector'],
        ['references', 'open-source-manager', 'citation'],
    ]) {
        await page.locator('[data-ribbon-tab=' + tab + ']').click();
        await page.locator('[data-ribbon-panel=' + tab + '] [data-action=' + action + ']').click();
        const modal = page.locator('#modal-' + dialog);
        await expect(modal).toBeVisible();
        await modal.getByRole('button', { name: 'Tutup dialog', exact: true }).first().click();
        await expect(modal).toBeHidden();
    }
    const focus = page.locator('#status-bar [data-layout-mode=zen]');
    const web = page.locator('#status-bar [data-layout-mode=web]');
    await web.click();
    await focus.click();
    await expect(page.locator('#ribbon-bar')).toBeHidden();
    await focus.click();
    await expect(page.locator('#ribbon-bar')).toBeVisible();
    await expect(web).toHaveAttribute('aria-pressed', 'true');
    await focus.click();
    await page.keyboard.press('Escape');
    await expect(web).toHaveAttribute('aria-pressed', 'true');
});

test('closing a new manuscript waits for the pending autosave', async ({ page }) => {
    await page.setViewportSize({ width: 1280, height: 800 });
    await page.goto('/editor');
    let attempts = 0;
    await page.route('**/api/documents/server/create', async route => {
        attempts++;
        await new Promise(resolve => setTimeout(resolve, 500));
        await route.continue();
    });
    const started = page.waitForRequest('**/api/documents/server/create');
    const saved = page.waitForResponse('**/api/documents/server/create');
    await page.locator('#document-editor').fill('Uji navigasi saat penyimpanan.');
    await started;
    await page.locator('.office-close').click();
    expect((await saved).ok()).toBe(true);
    await expect(page).toHaveURL(/panel\/documents/);
    expect(attempts).toBe(1);
});

test('a claim selects the matching excerpt and source across styles and keyboard navigation', async ({ page }) => {
    await page.goto('/');
    const link = page.locator('#source-url');
    const claims = page.locator('#demo-studio .claim');
    for (const [index, domain, quote] of [
        [0, 'www.gofair.foundation', 'rich metadata'],
        [1, 'journals.plos.org', 'minimal data set'],
        [0, 'www.gofair.foundation', 'rich metadata'],
    ]) {
        await claims.nth(index).focus();
        await page.keyboard.press('Enter');
        await expect(claims.nth(index)).toHaveAttribute('aria-pressed', 'true');
        await expect(claims.nth(1 - index)).toHaveAttribute('aria-pressed', 'false');
        await expect(page.locator('#source-quote')).toContainText(quote);
        const url = new URL(await link.getAttribute('href'));
        expect(url.hostname).toBe(domain);
        expect(decodeURIComponent(url.hash)).toContain(quote);
    }
    await page.locator('#demo-studio summary').click();
    await expect(page.locator('#demo-bib-output li')).toHaveCount(2);
    const popup = page.locator('.bibliography-panel');
    await expect(popup).toBeVisible();
    await page.keyboard.press('Escape');
    await expect(popup).toBeHidden();
    await expect(page.locator('#demo-studio summary')).toBeFocused();
    await page.locator('#demo-studio summary').click();
    await popup.getByRole('button', { name: 'Tutup daftar pustaka' }).click();
    await expect(popup).toBeHidden();
    await page.locator('[data-style=ieee]').click();
    await expect(page.locator('#demo-bib-output li').last()).toContainText('[2] PLOS');
    await page.locator('#btn-preset-thesis').click();
    await expect(page.locator('#demo-doc-title')).toContainText('3.1');
    await page.locator('#btn-toggle-demo-track').click();
    await expect(page.locator('#demo-doc-abstract del')).toBeVisible();
    for (const width of [320, 390, 768, 1280]) {
        await page.setViewportSize({ width, height: 844 });
        await fits(page.locator('body'));
    }
});

test('feature examples, score and reference links work on mobile and desktop', async ({ page }) => {
    await page.goto('/');
    for (const width of [320, 390, 768, 1280]) {
        await page.setViewportSize({ width, height: 844 });
        for (const feature of ['layout', 'source', 'review']) {
            await page.locator('[data-feature=' + feature + ']').click();
            await expect(page.locator('.paper-example:visible')).toHaveCount(1);
            await expect(page.locator('#example-' + feature)).toBeVisible();
            await fits(page.locator('#features'));
            await fits(page.locator('#workflow'));
            await fits(page.locator('#calculator'));
        }
    }
    const revision = page.locator('#review-example');
    await revision.click();
    await expect(page.locator('#example-review del')).toBeHidden();
    await revision.click();
    await expect(page.locator('#example-review del')).toBeVisible();
    await page.locator('#demo-studio summary').click();
    for (const link of await page.locator('#demo-bib-output a').all()) {
        expect((await link.boundingBox()).height).toBeGreaterThanOrEqual(44);
    }
    await page.locator('#target-type').selectOption('thesis');
    await expect(page.locator('#score-arc')).toHaveAttribute('stroke-dasharray', '70 100');
    await page.locator('.readiness-check').last().press('Tab');
    const faq = page.locator('.faq-toggle').first();
    await expect(faq).toBeFocused();
    await expect(faq).toHaveCSS('outline-width', '3px');
});

test('sidebar and document filters stay usable when space is limited', async ({ page }) => {
    await page.setViewportSize({ width: 1280, height: 800 });
    await page.goto('/panel/dashboard');
    await page.locator('#btn-toggle-desktop-sidebar').click();
    await expect(page.locator('#panel-sidebar a').first()).toHaveAccessibleName(/Sahabat Penelitian/);
    await page.setViewportSize({ width: 390, height: 844 });
    await page.goto('/panel/documents');
    const title = page.locator('.document-table tbody td:nth-child(2) a').first();
    await expect(title).toBeVisible();
    expect((await title.boundingBox()).height).toBeGreaterThanOrEqual(44);
    await page.getByRole('link', { name: 'Terproteksi', exact: true }).click();
    await expect(page.getByText('Tidak ada naskah terproteksi')).toBeVisible();
    await page.getByRole('link', { name: /Lihat semua \(/ }).click();
    await expect(title).toBeVisible();
});

test('demo chat keeps readable outgoing text and time after reload', async ({ page }) => {
    await page.setViewportSize({ width: 1280, height: 800 });
    await page.goto('/panel/ai-studio?tab=chat');
    const preset = page.getByRole('combobox', { name: 'Peran asisten' });
    await expect(preset).toHaveCSS('appearance', 'auto');
    await expect(preset.locator('..').locator('i')).toHaveCount(0);
    const provider = page.locator('#chat-provider-select option').filter({ hasText: '[Demo]' }).first();
    await page.locator('#chat-provider-select').selectOption(await provider.getAttribute('value'), { force: true });
    await page.locator('#chat-user-input').fill('Cek warna teks');
    const sent = page.waitForResponse('**/panel/ai-studio/chat/send');
    await page.locator('#btn-chat-send').click();
    expect((await sent).ok()).toBe(true);
    await expect(page).toHaveURL(/session=/);
    for (const state of ['new', 'stored']) {
        if (state === 'stored') await page.reload();
        await expect(page.locator('.reply-context').last()).toContainText('Demo');
        for (const dark of [false, true]) {
            await page.evaluate(flag => document.documentElement.classList.toggle('dark', flag), dark);
            const message = page.locator('.chat-outgoing').last();
            await expect(message).toContainText('Cek warna teks');
            await expect(message).toHaveCSS('background-color', dark ? 'rgb(118, 199, 179)' : 'rgb(31, 78, 70)');
            const ink = dark ? 'rgb(17, 26, 24)' : 'rgb(255, 255, 255)';
            await expect(message.locator('div').first()).toHaveCSS('color', ink);
            await expect(message.locator('div').last()).toHaveCSS('color', ink);
        }
    }
    const copy = page.locator('[title="Salin Jawaban"]').last();
    await expect(copy).toBeVisible();
    const bounds = await copy.boundingBox();
    expect(Math.min(bounds.width, bounds.height)).toBeGreaterThanOrEqual(44);
});

test('selection toolbar uses the active document theme', async ({ page }) => {
    await page.goto('/editor');
    await page.locator('#document-editor').fill('Pilih teks ini');
    await page.keyboard.press('Control+a');
    const bar = page.locator('#bubble-menu');
    await expect(bar).toBeVisible();
    await expect(bar.locator('[data-align=center]')).toHaveAttribute('aria-pressed', 'false');
    for (const dark of [false, true]) {
        await page.evaluate(flag => document.documentElement.classList.toggle('dark', flag), dark);
        for (const align of await bar.locator('[data-align]').all()) {
            await expect(align).toHaveCSS('color', dark ? 'rgb(232, 234, 237)' : 'rgb(27, 36, 48)');
        }
        await expect(bar.locator('#bubble-ask-ai')).toHaveCSS('background-color', dark ? 'rgb(118, 199, 179)' : 'rgb(31, 78, 70)');
    }
});
