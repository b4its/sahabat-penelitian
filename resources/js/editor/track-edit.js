export function trackEdit(event, engine) {
    if (!event.cancelable || event.isComposing) return;
    const inserting = ['insertText', 'insertReplacementText', 'insertFromPaste'].includes(event.inputType);
    if (!inserting && !event.inputType.startsWith('delete')) return;
    const text = event.data ?? event.dataTransfer?.getData('text/plain');
    if (inserting && !text) return;

    const target = event.getTargetRanges?.()[0];
    const range = document.createRange();
    if (target) {
        range.setStart(target.startContainer, target.startOffset);
        range.setEnd(target.endContainer, target.endOffset);
    } else {
        const selection = window.getSelection();
        if (!selection.rangeCount) return;
        const current = selection.getRangeAt(0);
        range.setStart(current.startContainer, current.startOffset);
        range.setEnd(current.endContainer, current.endOffset);
    }
    if (!engine.rangeBody(range) || (!inserting && range.collapsed)) return;
    const start = range.startContainer;
    const parent = start.nodeType === 1 ? start : start.parentElement;
    if (parent.closest('[data-revision-type="insert"]')?.contains(range.endContainer)) return;
    if (parent.closest('[data-revision-type="delete"]')) {
        event.preventDefault();
        return;
    }
    event.preventDefault();
    const fragment = document.createDocumentFragment();
    const revision = type => {
        const span = document.createElement('span');
        span.dataset.revisionId = crypto.randomUUID();
        span.dataset.revisionType = type;
        span.className = 'docx-revision ' + type;
        fragment.append(span);
        return span;
    };
    if (!range.collapsed) {
        const deleted = revision('delete');
        const strike = document.createElement('del');
        strike.append(range.extractContents());
        deleted.append(strike);
        deleted.contentEditable = 'false';
    }
    if (inserting) revision('insert').textContent = text;
    const last = fragment.lastChild;
    range.insertNode(fragment);
    engine.finishInsertion(last);
}
