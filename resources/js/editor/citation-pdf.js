import { getDocument, GlobalWorkerOptions, TextLayer } from 'pdfjs-dist';
import workerUrl from 'pdfjs-dist/build/pdf.worker.min.mjs?url';

GlobalWorkerOptions.workerSrc = workerUrl;

export { getDocument, TextLayer };

export async function pdfPassages(file, signal) {
    if (file.size > 20 * 1024 * 1024) throw new Error('Ukuran PDF maksimal 20 MB.');
    const task = getDocument({ data: await file.arrayBuffer(), isEvalSupported: false });
    try {
        const pdf = await task.promise;
        const passages = [];
        let skipped = 0;
        for (let page = 1; page <= pdf.numPages; page++) {
            signal.throwIfAborted();
            const sheet = await pdf.getPage(page);
            const { items } = await sheet.getTextContent();
            let text = '';
            let lastLine;
            let paragraph = 0;
            const flush = () => {
                const clean = text.replace(/\s+/g, ' ').trim();
                if (clean) passages.push({ page, paragraph: ++paragraph, text: clean });
                text = '';
            };
            for (const item of items) {
                if (!item.str) continue;
                const y = item.transform[5];
                if (lastLine !== undefined && Math.abs(y - lastLine) > item.height * 1.7 && item.height > 0) flush();
                text += item.str + (item.hasEOL ? ' ' : '');
                lastLine = y;
            }
            flush();
            if (!paragraph) skipped++;
            sheet.cleanup();
        }
        if (!passages.length) throw new Error('PDF tidak memiliki teks yang dapat dibaca. Gunakan PDF dengan lapisan teks atau hasil OCR.');
        return { passages, skipped, pages: pdf.numPages };
    } finally {
        await task.destroy();
    }
}
