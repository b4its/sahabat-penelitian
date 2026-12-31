import { sourceUrl, validateClaim } from './citation-links.js';
import { bindPdfPicker } from './citation-picker.js';

const labels = {
    supported: 'Didukung sepenuhnya',
    partial: 'Didukung sebagian',
    contradicted: 'Bertentangan',
    not_found: 'Bukti belum ditemukan'
};

async function post(path, data, signal) {
    const response = await fetch('/api/documents/' + path, {
        method: 'POST',
        headers: {
            'Accept': 'application/json',
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
        },
        body: JSON.stringify(data),
        signal
    });
    if (!response.ok) {
        const error = await response.json().catch(() => ({}));
        throw new Error(response.status >= 500 && response.status !== 502
            ? 'Server gagal memeriksa sumber. Coba lagi.'
            : error.message || 'Pemeriksaan sumber gagal.');
    }
    return response;
}

export async function readSource(file, url, signal) {
    if (!file) {
        if (!url) throw new Error('Isi DOI, tautan teks lengkap, atau pilih PDF.');
        const response = await post('citation-source', { url }, signal);
        if (response.headers.get('Content-Type')?.includes('application/json')) return response.json();
        url = response.headers.get('X-Source-Url');
        file = await response.blob();
    }
    const { pdfPassages } = await import('./citation-pdf.js');
    const result = await pdfPassages(file, signal);
    return { ...result, url };
}

export function passageBatches(passages) {
    const batches = [];
    let batch = [];
    let size = 0;
    for (const passage of passages) {
        const clean = passage.text.replace(/\s+/g, ' ').trim();
        for (let start = 0; start < clean.length; start += 5000) {
            const text = clean.slice(start, start + 6000);
            if (batch.length >= 100 || size + text.length > 12000) {
                batches.push(batch);
                batch = [];
                size = 0;
            }
            batch.push({ ...passage, text });
            size += text.length;
            if (start + text.length >= clean.length) break;
        }
    }
    if (batch.length) batches.push(batch);
    return batches;
}

export async function findEvidence(claim, provider, passages, signal, progress) {
    const batches = passageBatches(passages);
    let partial;
    let support;
    for (const [index, batch] of batches.entries()) {
        progress('Memeriksa bagian ' + (index + 1) + ' dari ' + batches.length + '…');
        const response = await post('citation-evidence', {
            claim, provider_uuid: provider, passages: batch.map(item => item.text)
        }, signal);
        const answer = await response.json();
        if (answer.status === 'not_found') continue;
        const match = batch[answer.index];
        if (!match || !answer.quote || !match.text.includes(answer.quote)) {
            throw new Error('Kutipan tidak ditemukan di teks sumber.');
        }
        const location = [
            match.section, match.page && 'Halaman ' + match.page, 'Paragraf ' + match.paragraph
        ].filter(Boolean).join(' · ');
        const result = { ...answer, page: match.page || '', location };
        if (answer.status === 'contradicted') return result;
        if (answer.status === 'supported') support ??= result;
        else partial ??= result;
    }
    return support || partial || { status: 'not_found' };
}

export function bindEvidenceSearch(modal, engine, getRange, insertSource) {
    const picker = bindPdfPicker(modal);
    const details = modal.querySelector('#citation-evidence');
    const provider = modal.querySelector('#citation-provider');
    const file = modal.querySelector('#citation-pdf');
    const url = modal.querySelector('#citation-passage-url');
    const status = modal.querySelector('#citation-ai-status');
    const result = modal.querySelector('#citation-ai-result');
    const apply = modal.querySelector('#citation-ai-apply');
    const cancel = modal.querySelector('#citation-ai-cancel');
    let current;
    let pending;

    function reset() {
        current?.abort();
        current = null;
        pending = null;
        status.textContent = '';
        result.hidden = true;
        cancel.hidden = true;
        apply.disabled = false;
    }

    modal.addEventListener('input', event => {
        if (!event.target.closest('#pdf-picker') && event.target.closest('#citation-evidence, #citation-tab-add')) reset();
    });
    modal.addEventListener('citation-close', reset);
    cancel.addEventListener('click', reset);

    async function search(source) {
        reset();
        details.open = true;
        status.scrollIntoView({ block: 'nearest' });
        const range = getRange();
        const claim = range?.toString().trim();
        const problem = validateClaim(range, engine);
        if (!claim || problem) {
            status.textContent = problem || 'Blok kalimat klaim dalam naskah, lalu buka kembali dialog sitasi.';
            return;
        }
        if (!provider.value) {
            status.textContent = 'Pilih provider aktif di AI Studio.';
            return;
        }
        const pdf = file.files[0];
        const address = url.value.trim() ? sourceUrl(url.value) : sourceUrl(source.url) || sourceUrl(source.doi);
        current = new AbortController();
        const { signal } = current;
        cancel.hidden = false;
        status.textContent = 'Membaca sumber…';
        try {
            const article = await (pdf ? picker.read() : readSource(null, address, signal));
            signal.throwIfAborted();
            const answer = await findEvidence(claim, provider.value, article.passages, signal, text => {
                status.textContent = text;
            });
            signal.throwIfAborted();
            const skipped = article.skipped ? ' ' + article.skipped + ' halaman tanpa teks dilewati.' : '';
            status.textContent = labels[answer.status] + ' · ' + source.title + skipped;
            if (answer.status === 'not_found') {
                status.textContent += ' Periksa akses teks lengkap atau pilih PDF lain.';
                return;
            }
            result.querySelector('mark').textContent = answer.quote;
            result.querySelector('p').textContent = answer.reason;
            result.querySelector('small').textContent = [answer.location, answer.provider, answer.model].join(' · ');
            result.hidden = false;
            apply.hidden = answer.status === 'contradicted';
            pending = { source, claim, pdf, answer, url: article.url };
            result.scrollIntoView({ block: 'nearest' });
        } catch (error) {
            if (!signal.aborted) status.textContent = error.message + (pdf ? ' Pilih paragraf PDF secara manual di atas.' : '');
        } finally {
            if (!signal.aborted) cancel.hidden = true;
        }
    }

    apply.addEventListener('click', async () => {
        const match = pending;
        if (!match || apply.disabled || match.answer.status === 'contradicted') return;
        apply.disabled = true;
        try {
            const pdfId = match.pdf ? await picker.save() : '';
            if (pdfId === null || match !== pending) return;
            if (getRange()?.toString().trim() !== match.claim) {
                status.textContent = 'Teks klaim berubah. Jalankan pemeriksaan ulang.';
                return;
            }
            const { quote, page, status: verdict, location, model, provider } = match.answer;
            insertSource(match.source, {
                quote, page, pdfId, url: match.url, verdict, reason: match.answer.reason,
                assessment: [labels[verdict], location, provider, model].join(' · ')
            });
        } catch {
            status.textContent = 'Gagal menyimpan bukti. Periksa ruang penyimpanan browser.';
        } finally {
            apply.disabled = false;
        }
    });

    return {
        search,
        savePdf: picker.save,
        open() {
            reset();
            file.value = '';
            const selected = document.getElementById('wordcraft-provider-select')?.value;
            const options = [...provider.options].filter(option => !option.disabled);
            provider.value = options.find(option => option.value === selected)?.value || options[0]?.value || '';
        }
    };
}
