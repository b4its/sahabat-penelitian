// Only rewrite existing text runs. Citation fields, comment anchors and markup stay in the DOM.
const immutable = '.citation-mark,.document-comment,.bibliography-container,.table-of-contents,del,ins,q,blockquote,code,pre,a,.latex-equation,[contenteditable="false"]';
const literal = /“[^”]*”|"[^"]*"|\\cite\w*\{[^}]+\}|\[@[^\]]+\]|\([\p{Lu}][\p{L} .&’'-]{1,65},? (?:19|20)\d{2}[a-z]?\)|\[\d{1,3}\]|\b(?:DOI:\s*)?10\.\d{4,9}\/\S+|[-+−]?\d+(?:[.,]\d+)*(?:\s?(?:%|mg|kg|km|cm|mm|mL|ml|Hz|°C|ms|detik|persen))?/gu;
const marker = /\[\[SP\d+\]\]/g;

export function protectRevision(range, engine) {
    const body = engine.rangeBody(range);
    if (!body || range.collapsed) return null;
    const walker = document.createTreeWalker(body, NodeFilter.SHOW_TEXT);
    const slots = [];
    const locks = [];
    let selection = '';
    function lock(value) {
        locks.push(value);
        selection += '[[SP' + locks.length + ']]';
        slots.push(null);
    }
    slots.push(null);
    while (walker.nextNode()) {
        const node = walker.currentNode;
        if (!range.intersectsNode(node)) continue;
        const from = node === range.startContainer ? range.startOffset : 0;
        const to = node === range.endContainer ? range.endOffset : node.length;
        const value = node.data.slice(from, to);
        if (!value) continue;
        if (node.parentElement.closest(immutable)) {
            lock(value);
            continue;
        }
        let start = 0;
        function editable(end) {
            const text = value.slice(start, end);
            if (!text) return;
            if (!text.trim()) { lock(text); return; }
            if (slots.at(-1)) lock('');
            slots[slots.length - 1] = { node, from: from + start, text, parent: node.parentElement };
            selection += text;
        }
        for (const match of value.matchAll(literal)) {
            editable(match.index);
            lock(match[0]);
            start = match.index + match[0].length;
        }
        editable(value.length);
    }

    return {
        selection,
        hasText: slots.some(Boolean),
        prepare(raw) {
            const parts = raw.split(marker);
            const tags = raw.match(marker) || [];
            const intact = tags.length === locks.length && tags.every((tag, i) => tag === '[[SP' + (i + 1) + ']]');
            const valid = intact && parts.every((part, index) => slots[index] ? part.trim() !== '' : !part.trim());
            const changes = [];
            const display = valid ? parts.map((part, index) => {
                const slot = slots[index];
                let value = '';
                if (slot) {
                    value = slot.text.match(/^\s*/)[0] + part.trim() + slot.text.match(/\s*$/)[0];
                    if (value !== slot.text) changes.push({ ...slot, value });
                }
                return value + (locks[index] || '');
            }).join('') : raw;
            return {
                display, valid, changed: changes.length > 0,
                apply(tracked = false) {
                    if (!valid || changes.some(({ node, parent, from, text }) => !body.contains(node)
                        || node.parentElement !== parent || parent.closest(immutable)
                        || node.data.slice(from, from + text.length) !== text)) return false;
                    engine.recordHistory();
                    for (const { node, from, text, value } of changes.reverse()) {
                        if (!tracked) {
                            node.replaceData(from, text.length, value);
                            continue;
                        }
                        const selected = node.splitText(from);
                        selected.splitText(text.length);
                        const revision = type => {
                            const el = document.createElement('span');
                            el.dataset.revisionId = crypto.randomUUID();
                            el.dataset.revisionType = type;
                            el.className = 'docx-revision ' + type;
                            return el;
                        };
                        const deleted = revision('delete');
                        deleted.contentEditable = 'false';
                        deleted.append(document.createElement('del'));
                        deleted.firstChild.textContent = text;
                        const added = revision('insert');
                        added.textContent = value;
                        selected.replaceWith(deleted, added);
                    }
                    engine.recordHistory();
                    engine.handleInput();
                    engine.updateStats();
                    return true;
                }
            };
        }
    };
}

export function reviewWarnings(before, after) {
    const warnings = [];
    const same = pattern => JSON.stringify(before.match(pattern)) === JSON.stringify(after.match(pattern));
    if (!same(literal)) warnings.push('Angka, satuan, kutipan, atau penanda rujukan berbeda.');
    if (!same(/\b(?:tidak|belum|tanpa|dapat|mungkin|pasti|selalu|menyebabkan|meningkat|menurun|signifikan|berkorelasi|cenderung|terbukti)\b/gi)) {
        warnings.push('Periksa negasi, arah temuan, dan tingkat kepastian.');
    }
    if (!same(/\b[A-Z]{2,}[A-Z0-9_-]*\b/g)) warnings.push('Singkatan atau nama variabel berubah.');
    return warnings.join(' ');
}
