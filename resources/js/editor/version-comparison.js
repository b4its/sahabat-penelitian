function paragraphs(version) {
    const template = document.createElement('template');
    template.innerHTML = version.content_html || '';
    const content = template.content;
    content.querySelectorAll('style,script,del').forEach(el => el.remove());
    content.querySelectorAll('p,div,li,br,h1,h2,h3,h4,h5,h6,tr,td').forEach(el => el.after('\n'));
    return [version.title, ...content.textContent.split('\n')].map(t => t?.trim()).filter(Boolean);
}

// Align unchanged paragraphs without a document-sized word-by-word matrix.
export function compareVersions(before, after) {
    const old = paragraphs(before);
    const next = paragraphs(after);
    const positions = new Map();
    next.forEach((line, index) => {
        if (!positions.has(line)) positions.set(line, []);
        positions.get(line).push(index);
    });
    const fragment = document.createDocumentFragment();
    let i = 0;
    let j = 0;
    function change(until, end) {
        if (i === until && j === end) return;
        const block = document.createElement('div');
        for (const [tag, lines] of [['del', old.slice(i, until)], ['ins', next.slice(j, end)]]) {
            if (!lines.length) continue;
            const el = document.createElement(tag);
            el.textContent = lines.join('\n');
            block.append(el);
        }
        fragment.append(block);
    }
    for (let cursor = 0; cursor < old.length; cursor++) {
        const matches = positions.get(old[cursor]);
        if (!matches) continue;
        let lo = 0, hi = matches.length;
        while (lo < hi) {
            const mid = Math.floor((lo + hi) / 2);
            if (matches[mid] < j) lo = mid + 1;
            else hi = mid;
        }
        if (lo === matches.length) continue;
        change(cursor, matches[lo]);
        i = cursor + 1;
        j = matches[lo] + 1;
    }
    change(old.length, next.length);
    if (!fragment.childElementCount) fragment.append('Teks kedua versi sama. Perbandingan tidak mencakup format.');
    return fragment;
}

export function bindVersionComparison(versions) {
    const section = document.getElementById('version-compare');
    if (!section) return;
    section.hidden = versions.length < 2;
    if (section.hidden) return;
    const before = document.getElementById('version-before');
    const after = document.getElementById('version-after');
    const output = document.getElementById('version-output');
    const compare = document.getElementById('version-diff');
    function reset() {
        output.replaceChildren();
        compare.disabled = before.value === after.value;
    }
    for (const select of [before, after]) {
        select.replaceChildren(...versions.map((v, i) =>
            new Option('v' + v.version_number + ' · ' + (v.change_summary || 'Tanpa nama'), i)));
        select.onchange = reset;
    }
    before.selectedIndex = 1;
    reset();
    compare.onclick = () => {
        output.replaceChildren(compareVersions(versions[before.value], versions[after.value]));
    };
}
