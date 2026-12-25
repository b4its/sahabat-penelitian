<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <x-browser-tab>Penulisan Naskah Ilmiah</x-browser-tab>
    <meta name="description" content="Tulis naskah ilmiah, kelola sitasi, dan telusuri kutipan pendukung langsung dari naskah.">
    @fonts
    <script>
        try {
            document.documentElement.classList.toggle('dark', localStorage.getItem('sahabat_theme') === 'dark');
        } catch {}
    </script>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
</head>
<body class="journal">
@php
    $sections = ['demo-studio' => 'Demo sitasi', 'features' => 'Fitur', 'workflow' => 'Alur riset', 'calculator' => 'Kesiapan naskah', 'faq' => 'FAQ'];
@endphp
<header>
    <div class="journal-width masthead">
        <a class="wordmark" href="{{ url('/') }}">
            <span aria-hidden="true">
                    <svg class="w-5 h-5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                    </svg>
            </span>
            Sahabat Penelitian
        </a>
        <button id="theme-toggle" aria-label="Tema gelap" aria-pressed="false">
            <span class="sr-only">Tema gelap</span>
            <i aria-hidden="true" id="theme-toggle-dark-icon" class="fa-regular fa-moon dark:hidden"></i>
            <i aria-hidden="true" id="theme-toggle-light-icon" class="fa-regular fa-sun hidden dark:inline"></i>
        </button>
        <a class="primary-action" href="{{ route('editor.index') }}"><i class="fa-solid fa-pen-to-square"></i><span>Editor<span class="hidden sm:inline"> Naskah</span></span></a>
        <button id="mobile-menu-toggle" aria-controls="mobile-nav-menu" aria-expanded="false" aria-label="Menu navigasi" onclick="toggleLandingMobileMenu()">
            <span class="sr-only">Menu navigasi</span>
            <i aria-hidden="true" id="mobile-menu-icon" class="fa-solid fa-bars"></i>
        </button>
        <nav id="mobile-nav-menu" aria-label="Navigasi utama" onclick="toggleLandingMobileMenu(false)">
            @foreach($sections as $id => $label)
                <a href="#{{ $id }}">{{ $label }}</a>
            @endforeach
            <a class="panel-link" href="{{ route('panel.dashboard') }}">Panel Riset</a>
        </nav>
    </div>
</header>
<main class="journal-width">
    @if(session('success'))
        <p role="status">{{ session('success') }}</p>
    @endif
    <section class="opening">
        <div class="introduction">
            <h1>Dari catatan pertama hingga <em>naskah akhir.</em></h1>
            <p>Tulis naskah ilmiah, kelola referensi, dan periksa kutipan yang mendukung setiap klaim.</p>
            <div class="flex flex-wrap items-center gap-x-6 gap-y-2">
                <a class="primary-action" href="{{ route('editor.index') }}">Buka editor <i class="fa-solid fa-arrow-right text-xs"></i></a>
                <a class="text-link" href="#demo-studio" id="try-demo">Coba telusuri sitasi</a>
            </div>
        </div>
        <article id="demo-studio" aria-label="Demo sitasi interaktif">
            <div class="sample-controls">
                <div role="group" aria-label="Jenis naskah">
                    <button id="btn-preset-journal" aria-pressed="true">Jurnal SINTA</button>
                    <button id="btn-preset-thesis" aria-pressed="false">Tesis / Skripsi</button>
                </div>
                <div role="group" aria-label="Gaya sitasi">
                    @foreach(['apa' => 'APA', 'ieee' => 'IEEE', 'harvard' => 'Harvard'] as $key => $style)
                        <button class="citation-btn" data-style="{{ $key }}" aria-pressed="{{ $key === 'apa' ? 'true' : 'false' }}">{{ $style }}</button>
                    @endforeach
                </div>
            </div>
            <div class="excerpt">
                <div class="folio"><span>Contoh naskah</span><span id="sample-section">Metode</span></div>
                <h2 id="demo-doc-title" class="stable-copy"><span>Pengelolaan data penelitian</span></h2>
                <p class="stable-copy" id="demo-doc-abstract"><span>Tim <del hidden>menyimpan</del> <ins>mendokumentasikan</ins> data dengan dua pedoman.</span></p>
                <button class="claim" aria-pressed="true" aria-controls="evidence">
                    <span>Prinsip FAIR menganjurkan penggunaan metadata yang kaya untuk menjelaskan data.</span>
                    <strong class="stable-copy"><span id="demo-inline-citation"></span></strong>
                </button>
                <button class="claim" aria-pressed="false" aria-controls="evidence">
                    <span>PLOS meminta penulis membagikan set data minimal yang diperlukan untuk mereplikasi hasil penelitian.</span>
                    <strong class="stable-copy"><span></span></strong>
                </button>
            </div>
            <div id="evidence" aria-live="polite">
                <div class="source-heading"><span class="stable-copy"><span id="source-location"></span></span><a class="text-link" id="source-url" aria-label="Buka sumber di tab baru" target="_blank" rel="noopener noreferrer">Buka sumber <i class="fa-solid fa-arrow-up-right-from-square text-xs"></i></a></div>
                <blockquote lang="en" class="stable-copy"><span id="source-quote"></span></blockquote>
            </div>
            <div class="sample-footer">
                <details>
                    <summary>Daftar pustaka</summary>
                    <div class="bibliography-panel">
                        <div class="flex items-center justify-between">
                            <strong>Daftar pustaka</strong>
                            <button type="button" aria-label="Tutup daftar pustaka"><span class="sr-only">Tutup daftar pustaka</span><i aria-hidden="true" class="fa-solid fa-xmark"></i></button>
                        </div>
                        <ol id="demo-bib-output"></ol>
                    </div>
                </details>
                <button id="btn-toggle-demo-track" class="stable-copy" data-reserve="Lacak perubahan" aria-pressed="false"><span>Lacak perubahan</span></button>
            </div>
            <p class="demo-note">Pilih kalimat untuk melihat kutipan pendukungnya.</p>
        </article>
    </section>

    <section id="features" class="journal-section tools-tour">
        <div class="tour-index">
            <h2>Di dalam editor</h2>
            <div role="group" aria-label="Pilih contoh fitur">
                @foreach([
                    'review' => ['Tinjauan naskah', 'Bandingkan usulan revisi dengan teks awal sebelum menerima perubahan.'],
                    'source' => ['Sitasi dan sumber', 'Periksa kalimat dalam naskah dan baca bagian sumber yang mendukungnya.'],
                    'layout' => ['Tata letak dan ekspor', 'Atur margin dan ukuran kertas, lalu unduh DOCX atau cetak ke PDF.'],
                ] as $feature => [$name, $description])
                    <button data-feature="{{ $feature }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}" aria-controls="example-{{ $feature }}">
                        <span>{{ $name }}</span>
                        <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                        <small>{{ $description }}</small>
                    </button>
                @endforeach
            </div>
        </div>
        <div class="specimen">
            <div id="example-review" class="paper-example">
                <div class="folio">Contoh revisi <span>Metode</span></div>
                <h3>Pengumpulan data</h3>
                <p class="stable-copy"><span>Peneliti <del>melakukan pengumpulan</del> <ins>mengumpulkan</ins> data melalui wawancara dengan pengelola perpustakaan.</span></p>
                <aside><strong>Catatan penyunting</strong>Gunakan kata kerja langsung agar kalimat lebih ringkas.</aside>
                <button id="review-example" class="secondary-action stable-copy" data-reserve="Urungkan revisi" aria-pressed="false"><span>Terima revisi</span></button>
            </div>
            <div id="example-source" class="paper-example" inert>
                <div class="folio">Contoh sitasi <span>APA</span></div>
                <h3>Dokumentasi data</h3>
                <p>Prinsip FAIR menganjurkan penggunaan metadata yang kaya untuk menjelaskan data <a class="text-link" href="#demo-studio" id="jump-to-fair">(GO FAIR Foundation, n.d.)</a>.</p>
                <aside><strong>Prinsip F2</strong><q lang="en"></q></aside>
                <a class="text-link" id="example-source-url" target="_blank" rel="noopener noreferrer">Buka sumber asli <i class="fa-solid fa-arrow-up-right-from-square text-xs"></i></a>
            </div>
            <div id="example-layout" class="paper-example layout-example" inert>
                <div class="folio">Contoh margin skripsi <span>A4</span></div>
                <div class="paper-diagram" aria-label="Margin atas dan kiri 4 cm, kanan dan bawah 3 cm">
                    <span>4 cm</span><span>4 cm</span><span>3 cm</span><span>3 cm</span>
                    <div>Bab I<br>Pendahuluan</div>
                </div>
                <a class="text-link" href="{{ route('editor.index') }}">Atur di editor <i class="fa-solid fa-arrow-right text-xs"></i></a>
            </div>
        </div>
    </section>
    <section id="workflow" class="journal-section">
        <h2>Alur riset</h2>
        <ol class="research-steps">
            <li><a href="{{ route('panel.documents') }}">Siapkan draf</a><p>Buat naskah atau impor berkas yang sudah ada.</p></li>
            <li><a href="#demo-studio">Periksa sumber</a><p>Bandingkan kalimat dalam draf dengan kutipan aslinya.</p></li>
            <li><a href="#calculator">Tinjau kelengkapan</a><p>Sesuaikan naskah dengan pedoman kampus atau penerbit.</p></li>
        </ol>
    </section>
    <section id="calculator" class="journal-section">
        <h2>Kesiapan naskah</h2>
        <p>Pilih tujuan penulisan, lalu centang bagian yang sudah Anda periksa.</p>
        <div class="assessment">
            <div class="score" aria-live="polite">
                <div class="score-dial">
                    <svg viewBox="0 0 120 120" aria-hidden="true">
                        <circle cx="60" cy="60" r="55" />
                        <circle id="score-arc" cx="60" cy="60" r="55" pathLength="100" transform="rotate(-90 60 60)" />
                    </svg>
                    <strong id="readiness-percentage"></strong>
                    <span id="score-count"></span>
                </div>
                <p class="stable-copy" id="readiness-status-badge" data-reserve="Sebagian besar sudah lengkap"><span></span></p>
                <p class="stable-copy" id="readiness-advice" data-reserve="Seluruh elemen dalam daftar periksa sudah lengkap."><span></span></p>
            </div>
            <div class="checklist">
                <label for="target-type">Tujuan penulisan</label>
                <select id="target-type">
                    <option value="sinta">Jurnal nasional (SINTA)</option>
                    <option value="scopus">Jurnal internasional (Scopus)</option>
                    <option value="thesis">Tesis / Skripsi</option>
                    <option value="conference">Prosiding konferensi</option>
                </select>
                @foreach(['Judul dan abstrak', 'Pertanyaan penelitian', 'Metode penelitian', 'Hasil dan pembahasan', 'Daftar pustaka', 'Format naskah'] as $task)
                    <label><input type="checkbox" class="readiness-check" @checked($loop->index < 4)><span class="stable-copy"><span>{{ $task }}</span></span><small aria-hidden="true"></small></label>
                @endforeach
            </div>
        </div>
        <p class="score-note">Bobot setiap bagian bergantung pada tujuan penulisan. Skor simulasi ini tidak memprediksi penerimaan naskah.</p>
    </section>
    <section id="faq" class="journal-section">
        <h2>Pertanyaan umum</h2>
        @php
            $topics = [
                'Sitasi' => ['Bagaimana cara membuka sumber dari editor?', 'Gunakan Ctrl+klik pada sitasi yang terhubung. Dengan Ctrl+Shift+klik, Anda dapat melihat klaim dan kutipan pendukungnya.'],
                'Tambah sumber' => ['Bagaimana cara menambahkan sumber?', 'Di tab Referensi, buka Kelola Sumber. Tambahkan detail sumber dan DOI atau tautan teks lengkap untuk menautkan klaim.'],
                'Asisten AI' => ['Apakah saya harus mengaktifkan AI?', 'Tidak. Di AI Studio, pilih Tanpa AI, Ollama lokal, atau gunakan kunci API sendiri. Biaya model mengikuti penyedia yang Anda pilih. Naskah tetap tersimpan di server aplikasi.'],
                'Penyimpanan' => ['Di mana naskah tersimpan?', 'Periksa status simpan di editor. Jika hanya tersimpan lokal, draf berada di browser ini. Pastikan penyimpanan ke server berhasil sebelum berpindah perangkat.'],
                'Ekspor' => ['Bagaimana cara membuat salinan naskah?', 'Buka menu Berkas di editor, lalu pilih format ekspor. Simpan salinan di perangkat Anda.'],
            ];
        @endphp
        <div class="faq-topics" role="group" aria-label="Topik pertanyaan">
            @foreach ($topics as $topic => $entry)
                <button class="faq-toggle" aria-expanded="{{ $loop->first ? 'true' : 'false' }}" aria-controls="answer-{{ $loop->index }}">{{ $topic }}</button>
            @endforeach
        </div>
        <div class="faq-answers" aria-live="polite">
            @foreach ($topics as [$question, $answer])
                <div class="faq-content" id="answer-{{ $loop->index }}" @if(!$loop->first) inert @endif>
                    <h3>{{ $question }}</h3>
                    <p>{{ $answer }}</p>
                </div>
            @endforeach
        </div>
    </section>
</main>
<footer class="journal-width"><span>Sahabat Penelitian</span><a href="{{ route('panel.dashboard') }}" class="text-link">Panel Riset</a></footer>
<script>
        window.toggleLandingMobileMenu = function(force = null) {
            const toggle = document.getElementById('mobile-menu-toggle');
            const icon = document.getElementById('mobile-menu-icon');
            const willOpen = force ?? (toggle.getAttribute('aria-expanded') !== 'true');
            toggle.setAttribute('aria-expanded', String(willOpen));
            if (icon) {
                icon.className = willOpen ? 'fa-solid fa-xmark text-sm' : 'fa-solid fa-bars text-sm';
            }
        };

        document.addEventListener('DOMContentLoaded', () => {

            document.addEventListener('keydown', event => {
                if (event.key === 'Escape' && document.getElementById('mobile-menu-toggle').getAttribute('aria-expanded') === 'true') {
                    toggleLandingMobileMenu(false);
                    document.getElementById('mobile-menu-toggle').focus();
                }
            });

            const themeToggleBtn = document.getElementById('theme-toggle');

            function updateTheme(isDark) {
                document.documentElement.classList.toggle('dark', isDark);
                document.documentElement.style.colorScheme = isDark ? 'dark' : 'light';
                themeToggleBtn?.setAttribute('aria-pressed', String(isDark));
                try { localStorage.setItem('sahabat_theme', isDark ? 'dark' : 'light'); } catch {}
            }

            themeToggleBtn.setAttribute('aria-pressed', String(document.documentElement.classList.contains('dark')));
            if (themeToggleBtn) {
                themeToggleBtn.addEventListener('click', () => {
                    const isDarkCurrently = document.documentElement.classList.contains('dark');
                    updateTheme(!isDarkCurrently);
                });
            }

            const sources = [
                {
                    name: 'GO FAIR Foundation', title: 'The FAIR Guiding Principles', location: 'Prinsip F2',
                    url: 'https://www.gofair.foundation/fair-principles',
                    quote: 'data are described with rich metadata',
                },
                {
                    name: 'PLOS', title: 'Data Availability', location: 'PLOS One',
                    url: 'https://journals.plos.org/plosone/s/data-availability',
                    quote: 'Authors must share the “minimal data set” for their submission.',
                },
            ];
            const claims = [...document.querySelectorAll('.claim')];
            const bibliography = document.querySelector('#demo-bib-output');
            const locations = sources.map(source => source.name + ' · ' + source.location);
            const quotes = sources.map(source => '“' + source.quote + '”');
            document.querySelector('#source-location').parentElement.dataset.reserve = locations[0];
            document.querySelector('#source-quote').parentElement.dataset.reserve = quotes[1];
            function showEvidence(index) {
                const source = sources[index];
                claims.forEach((claim, i) => claim.setAttribute('aria-pressed', String(i === index)));
                document.querySelector('#source-location').textContent = locations[index];
                document.querySelector('#source-quote').textContent = quotes[index];
                document.querySelector('#source-url').href = source.url + '#:~:text=' + encodeURIComponent(source.quote);
            }
            claims.forEach((claim, index) => claim.addEventListener('click', () => showEvidence(index)));
            showEvidence(0);
            document.querySelector('#try-demo').addEventListener('click', () => {
                showEvidence(1);
                claims[1].focus({ preventScroll: true });
            });

            function selectGroup(selector, onSelect) {
                const buttons = [...document.querySelectorAll(selector)];
                buttons.forEach(button => button.addEventListener('click', () => {
                    buttons.forEach(other => other.setAttribute('aria-pressed', String(other === button)));
                    onSelect(button);
                }));
            }
            function formatCitations(button) {
                const style = button.dataset.style;
                bibliography.replaceChildren();
                sources.forEach(({ name, title, url }, index) => {
                    const number = '[' + (index + 1) + ']';
                    const formats = {
                        ieee: [number, number + ' ' + name + ', “' + title + '.” [Online]. Available: '],
                        harvard: ['(' + name + ' n.d.)', name + ' n.d., ' + title + ', '],
                        apa: ['(' + name + ', n.d.)', name + '. (n.d.). ' + title + '. '],
                    };
                    const [inline, entry] = formats[style];
                    const citation = claims[index].querySelector('strong');
                    citation.dataset.reserve = formats.apa[0];
                    citation.firstElementChild.textContent = inline;
                    const item = document.createElement('li');
                    const link = document.createElement('a');
                    link.href = url;
                    link.textContent = url;
                    link.className = 'text-link';
                    item.append(entry, link);
                    bibliography.append(item);
                });
            }
            selectGroup('.citation-btn', formatCitations);
            formatCitations(document.querySelector('.citation-btn'));
            const demoTitle = document.querySelector('#demo-doc-title');
            const journalTitle = demoTitle.textContent;
            demoTitle.dataset.reserve = '3.1 ' + journalTitle;
            document.querySelectorAll('.stable-copy:has(del)').forEach(paragraph => {
                paragraph.dataset.reserve = paragraph.textContent;
            });
            selectGroup('#btn-preset-journal, #btn-preset-thesis', button => {
                const thesis = button.id === 'btn-preset-thesis';
                document.querySelector('#sample-section').textContent = thesis ? 'Bab III' : 'Metode';
                demoTitle.firstElementChild.textContent = thesis ? demoTitle.dataset.reserve : journalTitle;
            });
            const track = document.querySelector('#btn-toggle-demo-track');
            track.addEventListener('click', () => {
                const enabled = track.getAttribute('aria-pressed') !== 'true';
                track.setAttribute('aria-pressed', String(enabled));
                track.querySelector('span').textContent = enabled ? 'Tutup revisi' : 'Lacak perubahan';
                document.querySelector('#demo-doc-abstract del').hidden = !enabled;
            });
            selectGroup('[data-feature]', button => {
                document.querySelectorAll('.paper-example').forEach(example => {
                    example.inert = example.id !== button.getAttribute('aria-controls');
                });
            });
            const revision = document.querySelector('#review-example');
            revision.addEventListener('click', () => {
                const accept = revision.getAttribute('aria-pressed') === 'false';
                revision.setAttribute('aria-pressed', String(accept));
                revision.querySelector('span').textContent = accept ? 'Urungkan revisi' : 'Terima revisi';
                document.querySelector('#example-review del').hidden = accept;
            });
            document.querySelector('#jump-to-fair').addEventListener('click', () => showEvidence(0));
            document.querySelector('#example-source-url').href = document.querySelector('#source-url').href;
            document.querySelector('#example-source q').textContent = sources[0].quote;
            const references = bibliography.closest('details');
            const summary = references.querySelector('summary');
            const closeReferences = () => {
                references.open = false;
                summary.focus({ preventScroll: true });
            };
            references.querySelector('button').addEventListener('click', closeReferences);
            document.addEventListener('keydown', event => {
                if (event.key === 'Escape' && references.open) closeReferences();
            });
            document.addEventListener('click', event => {
                if (!references.contains(event.target)) references.open = false;
            });
            references.addEventListener('toggle', () => {
                if (!references.open) return;
                const trigger = summary.getBoundingClientRect();
                references.classList.toggle('below', trigger.top - 80 < window.innerHeight - trigger.bottom);
            });
            const readinessCheckboxes = document.querySelectorAll('.readiness-check');
            const percentageText = document.getElementById('readiness-percentage');
            const statusBadge = document.getElementById('readiness-status-badge');
            const adviceText = document.getElementById('readiness-advice');
            const targetSelect = document.getElementById('target-type');

            function calculateReadiness() {
                const checked = Array.from(readinessCheckboxes).filter(item => item.checked);
                const remaining = readinessCheckboxes.length - checked.length;
                const score = checked.reduce((sum, item) => sum + Number(item.dataset.weight), 0);
                percentageText.textContent = score + '%';
                document.querySelector('#score-arc').setAttribute('stroke-dasharray', score + ' 100');
                document.querySelector('#score-count').textContent = checked.length + ' dari ' + readinessCheckboxes.length + ' bagian';
                statusBadge.firstElementChild.textContent = remaining === 0 ? 'Daftar periksa lengkap'
                    : score >= 90 ? 'Hampir lengkap'
                    : score >= 60 ? 'Sebagian besar sudah lengkap' : 'Perlu ditinjau';
                adviceText.firstElementChild.textContent = remaining === 0
                    ? 'Seluruh elemen dalam daftar periksa sudah lengkap.'
                    : 'Masih ada ' + remaining + ' elemen yang belum dicentang.';
            }

            readinessCheckboxes.forEach(cb => cb.addEventListener('change', calculateReadiness));
            const targets = {
                sinta: [[15, 20, 20, 20, 15, 10], 'Kesesuaian sitasi dan daftar pustaka', 'Format sesuai panduan jurnal'],
                scopus: [[10, 20, 20, 30, 10, 10], 'Relevansi literatur internasional', 'Format dan bahasa jurnal tujuan'],
                thesis: [[10, 15, 20, 25, 10, 20], 'Daftar pustaka sesuai pedoman kampus', 'Lembar pengesahan dan lampiran'],
                conference: [[10, 15, 20, 20, 15, 20], 'Penomoran sitasi IEEE', 'Templat dan batas halaman prosiding'],
            };
            const labels = Array.from(readinessCheckboxes, cb => cb.nextElementSibling.textContent);
            // Let the browser measure line wrapping for every publication target.
            for (const [, references, format] of Object.values(targets)) {
                [references, format].forEach((text, index) => {
                    const variant = document.createElement('span');
                    variant.className = 'invisible';
                    variant.setAttribute('aria-hidden', 'true');
                    variant.textContent = text;
                    readinessCheckboxes[index + 4].nextElementSibling.append(variant);
                });
            }
            const checks = new Map();
            function applyTarget() {
                const [weights, references, format] = targets[targetSelect.value];
                const nextLabels = [...labels.slice(0, 4), references, format];
                readinessCheckboxes.forEach((cb, index) => {
                    const label = nextLabels[index];
                    if (cb.dataset.task) checks.set(cb.dataset.task, cb.checked);
                    cb.checked = checks.get(label) ?? cb.defaultChecked;
                    cb.dataset.task = label;
                    cb.dataset.weight = weights[index];
                    cb.nextElementSibling.firstElementChild.textContent = label;
                    cb.parentElement.querySelector('small').textContent = weights[index] + '%';
                    cb.setAttribute('aria-label', label + ' (' + weights[index] + '%)');
                });
                calculateReadiness();
            }
            targetSelect.addEventListener('change', applyTarget);
            applyTarget();

            const topics = document.querySelectorAll('.faq-toggle');
            topics.forEach(button => button.addEventListener('click', () => {
                const opening = button.getAttribute('aria-expanded') !== 'true';
                topics.forEach(topic => {
                    const active = opening && topic === button;
                    topic.setAttribute('aria-expanded', String(active));
                    document.getElementById(topic.getAttribute('aria-controls')).inert = !active;
                });
            }));

        });
</script>
</body>
</html>
