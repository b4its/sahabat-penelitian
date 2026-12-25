import test from 'node:test';
import assert from 'node:assert/strict';
import { JSDOM } from 'jsdom';
import { DocumentEngine } from '../../resources/js/editor/document-engine.js';
import { bindCitationLinks, passageUrl, sourceUrl, validateClaim } from '../../resources/js/editor/citation-links.js';

test('source links support bare DOIs and restrict navigation to web URLs', () => {
    assert.equal(sourceUrl('doi: 10.1234/example'), 'https://doi.org/10.1234/example');
    for (const unsafe of ['', 'javascript:alert(1)', 'data:text/html,example', 'file:///document.pdf']) {
        assert.equal(sourceUrl(unsafe), '');
    }
});

test('source fragments encode quoted text and preserve a PDF page or HTML section', () => {
    const article = 'https://example.org/paper#results';
    assert.equal(passageUrl(article, 'A-B,   25% & C', ''),
        article + ':~:text=A%2DB%2C%2025%25%20%26%20C');
    assert.equal(passageUrl('https://example.org/web', 'Hasil penelitian', '12'),
        'https://example.org/web#:~:text=Hasil%20penelitian');
    assert.equal(passageUrl('https://example.org/file.pdf#page=2', 'Data uji', '8'),
        'https://example.org/file.pdf#page=8&search=Data%20uji');
});

test('two claims sharing one source keep separate passages after a style change and reload', t => {
    const dom = new JSDOM(
        '<div id="body"><p>Hasil <b>pertama</b>.</p><p>Klaim kedua</p></div>' +
        '<aside id="citation-preview" hidden><strong></strong><mark></mark><p></p><button></button></aside>'
    );
    globalThis.window = dom.window;
    globalThis.document = dom.window.document;
    t.after(() => {
        dom.window.close();
        delete globalThis.window;
        delete globalThis.document;
    });
    const body = document.getElementById('body');
    const engine = Object.assign(Object.create(DocumentEngine.prototype), {
        editorEl: body, sources: [], handleInput() {}, saveSources() {}
    });
    const source = { title: 'Penelitian', author: 'Putri', year: '2024', doi: '10.1234/example' };
    const range = document.createRange();
    range.selectNodeContents(body);
    assert.ok(validateClaim(range, engine));
    const paragraphs = body.querySelectorAll('p');
    paragraphs.forEach((p, i) => {
        range.selectNodeContents(p);
        assert.equal(validateClaim(range, engine), undefined);
        engine.insertInTextCitation({ ...source, id: 'item-' + i }, range, {
            url: 'https://example.org/article', quote: 'Result ' + (i + 1)
        });
    });
    assert.equal(engine.getSources().length, 1);
    assert.equal(body.querySelector('.citation-claim b').textContent, 'pertama');
    engine.updateBibliography('ieee');
    body.innerHTML = engine.getContent();
    engine.sources = [];
    const marks = body.querySelectorAll('.citation-mark');
    assert.deepEqual([...marks].map(mark => mark.textContent), ['[1]', '[1]']);
    range.selectNodeContents(body.querySelector('.citation-claim'));
    assert.ok(validateClaim(range, engine));

    const opened = [];
    window.open = url => opened.push(url);
    bindCitationLinks(engine, assert.fail);
    const click = (element, options) => element.dispatchEvent(new window.MouseEvent('click', {
        bubbles: true, cancelable: true, ...options
    }));
    click(marks[0], {});
    assert.equal(opened.length, 0);
    click(marks[0], { ctrlKey: true });
    click(body.querySelector('b'), { ctrlKey: true, shiftKey: true });
    click(marks[1], { ctrlKey: true, shiftKey: true });
    assert.deepEqual(opened, [
        'https://doi.org/10.1234/example',
        'https://example.org/article#:~:text=Result%201',
        'https://example.org/article#:~:text=Result%202'
    ]);
    assert.equal(document.querySelector('#citation-preview mark').textContent, 'Result 2');
    document.querySelector('#citation-preview button').click();
    assert.equal(document.getElementById('citation-preview').hidden, true);
});
