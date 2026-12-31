import { saveCitationPdf } from './citation-files.js';

export function bindPdfPicker(modal) {
    const get = id => modal.querySelector('#' + id);
    const input = get('citation-pdf');
    const sync = get('pdf-sync');
    const picker = get('pdf-picker');
    const query = get('pdf-query');
    const hits = get('pdf-hits');
    const status = get('pdf-picker-status');
    const quote = get('citation-quote');
    const page = get('citation-page');
    let controller, extraction, article;
    let saving = false;

    function describeStorage() {
        get('pdf-storage-note').textContent = sync.checked
            ? 'Saat disisipkan, PDF bisa dibaca oleh pengguna yang memiliki akses ke naskah.'
            : 'Berkas PDF hanya disimpan di browser ini. Teks kutipan tetap ikut tersimpan di naskah.';
    }

    function render() {
        hits.replaceChildren();
        if (!article) return;
        const term = query.value.toLowerCase().trim().replace(/\s+/g, ' ');
        const matches = article.passages.filter(p => p.text.toLowerCase().includes(term));
        status.textContent = matches.length + ' paragraf ditemukan dari ' + article.pages + ' halaman.';
        let count = 0;
        const more = document.createElement('button');
        more.type = 'button';
        more.textContent = 'Tampilkan lebih banyak';
        more.onclick = () => {
            more.remove();
            for (const item of matches.slice(count, count + 20)) {
                const button = document.createElement('button');
                button.type = 'button';
                const label = document.createElement('strong');
                label.textContent = 'Halaman ' + item.page + ' · Paragraf ' + item.paragraph;
                button.append(label, document.createTextNode(item.text));
                button.onclick = () => {
                    page.value = item.page;
                    quote.value = item.text;
                    quote.dispatchEvent(new Event('input', { bubbles: true }));
                    status.textContent = label.textContent + ' dipilih. Periksa kutipan lalu sisipkan sitasi.';
                    quote.focus();
                };
                hits.append(button);
                count++;
            }
            if (matches.length > count) hits.append(more);
        };
        more.click();
    }

    function reset() {
        controller?.abort();
        article = extraction = null;
        picker.hidden = true;
        query.value = '';
        page.removeAttribute('max');
        hits.replaceChildren();
    }

    input.onchange = () => {
        reset();
        const file = input.files[0];
        if (!file) return;
        picker.hidden = false;
        describeStorage();
        status.textContent = 'Membaca paragraf PDF…';
        controller = new AbortController();
        const { signal } = controller;
        extraction = import('./citation-pdf.js').then(m => m.pdfPassages(file, signal));
        extraction.then(result => {
            if (signal.aborted) return;
            article = result;
            page.max = result.pages;
            render();
        }).catch(error => {
            if (!signal.aborted) status.textContent = error.message;
        });
    };
    modal.addEventListener('citation-close', reset);
    query.oninput = render;
    sync.onchange = describeStorage;

    return {
        read: () => extraction,
        async save() {
            if (saving) return null;
            const file = input.files[0];
            if (!file) return '';
            const { signal } = controller;
            saving = true;
            try {
                if (page.value && article && Number(page.value) > article.pages) {
                    page.reportValidity();
                    return null;
                }
                status.textContent = 'Menyimpan PDF…';
                const id = await saveCitationPdf(file, sync.checked);
                return signal.aborted || file !== input.files[0] ? null : id;
            } catch (error) {
                if (!signal.aborted) {
                    status.textContent = error.message;
                    status.scrollIntoView({ block: 'nearest' });
                }
                return null;
            } finally {
                saving = false;
            }
        }
    };
}
