function accessPdf(id, file) {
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

export async function saveCitationPdf(file) {
    const id = crypto.randomUUID();
    await accessPdf(id, file.slice(0, file.size, 'application/pdf'));
    return id;
}

export async function openCitationPdf(id, fragment, notify) {
    try {
        const pdf = await accessPdf(id);
        if (!pdf) throw new Error();
        const url = URL.createObjectURL(pdf);
        window.open(url + fragment, '_blank', 'noopener,noreferrer');
        setTimeout(() => URL.revokeObjectURL(url), 60000);
    } catch {
        notify('PDF ini tidak tersedia di penyimpanan browser ini.', 'warning');
    }
}
