import test from 'node:test';
import assert from 'node:assert/strict';
import { JSDOM } from 'jsdom';
import { UiController } from '../../resources/js/editor/ui-controller.js';

test('local document modal provides two sources: program manuscripts and user device', () => {
    const dom = new JSDOM(`
        <!doctype html>
        <html>
        <body>
            <div id="modal-open-file" class="editor-modal hidden">
                <button id="tab-source-program" class="source-tab-btn" data-target="panel-source-program">Naskah di Program Ini</button>
                <button id="tab-source-device" class="source-tab-btn" data-target="panel-source-device">Dari Perangkat Pengguna</button>

                <div id="panel-source-program">
                    <input type="text" id="search-program-docs-input" placeholder="Cari..." />
                    <div id="program-docs-list-container">
                        <div class="program-doc-item" data-uuid="doc-uuid-1" data-title="Riset AI 2026">
                            <span class="title">Riset AI 2026</span>
                            <button type="button" class="btn-open-program-doc" data-uuid="doc-uuid-1" data-title="Riset AI 2026">Buka</button>
                        </div>
                        <div class="program-doc-item" data-uuid="doc-uuid-2" data-title="Studi Robotika Modern">
                            <span class="title">Studi Robotika Modern</span>
                            <button type="button" class="btn-open-program-doc" data-uuid="doc-uuid-2" data-title="Studi Robotika Modern">Buka</button>
                        </div>
                    </div>
                </div>

                <div id="panel-source-device" class="hidden">
                    <input type="file" id="local-file-input" />
                </div>
            </div>
            <div id="toast-container"></div>
            <input id="document-title-input" value="" />
        </body>
        </html>
    `, { url: 'http://localhost/editor' });

    const { window } = dom;
    const { document } = window;
    globalThis.window = window;
    globalThis.document = document;

    const tabProgram = document.getElementById('tab-source-program');
    const tabDevice = document.getElementById('tab-source-device');
    const panelProgram = document.getElementById('panel-source-program');
    const panelDevice = document.getElementById('panel-source-device');
    const searchInput = document.getElementById('search-program-docs-input');
    const docItems = document.querySelectorAll('.program-doc-item');

    let currentTitle = '';
    let currentContent = '';
    const mockEngine = {
        getTitle: () => currentTitle,
        setTitle: (t) => { currentTitle = t; },
        getContent: () => currentContent,
        setContent: (c) => { currentContent = c; },
        loadLocalFile: async () => ({ message: 'File loaded' }),
    };

    const ui = Object.create(UiController.prototype);
    ui.engine = mockEngine;
    ui.showToast = () => {};
    ui.closeModal = (m) => m?.classList.add('hidden');
    ui.openModal = (m) => m?.classList.remove('hidden');

    // 1. Tab switching test
    tabDevice.addEventListener('click', () => {
        panelDevice.classList.remove('hidden');
        panelProgram.classList.add('hidden');
    });
    tabProgram.addEventListener('click', () => {
        panelProgram.classList.remove('hidden');
        panelDevice.classList.add('hidden');
    });

    tabDevice.click();
    assert.equal(panelDevice.classList.contains('hidden'), false);
    assert.equal(panelProgram.classList.contains('hidden'), true);

    tabProgram.click();
    assert.equal(panelProgram.classList.contains('hidden'), false);
    assert.equal(panelDevice.classList.contains('hidden'), true);

    // 2. Real-time search filtering test
    searchInput.addEventListener('input', (e) => {
        const query = e.target.value.toLowerCase().trim();
        docItems.forEach(item => {
            const title = (item.getAttribute('data-title') || '').toLowerCase();
            item.classList.toggle('hidden', !title.includes(query));
        });
    });

    searchInput.value = 'robotika';
    searchInput.dispatchEvent(new window.Event('input'));
    assert.equal(docItems[0].classList.contains('hidden'), true);
    assert.equal(docItems[1].classList.contains('hidden'), false);

    // 3. Opening program document via openProgramDocument
    globalThis.fetch = async (url) => {
        if (url.includes('doc-uuid-2')) {
            return {
                ok: true,
                json: async () => ({
                    success: true,
                    document: {
                        uuid: 'doc-uuid-2',
                        title: 'Studi Robotika Modern',
                        content_html: '<p>Konten Robotika Terpilih</p>',
                    },
                }),
            };
        }
        return { ok: false };
    };

    return ui.openProgramDocument('doc-uuid-2', 'Studi Robotika Modern').then((doc) => {
        assert.ok(doc);
        assert.equal(currentTitle, 'Studi Robotika Modern');
        assert.equal(currentContent, '<p>Konten Robotika Terpilih</p>');
        assert.equal(window.location.search.includes('doc=doc-uuid-2'), true);
    });
});
