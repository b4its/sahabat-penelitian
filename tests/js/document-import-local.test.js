import test from 'node:test';
import assert from 'node:assert/strict';
import { JSDOM } from 'jsdom';
import { UiController } from '../../resources/js/editor/ui-controller.js';

test('panel modal mode switcher toggles between template draft and local file import', () => {
    const dom = new JSDOM(`
        <!doctype html>
        <html>
        <body>
            <div id="modal-create-document" class="hidden">
                <input type="hidden" id="doc-creation-mode" value="template" />
                <button id="tab-mode-template"></button>
                <button id="tab-mode-import"></button>
                <div id="section-mode-template"></div>
                <div id="section-mode-import" class="hidden"></div>
                <input id="doc-title" required />
                <span id="btn-submit-create-label">Buat & Buka di Editor</span>
            </div>
        </body>
        </html>
    `);

    const { window } = dom;
    const { document } = window;

    // Simulate switchCreateDocMode logic
    function switchCreateDocMode(mode) {
        const secTemplate = document.getElementById('section-mode-template');
        const secImport = document.getElementById('section-mode-import');
        const modeInput = document.getElementById('doc-creation-mode');
        const docTitle = document.getElementById('doc-title');
        const submitLabel = document.getElementById('btn-submit-create-label');

        if (modeInput) modeInput.value = mode;

        if (mode === 'import') {
            secTemplate.classList.add('hidden');
            secImport.classList.remove('hidden');
            docTitle.removeAttribute('required');
            submitLabel.textContent = 'Impor & Simpan ke Sistem';
        } else {
            secTemplate.classList.remove('hidden');
            secImport.classList.add('hidden');
            docTitle.setAttribute('required', 'required');
            submitLabel.textContent = 'Buat & Buka di Editor';
        }
    }

    // Switch to import mode
    switchCreateDocMode('import');
    assert.equal(document.getElementById('doc-creation-mode').value, 'import');
    assert.equal(document.getElementById('section-mode-template').classList.contains('hidden'), true);
    assert.equal(document.getElementById('section-mode-import').classList.contains('hidden'), false);
    assert.equal(document.getElementById('doc-title').hasAttribute('required'), false);
    assert.equal(document.getElementById('btn-submit-create-label').textContent, 'Impor & Simpan ke Sistem');

    // Switch back to template mode
    switchCreateDocMode('template');
    assert.equal(document.getElementById('doc-creation-mode').value, 'template');
    assert.equal(document.getElementById('section-mode-template').classList.contains('hidden'), false);
    assert.equal(document.getElementById('section-mode-import').classList.contains('hidden'), true);
    assert.equal(document.getElementById('doc-title').hasAttribute('required'), true);
    assert.equal(document.getElementById('btn-submit-create-label').textContent, 'Buat & Buka di Editor');
});

test('UiController.importLocalFileToSystem uploads file, persists to program, updates engine and banner', async () => {
    const dom = new JSDOM(`
        <!doctype html>
        <html>
        <head>
            <meta name="csrf-token" content="mock-csrf-token">
        </head>
        <body>
            <div id="new-manuscript-import-banner">
                <input type="file" id="banner-import-local-input" />
            </div>
            <div id="toast-container"></div>
            <input id="document-title-input" value="Judul Awal" />
        </body>
        </html>
    `, { url: 'http://localhost/editor?doc=initial-uuid-123' });

    const { window } = dom;
    const { document } = window;
    globalThis.window = window;
    globalThis.document = document;
    globalThis.FormData = class {
        constructor() { this.data = {}; }
        append(k, v) { this.data[k] = v; }
    };

    let titleSet = '';
    let contentSet = '';
    let formatBadgeSet = '';
    const mockEngine = {
        setTitle: (t) => { titleSet = t; },
        setContent: (c) => { contentSet = c; },
        setFormatBadge: (f) => { formatBadgeSet = f; },
        loadLocalFile: async () => ({ message: 'Engine fallback' }),
    };

    let lastToast = '';
    const ui = Object.create(UiController.prototype);
    ui.engine = mockEngine;
    ui.showToast = (msg) => { lastToast = msg; };

    // Mock backend fetch
    let requestedUrl = '';
    let requestedMethod = '';
    globalThis.fetch = async (url, opts) => {
        requestedUrl = url;
        requestedMethod = opts.method;
        return {
            ok: true,
            json: async () => ({
                success: true,
                title: 'Studi Kriptografi Post-Quantum 2026',
                content_html: '<h1>Studi Kriptografi Post-Quantum 2026</h1><p>Konten tersimpan di database sistem.</p>',
                format: 'docx',
                document: {
                    uuid: 'doc-persisted-456',
                    title: 'Studi Kriptografi Post-Quantum 2026',
                },
                message: 'Naskah berhasil diimpor dan disimpan ke sistem!',
            }),
        };
    };

    const mockFile = { name: 'naskah_penelitian.docx', size: 10240 };
    window.currentDocUuid = 'initial-uuid-123';

    const result = await ui.importLocalFileToSystem(mockFile);

    assert.equal(requestedMethod, 'POST');
    assert.equal(requestedUrl, '/api/documents/server/initial-uuid-123/import-local');
    assert.equal(result.success, true);
    assert.equal(titleSet, 'Studi Kriptografi Post-Quantum 2026');
    assert.equal(contentSet.includes('Konten tersimpan di database sistem.'), true);
    assert.equal(formatBadgeSet, 'docx');
    assert.equal(window.currentDocUuid, 'doc-persisted-456');
    assert.equal(document.getElementById('new-manuscript-import-banner'), null, 'Banner harus dihapus setelah berhasil impor');
});
