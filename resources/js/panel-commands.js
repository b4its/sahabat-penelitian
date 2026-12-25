const palette = document.getElementById('command-palette');
if (palette) bindCommands(palette);

function bindCommands(dialog) {
    const input = dialog.querySelector('input');
    const results = dialog.querySelector('.palette-results');
    const files = dialog.querySelector('#palette-documents');
    const status = dialog.querySelector('[role=status]');
    let documents = [];
    let loading = false;
    let failed = false;
    const visible = () => [...results.querySelectorAll('a:not([hidden]), button:not([hidden])')];

    function filter() {
        const query = input.value.trim().toLocaleLowerCase('id');
        const matches = title => title.toLocaleLowerCase('id').includes(query);
        for (const action of results.querySelectorAll(':scope > a, :scope > button')) {
            action.hidden = !matches(action.textContent);
        }
        files.replaceChildren();
        for (const doc of documents.filter(doc => matches(doc.title)).slice(0, 20)) {
            const link = document.createElement('a');
            const url = new URL(files.dataset.editor);
            url.searchParams.set('doc', doc.uuid);
            link.href = url.href;
            link.textContent = doc.title;
            files.append(link);
        }
        status.textContent = loading ? 'Memuat naskah…' : failed ? 'Daftar naskah tidak dapat dimuat.'
            : visible().length ? '' : 'Tidak ada naskah atau perintah yang cocok.';
    }

    async function open() {
        input.value = '';
        dialog.showModal();
        input.focus();
        if (loading) return;
        loading = true;
        failed = false;
        documents = [];
        filter();
        try {
            const response = await fetch(files.dataset.url, { headers: { Accept: 'application/json' } });
            if (!response.ok) throw new Error();
            const data = await response.json();
            if (!Array.isArray(data.documents)) throw new Error();
            documents = data.documents;
        } catch {
            failed = true;
        } finally {
            loading = false;
            filter();
        }
    }

    window.addEventListener('keydown', event => {
        if (!(event.ctrlKey || event.metaKey) || event.altKey || event.key.toLowerCase() !== 'k') return;
        event.preventDefault();
        if (event.repeat) return;
        if (dialog.open) dialog.close();
        else if (!document.querySelector('dialog[open], [role=dialog]:not(.hidden):not(dialog)')) open();
    });
    input.addEventListener('input', filter);
    dialog.addEventListener('keydown', event => {
        if (event.key === 'Escape') {
            event.preventDefault();
            event.stopPropagation();
            dialog.close();
            return;
        }
        const list = visible();
        if (event.key === 'Enter' && event.target === input) {
            event.preventDefault();
            list[0]?.click();
        }
        if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            event.preventDefault();
            const index = list.indexOf(event.target);
            const next = event.key === 'ArrowDown' ? index + 1 : (index === -1 ? list.length - 1 : index - 1);
            (list[next] || input).focus();
        }
    });
    results.addEventListener('click', event => {
        const command = event.target.dataset.command;
        if (!command) return;
        dialog.close();
        if (command === 'new') window.openCreateDocumentModal();
        if (command === 'theme') document.getElementById('theme-toggle-btn').click();
    });
}
