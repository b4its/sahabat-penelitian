export const verdicts = {
    supported: 'Didukung', partial: 'Didukung sebagian', contradicted: 'Bertentangan',
    not_found: 'Bukti belum ditemukan', stale: 'Perlu verifikasi ulang', pending: 'Belum diperiksa'
};

export function claimText(passage) {
    const claim = passage.querySelector('.citation-claim')?.cloneNode(true);
    claim?.querySelectorAll('del').forEach(el => el.remove());
    return claim?.textContent.trim() || '';
}

export function identity(passage, engine) {
    const mark = passage.querySelector('.citation-mark');
    const data = mark?.dataset || {};
    const source = engine.getSource(data.sourceId) || {};
    const { passageUrl, pdfId, quote, page } = passage.dataset;
    return JSON.stringify([claimText(passage), data.sourceId, data.sourceUrl, data.sourceTitle,
        source.doi, source.url, source.title, source.year, source.author, passageUrl, pdfId, quote, page]);
}

export function evidenceState(passage, engine) {
    const { checkedIdentity, verdict, assessment } = passage.dataset;
    if (!checkedIdentity) return assessment ? 'stale' : 'pending';
    if (checkedIdentity !== identity(passage, engine)) return 'stale';
    return Object.hasOwn(verdicts, verdict) ? verdict : 'pending';
}

export function saveAssessment(passage, evidence, engine) {
    const data = passage.dataset;
    data.verdict = evidence.verdict;
    data.reason = evidence.reason || '';
    data.assessment = evidence.assessment;
    data.checkedIdentity = identity(passage, engine);
}
