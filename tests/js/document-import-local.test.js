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
            <div id="modal-import-manuscript" class="editor-modal"></div>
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
    ui.closeModal = (m) => m?.classList.add('hidden');
    ui.openModal = (m) => m?.classList.remove('hidden');

    // Mock backend fetch
    let requestedUrl = '';
    let requestedMethod = '';
    let customTitleSent = '';
    globalThis.fetch = async (url, opts) => {
        requestedUrl = url;
        requestedMethod = opts.method;
        if (opts.body && opts.body.data) {
            customTitleSent = opts.body.data.title;
        }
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

    const result = await ui.importLocalFileToSystem(mockFile, 'Judul Override');

    assert.equal(requestedMethod, 'POST');
    assert.equal(requestedUrl, '/api/documents/server/initial-uuid-123/import-local');
    assert.equal(customTitleSent, 'Judul Override');
    assert.equal(result.success, true);
    assert.equal(titleSet, 'Studi Kriptografi Post-Quantum 2026');
    assert.equal(contentSet.includes('Konten tersimpan di database sistem.'), true);
    assert.equal(formatBadgeSet, 'docx');
    assert.equal(window.currentDocUuid, 'doc-persisted-456');
    assert.equal(document.getElementById('new-manuscript-import-banner').classList.contains('hidden'), true);
});

test('Xishie Studio new manuscript modal and dedicated import modal interaction', async () => {
    const dom = new JSDOM(`
        <!doctype html>
        <html>
        <head>
            <meta name="csrf-token" content="mock-csrf-token">
        </head>
        <body>
            <button data-action="new-document">Dokumen Baru</button>
            <button data-action="open-import-modal">Impor Naskah</button>

            <!-- New manuscript modal -->
            <div id="modal-new-manuscript" class="editor-modal hidden">
                <input id="new-manuscript-title-input" value="" />
                <button id="btn-choice-import-manuscript">Impor</button>
                <button id="btn-choice-blank-manuscript">Lembar Kosong</button>
            </div>

            <!-- Dedicated import modal in Xishie Studio -->
            <div id="modal-import-manuscript" class="editor-modal hidden">
                <form id="form-editor-import-manuscript">
                    <input type="file" id="editor-import-modal-file-input" />
                    <div id="editor-import-file-badge" class="hidden">
                        <span id="editor-import-file-name"></span>
                        <span id="editor-import-file-size"></span>
                    </div>
                    <button id="btn-editor-clear-file">&times;</button>
                    <input id="editor-import-title-override" value="" />
                    <button type="submit" id="btn-submit-editor-import">Kirim</button>
                </form>
            </div>

            <div id="new-manuscript-import-banner" class="hidden"></div>
            <div id="toast-container"></div>
            <input id="document-title-input" value="Naskah Awal" />
        </body>
        </html>
    `, { url: 'http://localhost/editor' });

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
    const mockEngine = {
        setTitle: (t) => { titleSet = t; },
        setContent: (c) => { contentSet = c; },
        setFormatBadge: () => {},
        newBlankDocument: () => {},
    };

    const ui = Object.create(UiController.prototype);
    ui.engine = mockEngine;
    ui.showToast = () => {};
    ui.openModal = (m) => m?.classList.remove('hidden');
    ui.closeModal = (m) => m?.classList.add('hidden');

    // Bind modals and new document
    ui.bindNewDocument();
    ui.bindModals();

    const newDocBtn = document.querySelector('[data-action="new-document"]');
    const newDocModal = document.getElementById('modal-new-manuscript');
    const importModal = document.getElementById('modal-import-manuscript');
    const btnChoiceImport = document.getElementById('btn-choice-import-manuscript');
    const btnChoiceBlank = document.getElementById('btn-choice-blank-manuscript');

    // 1. Click "Dokumen Baru" opens #modal-new-manuscript
    newDocBtn.click();
    assert.equal(newDocModal.classList.contains('hidden'), false, 'Modal new manuscript harus terbuka');

    // 2. Click "Impor Naskah dari Komputer Lokal" opens #modal-import-manuscript and closes #modal-new-manuscript
    btnChoiceImport.click();
    assert.equal(newDocModal.classList.contains('hidden'), true, 'Modal new manuscript harus tertutup');
    assert.equal(importModal.classList.contains('hidden'), false, 'Modal import manuscript harus terbuka');

    // 3. Testing blank manuscript choice
    let createdServerDoc = false;
    ui.createBlankServerDocument = async (title) => {
        createdServerDoc = true;
        titleSet = title;
        document.getElementById('new-manuscript-import-banner').classList.remove('hidden');
    };

    newDocBtn.click();
    document.getElementById('new-manuscript-title-input').value = 'Riset Baru Sistem Multi-Agent';
    btnChoiceBlank.click();

    assert.equal(createdServerDoc, true, 'createBlankServerDocument harus terpanggil');
    assert.equal(titleSet, 'Riset Baru Sistem Multi-Agent');
    assert.equal(document.getElementById('new-manuscript-import-banner').classList.contains('hidden'), false);
});
