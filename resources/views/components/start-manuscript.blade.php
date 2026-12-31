<div class="start-manuscript" role="group" aria-label="Mulai dengan templat">
    @foreach (['thesis' => 'Proposal / Skripsi', 'journal' => 'Artikel Jurnal SINTA', 'blank' => 'Draf Bebas'] as $key => $label)
        <button type="button" class="secondary-action" onclick="openCreateDocumentModal('template', '{{ $key }}')">{{ $label }}</button>
    @endforeach
</div>
