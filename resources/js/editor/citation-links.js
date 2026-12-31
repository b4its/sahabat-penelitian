import { evidenceState, saveAssessment } from './citation-state.js';
import { bindPdfReader } from './citation-viewer.js';
import { openCitationPdf } from './citation-files.js';

const blockSelector = 'p,li,h1,h2,h3,h4,h5,h6,blockquote,pre,td,th,div';

export function sourceUrl(value) {
    const text = String(value || '').trim().replace(/^doi:\s*/i, '');
    const address = /^10\.\d{4,9}\/\S+$/i.test(text) ? 'https://doi.org/' + text : text;
    if (!URL.canParse(address)) return '';
    const url = new URL(address);
    return ['https:', 'http:'].includes(url.protocol) ? url.href : '';
}

function pdfFragment(hash, quote, page) {
    const params = new URLSearchParams(hash.slice(1));
    if (page) params.set('page', page);
    if (quote) params.set('search', quote);
    return '#' + params.toString().replace(/\+/g, '%20');
}

export function passageUrl(address, quote, page) {
    const url = new URL(address);
    const text = quote.trim().replace(/\s+/g, ' ');
    if (/\.pdf$/i.test(url.pathname)) {
        url.hash = pdfFragment(url.hash, text, page);
    } else if (text) {
        const fragment = url.hash.split(':~:')[0];
        url.hash = fragment + ':~:text=' + encodeURIComponent(text).replace(/-/g, '%2D');
    }
    return url.href;
}

function closestBlock(node) {
    return (node.nodeType === 1 ? node : node.parentElement)?.closest(blockSelector);
}

export function validateClaim(range, engine) {
    if (!range) return;
    const body = engine.getAllEditorBodies().find(el => el.contains(range.startContainer));
    if (!body || !body.contains(range.endContainer)) {
        return 'Pilih ulang klaim dalam satu halaman naskah.';
    }
    if (range.collapsed) return;
    const fragment = range.cloneContents();
    if (closestBlock(range.startContainer) !== closestBlock(range.endContainer) || fragment.querySelector(blockSelector)) {
        return 'Pilih teks klaim dalam satu paragraf.';
    }
    if (fragment.querySelector('[contenteditable="false"]') ||
        [...body.querySelectorAll('.citation-passage, .citation-mark')].some(el => range.intersectsNode(el))) {
        return 'Pilih teks klaim yang belum memiliki tautan sitasi.';
    }
}

export function placeCitation(engine, mark, range, evidence) {
    const body = range
        ? engine.getAllEditorBodies().find(el => el.contains(range.startContainer))
        : engine.getActiveEditor();
    if (!range) {
        range = document.createRange();
        range.selectNodeContents(body);
        range.collapse(false);
    }

    const passage = document.createElement('span');
    passage.className = 'citation-passage';
    if (evidence.url) passage.dataset.passageUrl = evidence.url;
    if (evidence.quote) passage.dataset.quote = evidence.quote;
    if (evidence.page) passage.dataset.page = evidence.page;
    if (evidence.pdfId) passage.dataset.pdfId = evidence.pdfId;
    if (evidence.assessment) passage.dataset.assessment = evidence.assessment;

    if (!range.collapsed && range.toString().trim()) {
        const claim = document.createElement('span');
        claim.className = 'citation-claim';
        claim.append(range.extractContents());
        passage.append(claim, ' ');
    } else {
        range.collapse(false);
    }
    passage.append(mark);
    if (evidence.verdict) saveAssessment(passage, evidence, engine);
    const space = document.createTextNode('\u00a0');
    const fragment = document.createDocumentFragment();
    fragment.append(passage, space);
    range.insertNode(fragment);
    body.focus();
    window.getSelection().collapse(space, 1);
    engine.rememberRange();
    engine.handleInput();
}

export function bindCitationLinks(engine, notify) {
    const container = engine.pagesWrapper || engine.editorEl;
    const preview = document.getElementById('citation-preview');
    if (!container || !preview) return;

    const open = preview.querySelector('#citation-open');
    const manage = preview.querySelector('#citation-manage');
    const byline = preview.querySelector('#citation-byline');
    const targetFor = (mark, source) => sourceUrl(mark?.dataset.sourceUrl) || sourceUrl(source?.url) || sourceUrl(source?.doi);
    const unresolved = watchUnlinkedCitations(container, engine, targetFor);
    const close = () => {
        preview.hidden = true;
        window.CSS?.highlights?.delete('citation-claim');
    };
    const reader = bindPdfReader(close);
    preview.querySelector('button').addEventListener('click', close);
    manage?.addEventListener('click', () => {
        close();
        document.querySelector('[data-action="open-source-manager"]')?.click();
    });
    const showLink = (url, pdfId, quote, page) => {
        if (!open) return;
        open.hidden = !(pdfId || url);
        open.href = url ? passageUrl(url, quote, page) : '#';
        open.onclick = pdfId ? event => {
            event.preventDefault();
            openCitationPdf(pdfId, pdfFragment('', quote, page), notify);
        } : null;
    };
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape') close();
    });
    container.addEventListener('input', close);
    document.addEventListener('pointerdown', event => {
        if (!preview.contains(event.target) && !reader?.panel.contains(event.target)) close();
    });

    container.addEventListener('mousedown', event => {
        // Shift-click would otherwise extend the editing selection before the link opens.
        if ((event.ctrlKey || event.metaKey) && event.shiftKey && event.target.closest('.citation-passage, .citation-mark')) {
            event.preventDefault();
        }
    });
    container.addEventListener('click', event => {
        if (event.altKey || event.button !== 0) return;
        const modified = event.ctrlKey || event.metaKey;
        if (!modified && event.shiftKey) return;
        const passage = event.target.closest('.citation-passage');
        const mark = passage?.querySelector('.citation-mark') || event.target.closest('.citation-mark');
        const anchor = event.target.closest('a[href]');
        if (!modified && !mark) {
            const typed = unresolved?.(event);
            if (typed) {
                preview.querySelector('strong').textContent = typed;
                preview.querySelector('mark').textContent = '';
                preview.querySelector('#citation-assessment').textContent = '';
                preview.querySelector('p').hidden = true;
                byline.textContent = 'Teks sitasi ini belum terhubung. Pilih klaim di naskah, lalu buka Kelola Sumber untuk menambahkan sitasi.';
                open.hidden = true;
                preview.hidden = false;
            }
            return;
        }
        if (!mark && (!anchor || event.shiftKey || anchor.closest('.table-of-contents, .toc-link, .toc-item'))) return;

        if (!modified && passage && !event.target.closest('.citation-mark')) return;
        event.preventDefault();
        event.stopPropagation();
        const source = mark && engine.getSource(mark.dataset.sourceId);
        const link = targetFor(mark, source);
        const evidenceLink = sourceUrl(passage?.dataset.passageUrl);
        const pdfId = passage?.dataset.pdfId;
        const state = passage && evidenceState(passage, engine);
        const { quote = '', page = '' } = state === 'not_found' ? {} : passage?.dataset || {};
        const address = evidenceLink || link;
        const pdfUrl = address && /\.pdf$/i.test(new URL(address).pathname);
        if (modified && !event.shiftKey) {
            const target = anchor ? sourceUrl(anchor.href) : pdfUrl ? address : link || evidenceLink;
            if (pdfId) openCitationPdf(pdfId, pdfFragment('', quote, page), notify);
            else if (target) window.open(pdfUrl && target === address ? passageUrl(target, quote, page) : target, '_blank', 'noopener,noreferrer');
            else notify('Sitasi ini belum memiliki DOI atau URL sumber.', 'warning');
            return;
        }

        reader?.close();
        close();
        const claim = passage?.querySelector('.citation-claim') || mark;
        const range = document.createRange();
        range.selectNodeContents(claim);
        if (window.CSS?.highlights && window.Highlight) {
            window.CSS.highlights.set('citation-claim', new window.Highlight(range));
        } else if (modified) {
            const selection = window.getSelection();
            selection.removeAllRanges();
            selection.addRange(range);
        }

        const label = mark.dataset.sourceTitle || source?.title || mark.textContent;
        preview.querySelector('strong').textContent = page ? label + ' · Halaman ' + page : label;
        preview.querySelector('mark').textContent = quote;
        const assessment = preview.querySelector('#citation-assessment');
        if (assessment) {
            assessment.textContent = state === 'stale' ? 'Perlu verifikasi ulang. Klaim atau sumber berubah.'
                : [passage?.dataset.assessment, passage?.dataset.reason].filter(Boolean).join(' · ');
        }
        preview.querySelector('p').hidden = Boolean(quote) || state === 'not_found';
        if (reader && (pdfId || pdfUrl)) {
            reader.open({ id: pdfId, url: address, title: label, quote, page,
                assessment: assessment?.textContent || '', stale: state === 'stale' });
            return;
        }
        if (byline) {
            byline.textContent = [source?.author || mark.dataset.author, source?.year || mark.dataset.year,
                !address && !pdfId ? 'Belum ada DOI, tautan, atau PDF.' : ''].filter(Boolean).join(' · ');
        }
        showLink(address, pdfId, quote, page);
        preview.hidden = false;
        if (!modified) return;
        if (pdfId) {
            openCitationPdf(pdfId, pdfFragment('', quote, page), notify);
            return;
        }
        if (!address) {
            notify('Sitasi ini belum memiliki DOI atau URL sumber.', 'warning');
            return;
        }
        window.open(passageUrl(address, quote, page), '_blank', 'noopener,noreferrer');
    }, true);
}

// Paint ranges outside the editable HTML so the indicators never enter history or exports.
function watchUnlinkedCitations(container, engine, targetFor) {
    if (!window.CSS?.highlights || !window.Highlight) return;
    const typed = new WeakMap();
    const refresh = () => {
        const highlights = new Highlight();
        for (const mark of container.querySelectorAll('.citation-mark')) {
            const passage = mark.closest('.citation-passage');
            if (targetFor(mark, engine.getSource(mark.dataset.sourceId)) ||
                sourceUrl(passage?.dataset.passageUrl) || passage?.dataset.pdfId) continue;
            const range = document.createRange();
            range.selectNodeContents(passage || mark);
            highlights.add(range);
        }
        for (const body of engine.getAllEditorBodies()) {
            const walker = document.createTreeWalker(body, NodeFilter.SHOW_TEXT);
            while (walker.nextNode()) {
                const node = walker.currentNode;
                typed.delete(node);
                if (!/[[(]/.test(node.data) || node.parentElement.closest('a,.citation-mark,.citation-passage,.bibliography-container,[data-bibliography-block],.table-of-contents,code,pre,del')) continue;
                const ranges = [];
                for (const match of node.data.matchAll(/\([\p{Lu}][\p{L} .&’'-]{1,65},? (?:19|20)\d{2}[a-z]?\)|\[\d{1,3}\]/gu)) {
                    const range = document.createRange();
                    range.setStart(node, match.index);
                    range.setEnd(node, match.index + match[0].length);
                    ranges.push(range);
                    highlights.add(range);
                }
                if (ranges.length) typed.set(node, ranges);
            }
        }
        CSS.highlights.set('citation-missing', highlights);
    };
    let timer;
    new MutationObserver(() => {
        clearTimeout(timer);
        timer = setTimeout(refresh, 180);
    }).observe(container, { subtree: true, childList: true, characterData: true, attributes: true,
        attributeFilter: ['data-source-url', 'data-pdf-id', 'data-passage-url'] });
    refresh();
    return event => {
        const position = document.caretPositionFromPoint?.(event.clientX, event.clientY);
        const node = position?.offsetNode ?? document.caretRangeFromPoint?.(event.clientX, event.clientY)?.startContainer;
        return typed.get(node)?.find(range => [...range.getClientRects()].some(box =>
            box.left <= event.clientX && event.clientX <= box.right && box.top <= event.clientY && event.clientY <= box.bottom
        ))?.toString();
    };
}
