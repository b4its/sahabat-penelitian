@extends('layouts.panel')

@section('title', 'Dashboard Riset')
@section('breadcrumb', 'Dashboard Riset')

@section('content')
<div class="desk-overview">
    <div class="desk-leading">
        <h1>Ruang kerja</h1>
        <button class="secondary-action" onclick="openCreateDocumentModal('import')">Impor naskah</button>
    </div>
    <div class="desk-columns">
        <div class="min-w-0">
            @if($latestDocument)
                <section class="resume-work">
                    <p>Lanjutkan pekerjaan terakhir</p>
                    <h2>{{ $latestDocument->title }}</h2>
                    @if ($resume)
                        @if ($resume['line'])
                            <blockquote class="resume-excerpt">{{ $resume['line'] }}</blockquote>
                        @endif
                        <p>{{ number_format($resume['words'], 0, ',', '.') }} kata · {{ $resume['chapters'] }} bab</p>
                    @endif
                    <p>Versi {{ $latestDocument->current_version }} · {{ $latestDocument->updated_at?->locale('id')->diffForHumans() }}</p>
                    <a class="primary-action" href="{{ route('editor.index', ['doc' => $latestDocument->uuid, 'resume' => 1]) }}">Lanjutkan menulis <i class="fa-solid fa-arrow-right text-xs"></i></a>
                </section>
            @else
                <section class="resume-work">
                    <h2>Belum ada naskah</h2>
                    <p>Mulai dari halaman kosong, pilih templat, atau impor draf yang sudah ada.</p>
                    <x-start-manuscript />
                </section>
            @endif
            @if($recentDocuments->isNotEmpty() || $recentDocuments->hasPages())
                <section>
                    <div class="desk-leading">
                        <h2>Naskah terbaru</h2>
                        <a href="{{ route('panel.documents') }}" class="text-link">Lihat semua</a>
                    </div>
                    @foreach($recentDocuments as $doc)
                        <a class="recent-file" href="{{ url('/editor?doc='.$doc->uuid) }}">
                            <span>{{ $doc->title }}</span>
                            <span>{{ $doc->restricted_mode === 'none' && empty($doc->password_hash) ? 'Terbuka' : 'Terproteksi' }}</span>
                            <span>{{ $doc->updated_at?->locale('id')->diffForHumans() }}</span>
                        </a>
                    @endforeach
                    @if($recentDocuments->hasPages())
                        <div class="overflow-x-auto max-w-full mt-4">
                            <p>Halaman {{ $recentDocuments->currentPage() }} dari {{ $recentDocuments->lastPage() }}</p>
                            {{ $recentDocuments->links() }}
                        </div>
                    @endif
                </section>
            @endif
        </div>
        <aside class="desk-notes">
            <section>
                <h2>Aktivitas penyuntingan</h2>
                @forelse($recentAudits as $audit)
                    <div class="desk-entry">
                        <strong>{{ $audit->document?->title ?? 'Naskah' }}</strong>
                        <p>{{ match ($audit->event_type) {
                            'version_created' => 'Versi disimpan',
                            'version_restored' => 'Versi dipulihkan',
                            'document_imported' => 'Naskah diimpor',
                            'document_created' => 'Naskah dibuat',
                            'document_cloned' => 'Naskah diduplikasi',
                            'document_deleted' => 'Naskah dihapus',
                        } }} · {{ $audit->created_at?->locale('id')->diffForHumans() }}</p>
                    </div>
                @empty
                    <p>Belum ada aktivitas penyuntingan. Riwayat akan muncul setelah Anda menyimpan naskah.</p>
                @endforelse
            </section>
            @if($latestDocument && empty($latestDocument->password_hash))
                <section>
                    <h2>Referensi naskah terakhir</h2>
                    @forelse($sources as $title)
                        <p class="desk-entry">{{ $title }}</p>
                    @empty
                        <p>Belum ada sumber. Gunakan Kelola Sumber di tab Referensi.</p>
                    @endforelse
                    <a class="text-link" href="{{ url('/editor?doc='.$latestDocument->uuid) }}">Buka naskah</a>
                </section>
            @endif
            <dl class="desk-counts">
                <div><dt>Total naskah</dt><dd>{{ $totalDocuments }}</dd></div>
                <div><dt>Versi tersimpan</dt><dd>{{ $totalVersions }}</dd></div>
                <div><dt>Naskah terproteksi</dt><dd>{{ $protectedDocuments }}</dd></div>
            </dl>
        </aside>
    </div>
</div>
@endsection
