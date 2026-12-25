import { sourceUrl } from './citation-links.js';
import { readSource, findEvidence } from './citation-evidence.js';
import { accessPdf } from './citation-files.js';
import { claimText, identity, evidenceState, saveAssessment, verdicts } from './citation-state.js';

function preflight(engine) {
    const copy = document.createElement('div');
    for (const body of engine.getAllEditorBodies()) copy.append(body.cloneNode(true));
    const references = copy.querySelectorAll('.bibliography-container,[data-bibliography-block]');
    references.forEach(el => el.remove());
    copy.querySelectorAll('del,header,footer,.table-of-contents').forEach(el => el.remove());
    const quotes = copy.querySelectorAll('blockquote,q');
    quotes.forEach(el => el.remove());
    const text = copy.textContent;
    const direct = quotes.length + (text.match(/“[^”]+”|"[^"]+"/g) || []).length;
    const paragraphs = [...copy.querySelectorAll('p')].map(el => el.textContent.trim().toLowerCase().replace(/\s+/g, ' '))
        .filter(text => text.length >= 80);
    return direct + ' kutipan langsung terindikasi, ' + references.length + ' blok daftar pustaka, '
        + (paragraphs.length - new Set(paragraphs).size) + ' pengulangan paragraf identik (minimal 80 karakter).';
}

export function bindManuscriptAudit(engine) {
    const get = id => document.getElementById(id);
    const panel = get('citation-audit');
    const selector = get('audit-provider');
    const progress = get('audit-progress');
    const running = get('audit-stop');
    const issues = new WeakMap();
    const entries = () => engine.getAllEditorBodies().flatMap(body => [...body.querySelectorAll('.citation-passage')]);
    let controller;
    let timer;

    function render() {
        if (panel.hidden) return;
        const rows = entries();
        const counts = {};
        const list = get('audit-list');
        list.replaceChildren();
        for (const passage of rows) {
            const status = evidenceState(passage, engine);
            const claim = claimText(passage);
            const mark = passage.querySelector('.citation-mark');
            const { quote, page, assessment, reason } = passage.dataset;
            const failed = issues.has(passage);
            const label = failed ? 'Pemeriksaan gagal' : claim ? verdicts[status] : 'Tanpa teks klaim';
            counts[label] = (counts[label] || 0) + 1;
            const row = document.createElement('li');
            const jump = document.createElement('button');
            jump.type = 'button';
            jump.textContent = claim || mark?.textContent || 'Sitasi';
            jump.onclick = () => {
                passage.scrollIntoView({ block: 'center' });
                const range = document.createRange();
                range.selectNodeContents(passage.querySelector('.citation-claim') || passage);
                if (window.CSS?.highlights) CSS.highlights.set('citation-claim', new Highlight(range));
                if (window.innerWidth < 768) close();
            };
            const badge = document.createElement('strong');
            badge.textContent = label;
            badge.dataset.verdict = failed ? 'stale' : status;
            const title = document.createElement('p');
            title.textContent = [mark?.dataset.sourceTitle || mark?.textContent, page && 'hlm. ' + page].filter(Boolean).join(' · ');
            row.append(badge, jump, title);
            if (quote) {
                const excerpt = document.createElement('blockquote');
                excerpt.textContent = (failed || status === 'stale' || status === 'not_found' ? 'Kutipan sebelumnya · ' : '') + quote;
                row.append(excerpt);
            }
            const note = document.createElement('p');
            note.textContent = issues.get(passage) || (status === 'stale'
                ? 'Teks atau data sumber berubah, atau hasil lama belum memiliki rekaman klaim.'
                : [reason, assessment].filter(Boolean).join(' · '));
            row.append(note);
            if (claim && mark) {
                const retry = document.createElement('button');
                retry.type = 'button';
                retry.textContent = 'Periksa klaim';
                retry.disabled = !!controller;
                retry.onclick = () => check([passage]);
                row.append(retry);
            }
            list.append(row);
        }
        get('audit-summary').textContent = rows.length
            ? Object.entries(counts).map(([label, n]) => label + ' ' + n).join(' · ')
            : 'Belum ada sitasi terstruktur. Pilih teks klaim dan tambahkan sitasi dari tab Referensi.';
        get('audit-checks').textContent = preflight(engine);
        get('audit-run').disabled = !!controller || !rows.some(claimText);
    }

    async function check(rows) {
        if (controller) return;
        const locked = () => window.uiController?.wordToolsSuite?.isLocked;
        if (locked()) {
            progress.textContent = 'Buka kunci naskah untuk memperbarui hasil audit.';
            return;
        }
        const provider = selector.selectedOptions[0];
        if (!provider?.value || provider.disabled) {
            progress.textContent = 'Pilih penyedia aktif di AI Studio. Mode demo tidak memverifikasi sumber.';
            return;
        }
        controller = new AbortController();
        const { signal } = controller;
        running.hidden = false;
        selector.disabled = true;
        const articles = new Map();
        let checked = 0;
        let skipped = 0;
        render();
        try {
            for (const passage of rows) {
                if (signal.aborted || locked()) break;
                const mark = passage.querySelector('.citation-mark');
                const claim = claimText(passage);
                if (!mark || !claim || !passage.isConnected) { skipped++; continue; }
                const data = passage.dataset;
                const original = identity(passage, engine);
                const source = engine.getSource(mark.dataset.sourceId);
                const address = sourceUrl(data.passageUrl) || sourceUrl(source?.url) || sourceUrl(source?.doi) || sourceUrl(mark.dataset.sourceUrl);
                const key = data.pdfId || address;
                issues.delete(passage);
                const update = text => { progress.textContent = (checked + skipped + 1) + '/' + rows.length + ' · ' + text; };
                update('Membaca sumber…');
                try {
                    if (!key) throw new Error('Tambahkan DOI, tautan atau PDF di Kelola sumber.');
                    if (!articles.has(key)) {
                        const pdf = data.pdfId ? await accessPdf(data.pdfId) : null;
                        if (data.pdfId && !pdf) throw new Error('PDF tidak tersedia. Periksa koneksi atau buka naskah dari browser asal.');
                        articles.set(key, await readSource(pdf, address, signal));
                    }
                    const article = articles.get(key);
                    signal.throwIfAborted();
                    if (locked()) break;
                    if (!article.passages?.length) throw new Error('Tidak ada teks sumber yang dapat dibaca.');
                    const answer = await findEvidence(claim, provider.value, article.passages, signal, update);
                    signal.throwIfAborted();
                    if (locked()) break;
                    if (!passage.isConnected || original !== identity(passage, engine)) {
                        throw new Error('Teks atau sumber berubah saat diperiksa. Periksa ulang.');
                    }
                    engine.recordHistory();
                    if (answer.quote) {
                        data.quote = answer.quote;
                        data.page = answer.page || '';
                    }
                    const skippedPages = article.skipped ? article.skipped + ' halaman tanpa teks dilewati' : '';
                    saveAssessment(passage, {
                        verdict: answer.status,
                        reason: answer.reason || 'Bukti tidak ditemukan di bagian yang dapat dibaca.',
                        assessment: [verdicts[answer.status], answer.location, provider.textContent.trim(), skippedPages].filter(Boolean).join(' · '),
                    }, engine);
                    engine.handleInput();
                    checked++;
                } catch (error) {
                    if (signal.aborted) break;
                    issues.set(passage, 'Pemeriksaan gagal. ' + error.message);
                    skipped++;
                }
                render();
            }
        } finally {
            progress.textContent = (signal.aborted || locked() ? 'Dihentikan. ' : '') + checked + ' diperiksa, ' + skipped + ' dilewati atau gagal.';
            running.hidden = true;
            selector.disabled = false;
            controller = null;
            render();
        }
    }

    function close() {
        panel.hidden = true;
        controller?.abort();
        observer.disconnect();
        clearTimeout(timer);
    }
    const observer = new MutationObserver(() => {
        clearTimeout(timer);
        timer = setTimeout(render, 220);
    });
    get('open-citation-audit').onclick = () => {
        const provider = get('citation-provider');
        selector.replaceChildren(...Array.from(provider.options, option => option.cloneNode(true)));
        selector.value = provider.value;
        progress.textContent = '';
        panel.hidden = false;
        if (engine.isChunkLoading) engine.flushChunkQueue();
        observer.observe(engine.pagesWrapper || engine.editorEl, { childList: true, characterData: true, subtree: true });
        render();
    };
    get('audit-run').onclick = () => check(entries());
    running.onclick = () => controller?.abort();
    get('audit-close').onclick = close;
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && !panel.hidden) close();
    });
}
