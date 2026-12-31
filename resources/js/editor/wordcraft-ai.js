import { protectRevision, reviewWarnings } from './protected-revision.js';

/**
 * Sahabat Penelitian Xishie Studio AI
 * Implements creative writing operations (Continue, Elaborate, Rewrite, Grammar, Summarize, Ideate, Chat).
 */

export class WordcraftAi {
    constructor(engine, options = {}) {
        this.engine = engine;
        this.containerEl = options.containerEl;
        this.resultsEl = options.resultsEl;
        this.promptInput = options.promptInput;
        this.styleSelect = options.styleSelect;
        this.statusEl = options.statusEl;
        this.providerSelect = options.providerSelect || (this.containerEl ? this.containerEl.querySelector('#wordcraft-provider-select') : null) || document.getElementById('wordcraft-provider-select');
        this.providerDropdown = options.providerDropdown || (this.containerEl ? this.containerEl.querySelector('#wordcraft-provider-dropdown') : null) || document.getElementById('wordcraft-provider-dropdown');
        this.providerTrigger = options.providerTrigger || (this.containerEl ? this.containerEl.querySelector('#wordcraft-provider-search-trigger') : null) || document.getElementById('wordcraft-provider-search-trigger');
        this.providerSearchInput = options.providerSearchInput || (this.containerEl ? this.containerEl.querySelector('#wordcraft-provider-search-input') : null) || document.getElementById('wordcraft-provider-search-input');
        this.providerOptionsList = options.providerOptionsList || (this.containerEl ? this.containerEl.querySelector('#wordcraft-provider-options-list') : null) || document.getElementById('wordcraft-provider-options-list');
        this.providerSelectedText = options.providerSelectedText || (this.containerEl ? this.containerEl.querySelector('#wordcraft-provider-selected-text') : null) || document.getElementById('wordcraft-provider-selected-text');
        this.providerEmptyResult = options.providerEmptyResult || (this.containerEl ? this.containerEl.querySelector('#wordcraft-provider-empty-result') : null) || document.getElementById('wordcraft-provider-empty-result');
        this.providerChevron = options.providerChevron || (this.containerEl ? this.containerEl.querySelector('#wordcraft-provider-chevron') : null) || document.getElementById('wordcraft-provider-chevron');
        this.onNotify = options.onNotify || (() => {});

        this.currentAction = 'continue';
        this.activeSelection = '';
        this.isLoading = false;

        window.wordcraftAi = this;
        this.init();
    }

    init() {
        if (!this.containerEl) return;

        // Action chips event delegation
        this.containerEl.querySelectorAll('[data-wordcraft-action]').forEach(btn => {
            btn.addEventListener('click', (e) => {
                const action = btn.getAttribute('data-wordcraft-action');
                this.executeAction(action);
            });
        });

        // Submit custom prompt
        const submitBtn = this.containerEl.querySelector('#wordcraft-submit-prompt');
        if (submitBtn) {
            submitBtn.addEventListener('click', () => {
                const query = this.promptInput ? this.promptInput.value.trim() : '';
                this.executeAction('chat', query);
            });
        }

        // Enter key in prompt input
        if (this.promptInput) {
            this.promptInput.addEventListener('keydown', (e) => {
                if (e.key === 'Enter' && !e.shiftKey) {
                    e.preventDefault();
                    const query = this.promptInput.value.trim();
                    this.executeAction('chat', query);
                }
            });
        }

        // Initialize Searchable AI Provider Dropdown
        this.initProviderSelector();
    }

    initProviderSelector() {
        if (!this.providerTrigger || !this.providerDropdown) return;

        // Toggle dropdown on trigger click
        this.providerTrigger.addEventListener('click', (e) => {
            e.stopPropagation();
            this.toggleProviderDropdown();
        });

        // Filter on search input
        if (this.providerSearchInput) {
            this.providerSearchInput.addEventListener('input', () => {
                this.filterProviderOptions();
            });
            this.providerSearchInput.addEventListener('click', (e) => {
                e.stopPropagation();
            });
            this.providerSearchInput.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') {
                    this.toggleProviderDropdown(false);
                }
            });
        }

        // Option item click
        if (this.providerOptionsList) {
            this.providerOptionsList.querySelectorAll('.wordcraft-provider-option-item').forEach(item => {
                item.addEventListener('click', (e) => {
                    e.stopPropagation();
                    const uuid = item.getAttribute('data-uuid');
                    if (uuid) {
                        this.selectProvider(uuid);
                    }
                });
            });
        }

        // Click outside closes dropdown
        document.addEventListener('click', (e) => {
            const wrapper = document.getElementById('wordcraft-provider-searchable-wrapper');
            if (wrapper && !wrapper.contains(e.target)) {
                this.toggleProviderDropdown(false);
            }
        });

        // Close dropdown on Escape key
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && this.providerDropdown && !this.providerDropdown.classList.contains('hidden')) {
                this.toggleProviderDropdown(false);
            }
        });
    }

    toggleProviderDropdown(force) {
        if (!this.providerDropdown) return;
        const isCurrentlyHidden = this.providerDropdown.classList.contains('hidden');
        const show = typeof force === 'boolean' ? force : isCurrentlyHidden;

        if (show) {
            this.providerDropdown.classList.remove('hidden');
            if (this.providerChevron) {
                this.providerChevron.classList.add('rotate-180');
            }
            if (this.providerTrigger) {
                this.providerTrigger.setAttribute('aria-expanded', 'true');
            }
            if (this.providerSearchInput) {
                this.providerSearchInput.value = '';
                this.filterProviderOptions();
                setTimeout(() => this.providerSearchInput.focus(), 50);
            }
        } else {
            this.providerDropdown.classList.add('hidden');
            if (this.providerChevron) {
                this.providerChevron.classList.remove('rotate-180');
            }
            if (this.providerTrigger) {
                this.providerTrigger.setAttribute('aria-expanded', 'false');
            }
        }
    }

    filterProviderOptions() {
        if (!this.providerOptionsList) return;
        const query = (this.providerSearchInput ? this.providerSearchInput.value : '').toLowerCase().trim();
        const items = this.providerOptionsList.querySelectorAll('.wordcraft-provider-option-item');
        let visibleCount = 0;

        items.forEach(item => {
            const name = (item.getAttribute('data-name') || '').toLowerCase();
            const label = (item.getAttribute('data-label') || '').toLowerCase();
            if (!query || name.includes(query) || label.includes(query)) {
                item.classList.remove('hidden');
                visibleCount++;
            } else {
                item.classList.add('hidden');
            }
        });

        if (this.providerEmptyResult) {
            if (visibleCount === 0) {
                this.providerEmptyResult.classList.remove('hidden');
            } else {
                this.providerEmptyResult.classList.add('hidden');
            }
        }
    }

    selectProvider(uuid) {
        if (this.providerSelect) {
            this.providerSelect.value = uuid;
            this.providerSelect.dispatchEvent(new Event('change', { bubbles: true }));
        }

        // Highlight selected option
        if (this.providerOptionsList) {
            this.providerOptionsList.querySelectorAll('.wordcraft-provider-option-item').forEach(item => {
                item.setAttribute('aria-selected', String(item.getAttribute('data-uuid') === uuid));
            });
        }

        // Update selected display text
        this.updateSelectedProviderDisplay(uuid);
        this.toggleProviderDropdown(false);
    }

    updateSelectedProviderDisplay(uuid) {
        if (!this.providerSelectedText) return;
        let selectedItem = null;
        if (this.providerOptionsList) {
            selectedItem = this.providerOptionsList.querySelector(`.wordcraft-provider-option-item[data-uuid="${uuid}"]`);
        }

        if (selectedItem) {
            this.providerSelectedText.textContent = selectedItem.getAttribute('data-name') || '';
        }
    }

    getSelectedProvider() {
        return this.providerSelect ? this.providerSelect.value : '';
    }

    escapeHtml(str) {
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    setAction(action) {
        this.currentAction = action;
        this.containerEl.querySelectorAll('[data-wordcraft-action]').forEach(btn => {
            btn.setAttribute('aria-pressed', String(btn.dataset.wordcraftAction === action));
        });
    }

    /**
     * Execute Wordcraft action against active document selection or context.
     */
    async executeAction(action, customPrompt = '') {
        if (this.isLoading) return;

        if (action === 'chat' && !customPrompt.trim()) {
            this.promptInput?.setCustomValidity('Tulis instruksi terlebih dahulu.');
            this.promptInput?.reportValidity();
            this.promptInput?.addEventListener('input', () => this.promptInput.setCustomValidity(''), { once: true });
            return;
        }
        this.setAction(action);
        this.lastPrompt = customPrompt;
        this.requestRange = this.engine.rememberRange();
        this.activeSelection = this.requestRange?.toString() || '';
        this.protectedRevision = this.activeSelection && ['grammar', 'rewrite'].includes(action)
            ? protectRevision(this.requestRange, this.engine) : null;
        if (this.protectedRevision && !this.protectedRevision.hasText) {
            this.resultsEl.textContent = 'Pilihan hanya berisi penanda atau kutipan terkunci. Pilih juga teks yang ingin disunting.';
            return;
        }
        const context = this.protectedRevision ? '' : this.engine.manuscriptText();
        const style = this.styleSelect ? this.styleSelect.value : 'formal';

        this.setLoading(true);

        const providerUuid = this.getSelectedProvider();

        try {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            const res = await fetch('/api/documents/ai-assistant', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    ...(csrfToken ? { 'X-CSRF-TOKEN': csrfToken } : {}),
                },
                body: JSON.stringify({
                    action,
                    selection: this.protectedRevision?.selection ?? this.activeSelection,
                    context: context.substring(Math.max(0, context.length - 2000)),
                    prompt: customPrompt,
                    style,
                    provider: providerUuid,
                }),
            });

            const data = await res.json();
            if (!res.ok || !data.success) throw new Error(data.message || 'Permintaan asisten AI gagal.');
            this.renderResults(data);
        } catch (err) {
            this.resultsEl.textContent = 'Gagal meminta jawaban AI. ' + err.message;
        } finally {
            this.setLoading(false);
        }
    }

    renderResults(data) {
        if (!this.resultsEl) return;
        this.resultsEl.innerHTML = '';

        const titleDiv = document.createElement('div');
        titleDiv.className = 'mb-3 flex items-center justify-between flex-wrap gap-2';
        titleDiv.innerHTML = `
            <div class="flex items-center gap-1.5 flex-wrap">
                <span class="font-semibold">
                    ${this.escapeHtml(data.title || data.action)}
                </span>
                ${data.provider ? `
                    <span class="pane-meta flex items-center gap-1">
                        <i class="fa-solid fa-server text-[9px]"></i>
                        ${this.escapeHtml(data.provider)}
                    </span>
                ` : ''}
                <span class="pane-meta">${data.options.length} saran</span>
            </div>
            <button id="wordcraft-retry-btn" class="text-xs text-indigo-600 dark:text-indigo-400 hover:underline flex items-center gap-1 cursor-pointer">
                <i class="fa-solid fa-arrow-rotate-right text-xs"></i>
                Coba lagi
            </button>
        `;
        this.resultsEl.appendChild(titleDiv);

        // Bind retry button
        titleDiv.querySelector('#wordcraft-retry-btn').addEventListener('click', () => {
            this.executeAction(data.action, this.lastPrompt);
        });

        if (data.explanation) {
            const exp = document.createElement('p');
            exp.className = 'pane-meta mb-3';
            exp.textContent = data.explanation;
            this.resultsEl.appendChild(exp);
        }

        const original = this.activeSelection;
        const target = this.requestRange;
        const notice = document.createElement('p');
        notice.setAttribute('role', 'status');
        this.resultsEl.append(notice);
        data.options.forEach((raw, idx) => {
            const proposal = this.protectedRevision?.prepare(raw);
            const optText = proposal?.display ?? raw;
            const card = document.createElement('div');
            card.className = 'writing-result';

            const cardHeader = document.createElement('div');
            cardHeader.className = 'pane-meta flex items-center justify-between mb-2';
            cardHeader.textContent = data.options.length > 1 ? 'Usulan ' + (idx + 1) : 'Usulan';
            const cardBody = document.createElement('div');
            cardBody.className = 'ai-comparison';
            if (original) {
                const before = compareText(original, optText, 'del');
                const after = compareText(optText, original, 'ins');
                const label = document.createElement('strong');
                label.textContent = 'Asli';
                cardBody.classList.add('has-original');
                const left = document.createElement('div');
                const right = document.createElement('div');
                left.append(label, before);
                right.append(cardHeader, after);
                cardBody.append(left, right);
                const warning = reviewWarnings(original, optText);
                const note = document.createElement('p');
                note.className = 'revision-warning';
                note.textContent = proposal && !proposal.valid
                    ? 'Susunan penanda terkunci berubah. Saran ini tidak bisa diterapkan.'
                    : warning || 'Tinjau makna ilmiah sebelum menerapkan. Pemeriksaan otomatis terbatas pada pola teks.';
                cardBody.append(note);
            } else {
                cardBody.append(cardHeader, document.createTextNode(optText));
            }

            const cardActions = document.createElement('div');
            cardActions.className = 'writing-result-actions';
            const apply = document.createElement('button');
            apply.textContent = original ? 'Terapkan' : 'Sisipkan';
            apply.disabled = Boolean(proposal && (!proposal.valid || !proposal.changed));
            apply.addEventListener('click', () => {
                if (target && (!this.engine.rangeBody(target) || target.toString() !== original)) {
                    notice.textContent = 'Teks asli berubah. Pilih ulang teks dan minta saran baru.';
                    return;
                }
                if (window.uiController?.wordToolsSuite?.isLocked || target && !this.engine.rangeBody(target)?.isContentEditable) {
                    notice.textContent = 'Naskah terkunci. Buka akses penyuntingan untuk menerapkan saran.';
                    return;
                }
                if (proposal) {
                    if (!proposal.apply(window.uiController?.wordToolsSuite?.isTrackChangesActive)) {
                        notice.textContent = 'Teks asli berubah. Minta saran baru.';
                        return;
                    }
                    this.resultsEl.replaceChildren();
                    this.onNotify('Revisi diterapkan. Periksa ulang klaim yang disunting.');
                    return;
                }
                if (original && (target.cloneContents().querySelector('.citation-mark,.citation-passage,.document-comment')
                    || target.startContainer.parentElement?.closest('.citation-passage,.document-comment'))) {
                    notice.textContent = 'Pilihan memuat sitasi atau komentar. Pilih teks di luar penanda agar tautannya tetap utuh.';
                    return;
                }
                const html = this.escapeHtml(optText).replace(/\n/g, '<br>');
                const range = target || this.engine.rememberRange();
                if (range) {
                    if (!original) range.collapse(false);
                    this.engine.restoreRange(range);
                }
                if (original) this.engine.replaceSelectedText(html);
                else this.engine.insertAtCursor(html);
                this.resultsEl.replaceChildren();
                this.onNotify('Saran diterapkan. Gunakan Ctrl+Z untuk membatalkan.');
            });

            // Copy button
            const copyBtn = document.createElement('button');
            copyBtn.className = 'ml-auto';
            copyBtn.setAttribute('aria-label', 'Salin saran');
            copyBtn.innerHTML = `
                <i class="fa-regular fa-copy text-sm"></i>
            `;
            copyBtn.title = 'Salin ke Clipboard';
            copyBtn.addEventListener('click', () => {
                navigator.clipboard.writeText(optText);
                this.onNotify('Teks berhasil disalin ke clipboard!');
            });

            cardActions.appendChild(apply);
            const dismiss = document.createElement('button');
            dismiss.textContent = 'Abaikan';
            dismiss.addEventListener('click', () => card.remove());
            cardActions.append(dismiss, copyBtn);

            card.appendChild(cardBody);
            card.appendChild(cardActions);

            this.resultsEl.appendChild(card);
        });
    }

    setLoading(loading) {
        this.isLoading = loading;
        if (this.statusEl) {
            this.statusEl.classList.toggle('hidden', !loading);
        }
    }

}

// Preserve the unchanged words on either side of the revision.
function compareText(text, other, tag) {
    const words = text.split(/(\s+)/);
    const reference = other.split(/(\s+)/);
    const length = Math.min(words.length, reference.length);
    let start = 0;
    let end = 0;
    while (start < length && words[start] === reference[start]) start++;
    while (end < length - start && words.at(-end - 1) === reference.at(-end - 1)) end++;
    const line = document.createElement('p');
    const change = document.createElement(tag);
    change.textContent = words.slice(start, words.length - end).join('');
    line.append(words.slice(0, start).join(''), change, words.slice(words.length - end).join(''));
    return line;
}
