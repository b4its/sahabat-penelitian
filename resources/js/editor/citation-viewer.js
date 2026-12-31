import { accessPdf } from './citation-files.js';

function normalize(text) {
    return text.normalize('NFKC').toLowerCase().replace(/[\s\u00ad\u200b]/gu, '');
}

// Keep original UTF-16 offsets so a single range can cross line and font boundaries.
export function quoteRange(spans, quote) {
    const needle = normalize(quote);
    if (!needle) return null;
    let text = '';
    const offsets = [];
    for (const span of spans) {
        const node = span.firstChild;
        if (!node?.data) continue;
        let start = 0;
        for (const char of node.data) {
            const value = normalize(char);
            const end = start + char.length;
            for (let i = 0; i < value.length; i++) offsets.push({ node, start, end });
            text += value;
            start = end;
        }
    }
    const index = text.indexOf(needle);
    if (index < 0) return null;
    const first = offsets[index];
    const last = offsets[index + needle.length - 1];
    const range = document.createRange();
    range.setStart(first.node, first.start);
    range.setEnd(last.node, last.end);
    return range;
}

async function loadFile({ id, url }, signal) {
    if (id) {
        const blob = await accessPdf(id);
        if (!blob) throw new Error('PDF tidak tersedia. Periksa koneksi atau buka naskah dari browser asal.');
        return blob;
    }
    const result = await fetch('/api/documents/citation-source', {
        method: 'POST', signal, body: JSON.stringify({ url }),
        headers: { 'Content-Type': 'application/json', Accept: 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content }
    });
    if (!result.ok || !result.headers.get('content-type')?.match(/application\/(octet-stream|pdf)/)) {
        throw new Error('PDF tidak bisa dimuat. Gunakan Ctrl+klik untuk membuka tautan asli atau lampirkan berkas PDF.');
    }
    return result.blob();
}

export function bindPdfReader(clearClaim) {
    const el = key => document.getElementById('pdf-' + key);
    const panel = el('reader');
    if (!panel) return;
    const area = el('viewport');
    const status = el('status');
    const number = el('number');
    const evidence = el('evidence');
    let current;
    let resize;
    const controls = ['prev', 'next', 'zoom-in', 'zoom-out', 'number'].map(el);

    function close() {
        if (!current) return;
        clearTimeout(resize);
        current.controller.abort();
        current.render?.cancel();
        current.task?.destroy().catch(() => {});
        current = null;
        area.replaceChildren();
        panel.hidden = true;
        clearClaim();
    }

    function updateControls(state) {
        number.value = state.page;
        number.max = state.pdf.numPages;
        el('total').textContent = '/ ' + state.pdf.numPages;
        number.disabled = false;
        el('prev').disabled = state.page === 1;
        el('next').disabled = state.page === state.pdf.numPages;
        el('zoom-out').disabled = state.zoom <= 1;
        el('zoom-in').disabled = state.zoom >= 3;
    }

    async function show(page, zoom = current.zoom) {
        const state = current;
        if (!state?.pdf) return;
        state.render?.cancel();
        const draw = ++state.draw;
        const stale = () => current !== state || draw !== state.draw;
        state.page = Math.min(state.pdf.numPages, Math.max(1, Math.round(page) || 1));
        state.zoom = Math.max(1, Math.min(zoom, 3));
        updateControls(state);
        area.replaceChildren();
        status.textContent = 'Menyiapkan halaman…';
        try {
            const sheet = await state.pdf.getPage(state.page);
            const content = await sheet.getTextContent();
            if (stale()) return;
            const scale = (area.clientWidth - 20) * state.zoom / sheet.getViewport({ scale: 1 }).width;
            const viewport = sheet.getViewport({ scale });
            const surface = document.createElement('div');
            surface.className = 'pdf-sheet';
            surface.style.width = viewport.width + 'px';
            surface.style.height = viewport.height + 'px';
            surface.style.setProperty('--total-scale-factor', scale * sheet.userUnit);
            const canvas = document.createElement('canvas');
            const density = Math.min(2, devicePixelRatio || 1, Math.sqrt(12000000 / (viewport.width * viewport.height)));
            canvas.width = Math.floor(viewport.width * density);
            canvas.height = Math.floor(viewport.height * density);
            const layer = document.createElement('div');
            layer.className = 'pdf-text';
            surface.append(canvas, layer);
            area.append(surface);
            const text = new state.lib.TextLayer({ textContentSource: content, container: layer, viewport });
            state.render = sheet.render({ canvasContext: canvas.getContext('2d'), viewport,
                transform: [density, 0, 0, density, 0, 0] });
            await Promise.all([state.render.promise, text.render()]);
            if (stale()) return;
            const range = quoteRange(text.textDivs, state.quote);
            const bounds = surface.getBoundingClientRect();
            for (const rect of range?.getClientRects() || []) {
                if (!rect.width || !rect.height) continue;
                const marker = document.createElement('div');
                marker.className = 'pdf-hit';
                marker.setAttribute('aria-hidden', 'true');
                Object.assign(marker.style, {
                    left: rect.left - bounds.left + 'px', top: rect.top - bounds.top + 'px',
                    width: rect.width + 'px', height: rect.height + 'px'
                });
                surface.append(marker);
            }
            const hit = surface.querySelector('.pdf-hit');
            area.scrollTop = hit ? hit.offsetTop - area.clientHeight / 3 : 0;
            area.scrollLeft = hit ? hit.offsetLeft - 20 : 0;
            status.textContent = hit ? 'Kutipan ditemukan di halaman ' + state.page + '.'
                : !state.quote ? 'Belum ada kutipan tersimpan.'
                : 'Kutipan tidak ditemukan di halaman ini. Periksa teks dan nomor halaman.';
            if (state.invalidPage) status.textContent += ' Nomor halaman tersimpan di luar rentang PDF.';
            sheet.cleanup();
        } catch {
            if (!stale()) status.textContent = 'Halaman PDF tidak dapat ditampilkan.';
        }
    }

    async function open(data) {
        close();
        const state = current = { ...data, controller: new AbortController(), zoom: 1, draw: 0 };
        panel.hidden = false;
        el('title').textContent = data.title;
        el('total').textContent = '';
        number.value = data.page || 1;
        controls.forEach(control => control.disabled = true);
        evidence.hidden = !(data.quote || data.assessment);
        evidence.querySelector('blockquote').textContent = data.quote;
        evidence.querySelector('p').textContent = data.assessment;
        evidence.open = data.stale;
        status.textContent = 'Membuka PDF…';
        try {
            const [lib, file] = await Promise.all([import('./citation-pdf.js'), loadFile(data, state.controller.signal)]);
            const bytes = await file.arrayBuffer();
            if (current !== state) return;
            state.lib = lib;
            state.task = lib.getDocument({ data: bytes, isEvalSupported: false });
            const pdf = await state.task.promise;
            if (current !== state) return;
            let target = Number(data.page);
            state.invalidPage = target > pdf.numPages;
            if ((!target || state.invalidPage) && data.quote) {
                const needle = normalize(data.quote);
                for (let i = 1; i <= pdf.numPages; i++) {
                    const sheet = await pdf.getPage(i);
                    const text = await sheet.getTextContent();
                    if (current !== state) return;
                    sheet.cleanup();
                    if (normalize(text.items.map(item => item.str).join('')).includes(needle)) {
                        target = i;
                        break;
                    }
                }
            }
            state.pdf = pdf;
            await show(target || 1);
        } catch (error) {
            if (current === state) status.textContent = error.message.startsWith('PDF ')
                ? error.message : 'Gagal membuka PDF. Periksa apakah berkas rusak atau dikunci.';
        }
    }

    el('close').onclick = close;
    el('prev').onclick = () => show(current.page - 1);
    el('next').onclick = () => show(current.page + 1);
    el('zoom-in').onclick = () => show(current.page, current.zoom + .25);
    el('zoom-out').onclick = () => show(current.page, current.zoom - .25);
    number.onchange = () => show(number.valueAsNumber);
    number.onkeydown = event => { if (event.key === 'Enter') number.blur(); };
    document.addEventListener('keydown', event => { if (event.key === 'Escape') close(); });
    new ResizeObserver(() => {
        clearTimeout(resize);
        if (current?.pdf) resize = setTimeout(() => current?.pdf && show(current.page), 160);
    }).observe(area);
    return { open, close, panel };
}
