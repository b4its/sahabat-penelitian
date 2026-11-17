import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { JSDOM } from 'jsdom';

function setup() {
    const dom = new JSDOM(`<!doctype html><body>
        <input id="select-all-providers" type="checkbox">
        <button id="provider-select-options-toggle"></button>
        <div id="provider-select-options" class="hidden" data-all-url="/all">
            <button id="provider-select-page"></button>
            <button id="provider-select-all-records"></button>
            <button id="provider-deselect-all"></button>
        </div>
        <div id="bulk-actions-bar" class="hidden"><span id="bulk-selected-count"></span><span id="bulk-selected-badge"></span></div>
        <button id="btn-clear-selection"></button>
        <div id="provider-row-one"><input class="provider-checkbox" type="checkbox" value="one" data-name="One"></div>
        <div id="provider-row-two"><input class="provider-checkbox" type="checkbox" value="two" data-name="Two"></div>
    </body>`, { url: 'http://localhost', runScripts: 'outside-only' });
    const source = readFileSync('resources/views/panel/ai-studio/index.blade.php', 'utf8');
    const functions = source.slice(source.indexOf("    const PROVIDER_STORAGE_KEY"), source.indexOf('    // Open Single Delete Modal'));
    const init = source.slice(source.indexOf('        const selectAllCheckbox', source.indexOf('// Auto-init on page load')), source.indexOf('        // Bulk Destroy Action Handler'));
    dom.window.eval(`${functions}\n(() => { ${init} updateProviderSelectionUI(); })()`);
    return dom.window;
}

test('page and all-record choices update selection and allow individual deselection', async () => {
    const window = setup();
    const doc = window.document;
    window.fetch = async () => ({ ok: true, json: async () => ({ providers: [
        { uuid: 'one', name: 'One' }, { uuid: 'two', name: 'Two' }, { uuid: 'three', name: 'Three' },
    ] }) });
    doc.getElementById('provider-select-page').click();
    assert.equal(doc.getElementById('bulk-selected-count').textContent, '2');
    doc.getElementById('provider-select-all-records').click();
    await new Promise(resolve => setImmediate(resolve));
    assert.equal(doc.getElementById('bulk-selected-count').textContent, '3');
    doc.querySelector('[value="one"]').click();
    assert.equal(doc.getElementById('bulk-selected-count').textContent, '2');
    assert.equal(doc.querySelector('[value="one"]').checked, false);
    doc.getElementById('provider-deselect-all').click();
    assert.equal(doc.getElementById('bulk-selected-count').textContent, '0');
});

test('failed or stale all-record requests do not overwrite the current selection', async () => {
    const window = setup();
    const doc = window.document;
    let finish;
    window.fetch = () => new Promise(resolve => { finish = resolve; });
    doc.getElementById('provider-select-all-records').click();
    doc.getElementById('provider-select-page').click();
    finish({ ok: true, json: async () => ({ providers: [{ uuid: 'three', name: 'Three' }] }) });
    await new Promise(resolve => setImmediate(resolve));
    assert.equal(doc.getElementById('bulk-selected-count').textContent, '2');
    let message;
    window.alert = text => { message = text; };
    window.fetch = async () => ({ ok: false });
    doc.getElementById('provider-select-all-records').click();
    await new Promise(resolve => setImmediate(resolve));
    assert.match(message, /Gagal memilih semua provider/);
    assert.equal(doc.getElementById('bulk-selected-count').textContent, '2');
});
