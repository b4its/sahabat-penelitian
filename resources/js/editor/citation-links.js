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
    if (page || /\.pdf$/i.test(url.pathname)) {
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
    const space = document.createTextNode('\u00a0');
    const fragment = document.createDocumentFragment();
    fragment.append(passage, space);
    range.insertNode(fragment);
    body.focus();
    window.getSelection().collapse(space, 1);
}

export function bindCitationLinks(engine, notify) {
    const container = engine.pagesWrapper || engine.editorEl;
    const preview = document.getElementById('citation-preview');
    if (!container || !preview) return;

    const close = () => {
        preview.hidden = true;
        window.CSS?.highlights?.delete('citation-claim');
    };
    preview.querySelector('button').addEventListener('click', close);
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape') close();
    });
    container.addEventListener('input', close);

    container.addEventListener('mousedown', event => {
        // Shift-click would otherwise extend the editing selection before the link opens.
        if ((event.ctrlKey || event.metaKey) && event.shiftKey && event.target.closest('.citation-passage, .citation-mark')) {
            event.preventDefault();
        }
    });
    container.addEventListener('click', event => {
        if (!(event.ctrlKey || event.metaKey) || event.altKey || event.button !== 0) return;
        const passage = event.target.closest('.citation-passage');
        const mark = passage?.querySelector('.citation-mark') || event.target.closest('.citation-mark');
        const anchor = event.target.closest('a[href]');
        if (!mark && (!anchor || event.shiftKey || anchor.closest('.table-of-contents, .toc-link, .toc-item'))) return;

        event.preventDefault();
        event.stopPropagation();
        const source = mark && engine.getSource(mark.dataset.sourceId);
        const link = sourceUrl(mark?.dataset.sourceUrl) || sourceUrl(source?.url) || sourceUrl(source?.doi);
        const evidenceLink = sourceUrl(passage?.dataset.passageUrl);
        const pdfId = passage?.dataset.pdfId;
        if (!event.shiftKey) {
            const target = anchor ? sourceUrl(anchor.href) : link || evidenceLink;
            if (target) window.open(target, '_blank', 'noopener,noreferrer');
            else if (pdfId) openCitationPdf(pdfId, '', notify);
            else notify('Sitasi ini belum memiliki DOI atau URL sumber.', 'warning');
            return;
        }

        close();
        const claim = passage?.querySelector('.citation-claim') || mark;
        const range = document.createRange();
        range.selectNodeContents(claim);
        if (window.CSS?.highlights && window.Highlight) {
            window.CSS.highlights.set('citation-claim', new window.Highlight(range));
        } else {
            const selection = window.getSelection();
            selection.removeAllRanges();
            selection.addRange(range);
        }

        const { quote = '', page = '' } = passage?.dataset || {};
        const label = mark.dataset.sourceTitle || source?.title || mark.textContent;
        preview.querySelector('strong').textContent = page ? label + ' · Halaman ' + page : label;
        preview.querySelector('mark').textContent = quote;
        const assessment = preview.querySelector('#citation-assessment');
        if (assessment) assessment.textContent = passage?.dataset.assessment || '';
        preview.querySelector('p').hidden = Boolean(quote);
        preview.hidden = false;

        if (pdfId) {
            openCitationPdf(pdfId, pdfFragment('', quote, page), notify);
            return;
        }
        const address = evidenceLink || link;
        if (!address) {
            notify('Sitasi ini belum memiliki DOI atau URL sumber.', 'warning');
            return;
        }
        window.open(passageUrl(address, quote, page), '_blank', 'noopener,noreferrer');
    }, true);
}
