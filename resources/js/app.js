import '../css/manuscript.css';
import './panel-commands.js';
import { bindWorkspace } from './editor/workspace.js';
import mammoth from 'mammoth';
import { marked } from 'marked';
import katex from 'katex';
import 'katex/dist/katex.min.css';
import { DocumentEngine } from './editor/document-engine.js';
import { WordcraftAi } from './editor/wordcraft-ai.js';
import { UiController } from './editor/ui-controller.js';

window.mammoth = mammoth;
window.marked = marked;
window.katex = katex;

function escapeHtml(str) {
    if (!str) return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

document.addEventListener('DOMContentLoaded', () => {
    const editorEl = document.getElementById('document-editor');
    if (!editorEl) return;

    const titleInput = document.getElementById('document-title-input');
    const formatBadge = document.getElementById('document-format-badge');
    const saveStatusEl = document.getElementById('document-save-status');

    // Bottom status bar elements
    const statWords = document.getElementById('stat-words');
    const statChars = document.getElementById('stat-chars');
    const statReadingTime = document.getElementById('stat-reading-time');
    const statPages = document.getElementById('stat-pages');

    // Outline container
    const outlineList = document.getElementById('outline-headings-list');

    // Initialize Document Engine
    const engine = new DocumentEngine({
        pagesWrapper: document.getElementById('document-pages-wrapper'),
        editorEl,
        canvasEl: document.getElementById('document-page-canvas'),
        titleInput,
        formatBadge,
        onStatsChange: (stats) => {
            if (statWords) statWords.textContent = `${stats.wordCount} kata`;
            if (statChars) statChars.textContent = `${stats.charCount} karakter`;
            if (statReadingTime) statReadingTime.textContent = stats.readingTime;
            if (statPages) statPages.textContent = `Halaman ${stats.activePage || 1} dari ${stats.pageCount}`;
        },
        onOutlineChange: (headings) => {
            if (!outlineList) return;
            outlineList.innerHTML = '';

            if (headings.length === 0) {
                outlineList.innerHTML = '<li class="text-xs text-gray-400 italic py-2">Gunakan Heading 1, 2, atau 3 agar judul muncul di sini.</li>';
                return;
            }

            headings.forEach(h => {
                const li = document.createElement('li');
                li.dataset.level = Math.min(3, h.level);
                li.className = 'justify-between cursor-pointer';
                li.setAttribute('role', 'button');
                li.setAttribute('tabindex', '0');
                li.innerHTML = `
                    <span class="min-w-0 break-words" title="${escapeHtml(h.text || 'Judul Kosong')}">${escapeHtml(h.text || 'Judul Kosong')}</span>
                    <span class="pane-meta shrink-0 tabular-nums">Hal ${h.pageNumber || 1}</span>
                `;
                const query = document.getElementById('outline-search-input')?.value.toLowerCase().trim();
                li.classList.toggle('hidden', Boolean(query && !h.text.toLowerCase().includes(query)));

                const navigate = () => {
                    let targetEl = document.getElementById(h.id);
                    if (!targetEl && window.documentEngine && window.documentEngine.isChunkLoading) {
                        window.documentEngine.flushChunkQueue();
                        targetEl = document.getElementById(h.id);
                    }
                    const canvas = document.getElementById('document-canvas-container');
                    if (targetEl && canvas && engine.pagesWrapper.contains(targetEl)) {
                        const sheet = targetEl.closest('.document-page-sheet');
                        const page = Number(sheet?.dataset.pageIndex) || 1;
                        const top = canvas.scrollTop + targetEl.getBoundingClientRect().top - canvas.getBoundingClientRect().top - 24;
                        canvas.scrollTo({ top: Math.max(0, top), behavior: 'smooth' });
                        engine.activePageIndex = page;
                        engine.updateStats();
                        targetEl.classList.add('bg-indigo-100', 'dark:bg-indigo-950/60');
                        setTimeout(() => targetEl.classList.remove('bg-indigo-100', 'dark:bg-indigo-950/60'), 1800);
                    }
                };
                li.addEventListener('click', navigate);
                li.addEventListener('keydown', e => {
                    if (e.key === 'Enter' || e.key === ' ') {
                        e.preventDefault();
                        navigate();
                    }
                });

                outlineList.appendChild(li);
            });
            if (!outlineList.querySelector('li:not(.hidden)')) {
                const empty = document.createElement('li');
                empty.textContent = 'Judul tidak ditemukan.';
                outlineList.append(empty);
            }
        },
        onSaveStateChange: (msg) => {
            if (saveStatusEl) {
                saveStatusEl.textContent = msg;
                const menuStatus = document.getElementById('dropdown-doc-status');
                if (menuStatus) menuStatus.textContent = msg;
            }
        },
        onAdaptationNotice: (notice) => {
            if (window.uiController) {
                window.uiController.showToast(notice.message, notice.type === 'academic' ? 'success' : 'info');
                window.uiController.updateAdaptationBanner(notice);
            }
        },
    });

    // Initialize Wordcraft AI Studio
    let wordcraftAi;
    try {
        wordcraftAi = new WordcraftAi(engine, {
            containerEl: document.getElementById('wordcraft-sidebar'),
            resultsEl: document.getElementById('wordcraft-results-container'),
            promptInput: document.getElementById('wordcraft-custom-prompt'),
            styleSelect: document.getElementById('wordcraft-style-select'),
            statusEl: document.getElementById('wordcraft-loading-spinner'),
            providerSelect: document.getElementById('wordcraft-provider-select'),
            providerDropdown: document.getElementById('wordcraft-provider-dropdown'),
            providerTrigger: document.getElementById('wordcraft-provider-search-trigger'),
            providerSearchInput: document.getElementById('wordcraft-provider-search-input'),
            providerOptionsList: document.getElementById('wordcraft-provider-options-list'),
            providerSelectedText: document.getElementById('wordcraft-provider-selected-text'),
            providerEmptyResult: document.getElementById('wordcraft-provider-empty-result'),
            providerChevron: document.getElementById('wordcraft-provider-chevron'),
            onNotify: (msg) => {
                if (window.uiController) {
                    window.uiController.showToast(msg, 'success');
                }
            },
        });
        window.wordcraftAi = wordcraftAi;
    } catch (aiErr) {
        console.error('WordcraftAi init error:', aiErr);
    }

    // Initialize UI Controller
    let uiController;
    try {
        uiController = new UiController(engine, wordcraftAi);
        window.uiController = uiController;
    } catch (uiErr) {
        console.error('UiController init error:', uiErr);
    }

    window.documentEngine = engine;

    if (window.editorSettings && Object.keys(window.editorSettings).length) {
        engine.restoreSettings(window.editorSettings);
    }
    if (!window.hasProtection) engine.offerDraft(window.serverUpdatedAt);
    bindWorkspace(engine, uiController);
});
