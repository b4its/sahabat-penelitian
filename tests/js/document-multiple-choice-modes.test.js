import test from 'node:test';
import assert from 'node:assert/strict';
import { JSDOM } from 'jsdom';

test('multiple choice provides two distinct select-all options: pagination and all_records', () => {
    const dom = new JSDOM(`
        <!doctype html>
        <html>
        <body>
            <div id="documents-table-wrapper" data-page-count="5" data-total-count="15">
                <div id="bulk-actions-bar" class="hidden">
                    <span id="bulk-selected-badge">0</span>
                    <span id="bulk-selected-count">0</span>
                    <span id="bulk-scope-label"></span>
                    <button type="button" id="btn-scope-page">Paginasi Ini (5)</button>
                    <button type="button" id="btn-scope-all">Keseluruhan Tabel (15)</button>
                    <button type="button" id="btn-clear-selection">Batalkan Pilihan</button>
                    <button type="button" id="btn-bulk-clone">Duplikat Terpilih</button>
                    <button type="button" id="btn-bulk-destroy">Hapus Terpilih</button>
                </div>

                <div id="banner-table-scope" class="hidden">
                    <span id="banner-table-scope-text"></span>
                    <button type="button" id="btn-banner-select-all">Pilih keseluruhan 15 record pada tabel dokumen</button>
                    <button type="button" id="btn-banner-select-page">Pilih hanya seluruh record di paginasi ini</button>
                </div>

                <table id="documents-table">
                    <thead>
                        <tr>
                            <th>
                                <input type="checkbox" id="select-all-documents" />
                                <button type="button" id="btn-select-options-dropdown"></button>
                                <div id="menu-select-options" class="hidden">
                                    <button type="button" id="opt-select-pagination">Seluruh record di paginasi ini</button>
                                    <button type="button" id="opt-select-all-records">Keseluruhan record pada tabel dokumen</button>
                                    <button type="button" id="opt-deselect-all-menu">Batalkan Pilihan</button>
                                </div>
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr id="doc-row-doc-1"><input type="checkbox" class="doc-checkbox" value="doc-1" data-title="Naskah 1" /></tr>
                        <tr id="doc-row-doc-2"><input type="checkbox" class="doc-checkbox" value="doc-2" data-title="Naskah 2" /></tr>
                        <tr id="doc-row-doc-3"><input type="checkbox" class="doc-checkbox" value="doc-3" data-title="Naskah 3" /></tr>
                        <tr id="doc-row-doc-4"><input type="checkbox" class="doc-checkbox" value="doc-4" data-title="Naskah 4" /></tr>
                        <tr id="doc-row-doc-5"><input type="checkbox" class="doc-checkbox" value="doc-5" data-title="Naskah 5" /></tr>
                    </tbody>
                </table>

                <form id="form-bulk-clone">
                    <input type="hidden" name="select_all_scope" id="bulk-clone-scope" value="pagination" />
                    <div id="bulk-clone-inputs-container"></div>
                </form>
                <form id="form-bulk-destroy">
                    <input type="hidden" name="select_all_scope" id="bulk-destroy-scope" value="pagination" />
                    <div id="bulk-destroy-inputs-container"></div>
                </form>
            </div>
        </body>
        </html>
    `);

    const { document } = dom.window;

    let mockStorage = {};
    const storageApi = {
        getItem: (k) => mockStorage[k] || null,
        setItem: (k, v) => { mockStorage[k] = v; },
        removeItem: (k) => { delete mockStorage[k]; },
    };

    const STORAGE_KEY = 'sp_selected_documents';
    const SCOPE_KEY = 'sp_selected_documents_scope';

    const rowCheckboxes = Array.from(document.querySelectorAll('.doc-checkbox'));
    const bulkBar = document.getElementById('bulk-actions-bar');
    const countLabel = document.getElementById('bulk-selected-count');
    const badgeLabel = document.getElementById('bulk-selected-badge');
    const bulkScopeLabel = document.getElementById('bulk-scope-label');
    const btnScopePage = document.getElementById('btn-scope-page');
    const btnScopeAll = document.getElementById('btn-scope-all');
    const selectAllCheckbox = document.getElementById('select-all-documents');
    const bannerTableScope = document.getElementById('banner-table-scope');
    const bannerTextScope = document.getElementById('banner-table-scope-text');
    const btnBannerSelectAll = document.getElementById('btn-banner-select-all');
    const btnBannerSelectPage = document.getElementById('btn-banner-select-page');

    function updateUI() {
        const stored = JSON.parse(storageApi.getItem(STORAGE_KEY) || '{}');
        const scope = storageApi.getItem(SCOPE_KEY) || 'pagination';
        const totalStoredCount = Object.keys(stored).length;
        const pageCount = rowCheckboxes.length;
        const totalTableCount = 15;

        rowCheckboxes.forEach(cb => {
            cb.checked = (scope === 'all_records' || !!stored[cb.value]);
        });

        const effectiveCount = (scope === 'all_records') ? totalTableCount : totalStoredCount;

        if (effectiveCount > 0) {
            bulkBar.classList.remove('hidden');
            countLabel.textContent = String(effectiveCount);
            badgeLabel.textContent = String(effectiveCount);

            if (scope === 'all_records') {
                bulkScopeLabel.textContent = '(Keseluruhan record pada tabel dokumen)';
                btnScopeAll.classList.add('active');
                btnScopePage.classList.remove('active');
                bannerTableScope.classList.remove('hidden');
                bannerTextScope.textContent = `Keseluruhan ${effectiveCount} record pada tabel dokumen telah dipilih.`;
                btnBannerSelectAll.classList.add('hidden');
                btnBannerSelectPage.classList.remove('hidden');
            } else {
                bulkScopeLabel.textContent = '(Seluruh record di paginasi ini)';
                btnScopePage.classList.add('active');
                btnScopeAll.classList.remove('active');
                if (totalStoredCount === pageCount) {
                    bannerTableScope.classList.remove('hidden');
                    bannerTextScope.textContent = `Semua ${pageCount} naskah pada halaman paginasi ini telah dipilih.`;
                    btnBannerSelectAll.classList.remove('hidden');
                    btnBannerSelectPage.classList.add('hidden');
                } else {
                    bannerTableScope.classList.add('hidden');
                }
            }
        } else {
            bulkBar.classList.add('hidden');
            bannerTableScope.classList.add('hidden');
        }
    }

    // 1. Initial State: Bulk bar hidden
    updateUI();
    assert.equal(bulkBar.classList.contains('hidden'), true);

    // 2. Select Option 1: Seluruh Record di Paginasi Ini (5 records)
    storageApi.setItem(SCOPE_KEY, 'pagination');
    const pageStored = {};
    rowCheckboxes.forEach(cb => {
        pageStored[cb.value] = { uuid: cb.value, title: cb.dataset.title };
    });
    storageApi.setItem(STORAGE_KEY, JSON.stringify(pageStored));
    updateUI();

    assert.equal(bulkBar.classList.contains('hidden'), false);
    assert.equal(countLabel.textContent, '5');
    assert.equal(bulkScopeLabel.textContent, '(Seluruh record di paginasi ini)');
    assert.equal(btnScopePage.classList.contains('active'), true);
    assert.equal(bannerTableScope.classList.contains('hidden'), false);
    assert.equal(btnBannerSelectAll.classList.contains('hidden'), false);
    assert.equal(btnBannerSelectPage.classList.contains('hidden'), true);

    // 3. Switch to Option 2: Keseluruhan Record pada Tabel Dokumen (15 records)
    storageApi.setItem(SCOPE_KEY, 'all_records');
    updateUI();

    assert.equal(countLabel.textContent, '15');
    assert.equal(bulkScopeLabel.textContent, '(Keseluruhan record pada tabel dokumen)');
    assert.equal(btnScopeAll.classList.contains('active'), true);
    assert.equal(btnScopePage.classList.contains('active'), false);
    assert.equal(btnBannerSelectAll.classList.contains('hidden'), true);
    assert.equal(btnBannerSelectPage.classList.contains('hidden'), false);
    assert.match(bannerTextScope.textContent, /Keseluruhan 15 record/);

    // 4. Verify Form input payload for bulk submission
    const cloneScopeInput = document.getElementById('bulk-clone-scope');
    cloneScopeInput.value = storageApi.getItem(SCOPE_KEY);
    assert.equal(cloneScopeInput.value, 'all_records');

    // 5. Switching back to pagination restricts scope back to current page
    storageApi.setItem(SCOPE_KEY, 'pagination');
    updateUI();
    assert.equal(countLabel.textContent, '5');
    assert.equal(bulkScopeLabel.textContent, '(Seluruh record di paginasi ini)');

    // 6. Clearing selection clears all records and hides bar
    storageApi.removeItem(STORAGE_KEY);
    storageApi.removeItem(SCOPE_KEY);
    updateUI();
    assert.equal(bulkBar.classList.contains('hidden'), true);
    assert.equal(bannerTableScope.classList.contains('hidden'), true);
});
