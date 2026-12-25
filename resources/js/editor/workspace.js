import { bindManuscriptAudit } from './manuscript-audit.js';

function rulerTicks(ticks, length, start, end, vertical) {
    const axis = vertical ? 'top' : 'left';
    const size = vertical ? 'height' : 'width';
    const cross = vertical ? 'width' : 'height';
    const fragment = document.createDocumentFragment();
    const track = document.createElement('div');
    Object.assign(track.style, {
        position: 'absolute', background: 'var(--panel)', [axis]: (start / length * 100) + '%',
        [size]: ((length - start - end) / length * 100) + '%', [cross]: '100%',
    });
    fragment.append(track);
    for (let i = -Math.floor(start / 2.5); i <= (length - start) / 2.5; i++) {
        const tick = document.createElement('span');
        tick.style[axis] = ((start + i * 2.5) / length * 100) + '%';
        if (i > 0 && i % 4 === 0 && start + i * 2.5 < length - end) {
            tick.textContent = i / 4;
        } else {
            Object.assign(tick.style, { [size]: '1px', [cross]: i % 2 ? '2px' : '4px',
                background: 'currentColor', [vertical ? 'left' : 'top']: '35%' });
        }
        fragment.append(tick);
    }
    ticks.replaceChildren(fragment);
}

export function drawRulers(engine) {
    const h = document.getElementById('ruler-ticks');
    const v = document.getElementById('vertical-ruler-ticks');
    const { top, bottom, left, right } = engine.currentMargins;
    if (h) rulerTicks(h, engine.getDocumentWidthMm(), left, right, false);
    if (v) rulerTicks(v, engine.getDocumentHeightMm(), top, bottom, true);
}

// The paper can move independently of the ribbon when a sidebar opens or the page is zoomed.
function alignRuler() {
    const ruler = document.getElementById('ruler-container');
    const sheet = document.getElementById('document-page-canvas');
    const canvas = document.getElementById('document-canvas-container');
    const update = () => {
        const paper = sheet.getBoundingClientRect();
        ruler.style.left = (paper.left - ruler.parentElement.getBoundingClientRect().left) + 'px';
        ruler.style.setProperty('--paper-width', paper.width + 'px');
    };
    const observer = new ResizeObserver(update);
    for (const el of [canvas, sheet, ruler.parentElement]) observer.observe(el);
    canvas.addEventListener('scroll', update, { passive: true });
    document.getElementById('document-pages-wrapper').addEventListener('zoomchange', update);
    update();
}

// Keep the menus outside the scrolling ribbon's clipping rectangle.
function bindRibbonMenus(ribbon) {
    const menus = ribbon.querySelectorAll('[id$="-dropdown-menu"]');
    function position(menu) {
        if (!menu.getClientRects().length) return;
        const anchor = menu.parentElement.querySelector('button').getBoundingClientRect();
        menu.style.left = Math.max(4, Math.min(anchor.left, window.innerWidth - menu.offsetWidth - 6)) + 'px';
        menu.style.top = anchor.bottom + 'px';
        menu.style.maxHeight = Math.max(80, window.innerHeight - anchor.bottom - 16) + 'px';
    }
    const observer = new MutationObserver(records => records.forEach(({ target }) => position(target)));
    menus.forEach(menu => observer.observe(menu, { attributes: true, attributeFilter: ['class'] }));
    const reposition = () => menus.forEach(position);
    window.addEventListener('resize', reposition);
    ribbon.addEventListener('scroll', reposition, true);
    document.addEventListener('keydown', event => {
        if (event.key !== 'Escape') return;
        menus.forEach(menu => menu.classList.add('hidden'));
        document.getElementById('office-extra').classList.add('hidden');
    });
}

export function bindWorkspace(engine, ui) {
    const byId = id => document.getElementById(id);
    const ribbon = byId('ribbon-bar');
    bindReadingOptions(ui);
    bindManuscriptAudit(engine);
    alignRuler();
    bindRibbonMenus(ribbon);
    const section = byId('ribbon-section');
    const panel = () => ribbon.querySelector('[data-ribbon-panel]:not(.hidden)');
    section.onchange = () => ribbon.querySelector('[data-ribbon-tab="' + section.value + '"]').click();
    const steps = ribbon.querySelectorAll('.ribbon-scroll');
    function updateScrollButtons() {
        const current = panel();
        if (!current) return;
        steps[0].disabled = current.scrollLeft <= 1;
        steps[1].disabled = current.scrollLeft + current.clientWidth >= current.scrollWidth - 1;
    }
    steps.forEach(step => {
        step.onclick = () => {
            const current = panel();
            current.scrollBy({ left: Number(step.dataset.step) * (current.clientWidth - 48) });
        };
    });
    ribbon.addEventListener('scroll', updateScrollButtons, true);
    const ribbonObserver = new ResizeObserver(updateScrollButtons);
    ribbon.querySelectorAll('[data-ribbon-panel]').forEach(el => ribbonObserver.observe(el));
    updateScrollButtons();
    const suite = ui.wordToolsSuite;
    const autosave = byId('office-autosave');
    autosave.onchange = () => {
        suite.autoSaveEnabled = autosave.checked;
        if (engine.dirty) engine.handleInput();
    };
    byId('office-save').onclick = () => suite.saveDocument();
    byId('office-menu').onclick = () => byId('btn-top-hamburger').click();
    byId('office-language').onclick = () => byId('btn-puebi-check').click();
    byId('office-addins').onclick = () => ui.toggleWordcraftSidebar();
    byId('office-fullscreen').onclick = () => document.fullscreenElement
        ? document.exitFullscreen() : document.documentElement.requestFullscreen();
    document.querySelectorAll('.office-collapse').forEach(button => {
        button.onclick = () => ribbon.classList.toggle('collapsed');
    });
    byId('office-share').onclick = async () => {
        if ((!suite.serverDocUuid || engine.dirty) && !await suite.saveDocument()) return;
        try {
            await navigator.clipboard.writeText(location.href);
            ui.showToast('Tautan disalin. Penerima perlu akses ke server ini.');
        } catch { window.prompt('Salin tautan naskah', location.href); }
    };
    byId('office-paste').onclick = async () => {
        try {
            const text = await navigator.clipboard.readText();
            if (text) engine.insertAtCursor(document.createTextNode(text), true);
            else ui.showToast('Clipboard tidak berisi teks.', 'warning');
        } catch {
            engine.restoreRange();
            ui.showToast('Tekan Ctrl+V untuk menempelkan teks.', 'info');
        }
    };
    byId('office-select').onclick = () => {
        const range = document.createRange();
        range.selectNodeContents(engine.getActiveEditor());
        engine.restoreRange(range);
    };
    byId('office-case').onclick = () => {
        const selection = engine.rememberRange();
        if (!selection?.toString()) return ui.showToast('Pilih teks terlebih dahulu.', 'warning');
        const text = selection.toString();
        const result = text === text.toUpperCase() ? text.toLowerCase() : text.toUpperCase();
        engine.insertAtCursor(document.createTextNode(result), true);
    };
    byId('office-effects').onclick = () => {
        if (!engine.rememberRange()?.toString()) return ui.showToast('Pilih teks terlebih dahulu.', 'warning');
        engine.applyFontStyle('textShadow', '1px 1px 2px #888', true);
        engine.handleInput();
    };
    byId('office-more').onclick = () => byId('office-extra').classList.toggle('hidden');
    document.addEventListener('pointerdown', event => {
        if (!event.target.closest('#office-extra,#office-more')) byId('office-extra').classList.add('hidden');
    });
    document.querySelectorAll('[data-quick-style]').forEach(button => button.addEventListener('click', () => {
        document.querySelectorAll('[data-quick-style]').forEach(other => other.setAttribute('aria-pressed', String(other === button)));
        byId('office-extra').classList.add('hidden');
    }));
    document.addEventListener('selectionchange', () => {
        const range = engine.rememberRange();
        if (range) {
            const node = range.startContainer;
            const element = node.nodeType === 1 ? node : node.parentElement;
            const align = getComputedStyle(element).textAlign;
            const block = element.closest('p,h1,h2,h3,h4,h5,h6,blockquote,figcaption,li');
            const style = block?.localName || 'p';
            document.querySelectorAll('[data-quick-style]').forEach(button => {
                button.setAttribute('aria-pressed', String(button.dataset.quickStyle === style));
            });
            const active = align === 'start' ? 'left' : align;
            document.querySelectorAll('[data-align]').forEach(b => b.setAttribute('aria-pressed', String(b.dataset.align === active)));
        }
        document.querySelectorAll('.clipboard-tools [data-cmd]').forEach(b => b.disabled = !range || range.collapsed);
    });

    if (!window.currentDocUuid && !engine.dirty && !engine.manuscriptText()) {
        engine.setMarginPreset('skripsi', false);
        engine.getActiveEditor().focus({ preventScroll: true });
    }
    engine.updateRulerForPageSetup();
    if (new URLSearchParams(location.search).has('resume') && !window.hasProtection) {
        engine.restoreResumePoint(window.editorSettings?.resume);
    }
}

function bindReadingOptions(ui) {
    const paper = document.getElementById('dim-paper');
    const review = document.getElementById('review-mode');
    function preference(key, button, enabled) {
        document.body.classList.toggle(key, enabled);
        button.setAttribute('aria-pressed', String(enabled));
        try { localStorage.setItem(key, String(enabled)); } catch {}
    }
    try {
        if (localStorage.getItem('dim-paper') === 'true') preference('dim-paper', paper, true);
        if (localStorage.getItem('review-mode') === 'true') preference('review-mode', review, true);
    } catch {}
    paper.onclick = () => {
        const dim = !document.body.classList.contains('dim-paper');
        if (dim && document.getElementById('btn-toggle-dark-sheet').classList.contains('active-dark')) {
            ui.setDarkSheetMode(false);
        }
        preference('dim-paper', paper, dim);
    };
    const updateReviewLabel = () => {
        review.textContent = document.body.classList.contains('review-mode') ? 'Lainnya' : 'Tinjau & Catat';
    };
    review.onclick = () => {
        preference('review-mode', review, !document.body.classList.contains('review-mode'));
        updateReviewLabel();
    };
    updateReviewLabel();
    document.getElementById('review-note').onclick = () => document.getElementById('btn-review-new-comment').click();
    document.getElementById('review-ai').onclick = () => ui.toggleWordcraftSidebar();
    document.getElementById('review-save').onclick = () => ui.wordToolsSuite.saveDocument();
}
