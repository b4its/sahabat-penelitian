function localPdf(id, file) {
    return new Promise((resolve, reject) => {
        const request = indexedDB.open('citation-files', 1);
        request.onupgradeneeded = () => request.result.createObjectStore('pdfs');
        request.onerror = () => reject(request.error);
        request.onsuccess = () => {
            const db = request.result;
            const transaction = db.transaction('pdfs', file ? 'readwrite' : 'readonly');
            const store = transaction.objectStore('pdfs');
            const operation = file ? store.put(file, id) : store.get(id);
            transaction.oncomplete = () => resolve(operation.result);
            transaction.onabort = () => reject(transaction.error);
            db.close();
        };
    });
}

const endpoint = '/api/documents/citation-pdfs';

export async function accessPdf(id) {
    const cached = await localPdf(id).catch(() => null);
    if (cached || !id.startsWith('server-')) return cached;
    const doc = new URL(location.href).searchParams.get('doc') || '';
    const response = await fetch(endpoint + '/' + encodeURIComponent(id.slice(7)) + '?doc=' + encodeURIComponent(doc), {
        headers: { Accept: 'application/pdf, application/json' }
    });
    if (!response.ok || !response.headers.get('content-type')?.startsWith('application/pdf')) return null;
    const blob = await response.blob();
    await localPdf(id, blob).catch(() => {});
    return blob;
}

export async function saveCitationPdf(file, sync) {
    if (file.size > 20 * 1024 * 1024) throw new Error('Ukuran PDF maksimal 20 MB.');
    const blob = file.slice(0, file.size, 'application/pdf');
    if (await blob.slice(0, 5).text() !== '%PDF-') throw new Error('Pilih berkas PDF yang valid.');
    if (!sync) {
        const id = crypto.randomUUID();
        await localPdf(id, blob);
        return id;
    }
    const response = await fetch(endpoint, {
        method: 'PUT', body: blob,
        headers: { Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content }
    }).catch(() => null);
    if (!response?.ok) throw new Error('PDF gagal diunggah. Coba lagi atau pilih penyimpanan di browser saja.');
    const { id } = await response.json();
    await localPdf(id, blob).catch(() => {});
    return id;
}

export async function openCitationPdf(id, fragment, notify) {
    const tab = window.open('about:blank', '_blank');
    if (!tab) return notify('Izinkan tab baru untuk membuka PDF.', 'warning');
    tab.opener = null;
    try {
        const pdf = await accessPdf(id);
        if (!pdf) throw new Error();
        const url = URL.createObjectURL(pdf);
        tab.location.replace(url + fragment);
        setTimeout(() => URL.revokeObjectURL(url), 60000);
    } catch {
        tab.close();
        notify('PDF tidak tersedia. Periksa koneksi atau buka dari browser asal.', 'warning');
    }
}
