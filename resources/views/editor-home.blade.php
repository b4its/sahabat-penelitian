<div data-ribbon-panel="home" class="flex office-home">
    <div class="office-group clipboard">
        <button id="office-paste" title="Tempel dari clipboard"><span class="office-clipboard"></span>Tempel<span class="caret"></span></button>
        <div class="clipboard-tools">
            <button data-cmd="cut"><i class="fa-solid fa-scissors"></i>Potong</button>
            <button data-cmd="copy"><i class="fa-regular fa-copy"></i>Salin</button>
            <button id="btn-format-painter" class="p-1.5 text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800 rounded transition" title="Salin Format (Format Painter)">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21a4 4 0 01-4-4V5a2 2 0 012-2h4a2 2 0 012 2v12a4 4 0 01-4 4zm0 0h12a2 2 0 002-2v-4a2 2 0 00-2-2h-2.343M11 7.343l1.657-1.657a2 2 0 012.828 0l2.829 2.829a2 2 0 010 2.828l-8.486 8.485M7 17h.01"></path></svg>
                Salin format</button>
        </div>
        <span class="group-name">Papan klip</span>
    </div>
    <div class="office-group font-tools">
        <div class="office-row">
                <select id="font-family-select" class="px-2 py-1 bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded text-xs outline-none focus:border-indigo-500 w-36">
                    <option value="'Times New Roman', serif" selected>Times New Roman</option>
                    <option value="Arial, sans-serif">Arial</option>
                    <option value="Calibri, sans-serif">Calibri</option>
                    <option value="Aptos, 'Segoe UI', sans-serif">Aptos</option>
                    <option value="'Segoe UI', sans-serif">Segoe UI</option>
                    <option value="Georgia, serif">Georgia</option>
                    <option value="Garamond, serif">Garamond</option>
                    <option value="Cambria, Georgia, serif">Cambria</option>
                    <option value="Verdana, sans-serif">Verdana</option>
                    <option value="Tahoma, sans-serif">Tahoma</option>
                    <option value="'Instrument Sans', sans-serif">Instrument Sans</option>
                    <option value="'Courier New', monospace">Courier New</option>
                    <option value="Consolas, 'Courier New', monospace">Consolas</option>
                </select>

                <select id="font-size-select" class="px-2 py-1 bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded text-xs outline-none focus:border-indigo-500 w-16">
                    <option value="8pt">8</option>
                    <option value="9pt">9</option>
                    <option value="10pt">10</option>
                    <option value="11pt">11</option>
                    <option value="12pt" selected>12</option>
                    <option value="14pt">14</option>
                    <option value="16pt">16</option>
                    <option value="18pt">18</option>
                    <option value="20pt">20</option>
                    <option value="24pt">24</option>
                    <option value="28pt">28</option>
                    <option value="32pt">32</option>
                    <option value="36pt">36</option>
                    <option value="48pt">48</option>
                    <option value="72pt">72</option>
                </select>

                <button id="btn-font-grow" class="p-1 hover:bg-gray-100 dark:hover:bg-gray-800 rounded font-bold text-gray-700 dark:text-gray-300 text-xs" title="Perbesar Huruf (A+)">A⁺</button>
                <button id="btn-font-shrink" class="p-1 hover:bg-gray-100 dark:hover:bg-gray-800 rounded font-bold text-gray-700 dark:text-gray-300 text-xs" title="Perkecil Huruf (A-)">A⁻</button>
            <button id="office-case" title="Ubah huruf besar atau kecil">Aa<span class="caret"></span></button>
                <button id="btn-clear-format" class="p-1.5 text-gray-500 hover:bg-gray-100 dark:hover:bg-gray-800 rounded transition" title="Hapus Pemformatan">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                </button>
        </div>
        <div class="office-row">
                <button data-cmd="bold" class="p-1.5 font-bold text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800 rounded transition" title="Tebal (Ctrl+B)">
                    <strong>B</strong>
                </button>
                <button data-cmd="italic" class="p-1.5 italic font-serif text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800 rounded transition" title="Miring (Ctrl+I)">
                    <em>I</em>
                </button>
                <button data-cmd="underline" class="p-1.5 underline text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800 rounded transition" title="Garis Bawah (Ctrl+U)">
                    <u>U</u>
                </button>
                <button data-cmd="strikeThrough" class="p-1.5 line-through text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800 rounded transition" title="Coret (Strikethrough)">
                    <s>S</s>
                </button>
                <button data-cmd="subscript" class="p-1.5 text-xs text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800 rounded transition" title="Subskrip">
                    X<sub>2</sub>
                </button>
                <button data-cmd="superscript" class="p-1.5 text-xs text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800 rounded transition" title="Superskrip">
                    X<sup>2</sup>
                </button>
            <button id="office-effects" title="Efek bayangan teks">A</button>
                <label class="flex items-center gap-1 cursor-pointer p-1 rounded hover:bg-gray-100 dark:hover:bg-gray-800" title="Warna Sorotan (Highlight)">
                    <i class="fa-solid fa-highlighter"></i>
                    <input type="color" id="highlight-color-picker" value="#fef08a" class="w-4 h-4 rounded cursor-pointer border-0 p-0" />
                </label>
                <label class="flex items-center gap-1 cursor-pointer p-1 rounded hover:bg-gray-100 dark:hover:bg-gray-800" title="Warna Teks">
                    <span class="font-bold text-xs text-red-600">A</span>
                    <input type="color" id="text-color-picker" value="#111827" class="w-4 h-4 rounded cursor-pointer border-0 p-0" />
                </label>
        </div>
        <span class="group-name">Huruf</span>
    </div>
    <div class="office-group para-tools">
        <div class="office-row">
                <button data-cmd="insertUnorderedList" class="p-1.5 text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800 rounded transition" title="Daftar Poin (Bullets)">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h.01M4 12h.01M4 18h.01M8 6h12M8 12h12M8 18h12"></path></svg>
                </button>
                <button data-cmd="insertOrderedList" class="p-1.5 text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800 rounded transition" title="Daftar Bernomor (Numbered List)">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 6h13M7 12h13M7 18h13M3 6h.01M3 12h.01M3 18h.01"></path></svg>
                </button>
                <button id="btn-checklist" data-cmd="insertChecklist" class="p-1.5 text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800 rounded transition" title="Daftar Centang / Tugas (Checklist)">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                </button>
                <button data-cmd="outdent" class="p-1.5 text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800 rounded transition" title="Kurangi Indentasi">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 19l-7-7 7-7m8 14l-7-7 7-7"></path></svg>
                </button>
                <button data-cmd="indent" class="p-1.5 text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800 rounded transition" title="Tambah Indentasi Paragraf">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 5l7 7-7 7M5 5l7 7-7 7"></path></svg>
                </button>

                <!-- Sort Paragraphs (Microsoft Word A-Z) -->
                <button type="button" id="btn-sort-paragraphs-modal" class="p-1.5 text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800 rounded transition font-bold text-[11px] flex items-center" title="Urutkan Paragraf Alfabetis (A-Z)">
                    <span>A↓Z</span>
                </button>

                <!-- Show/Hide Formatting Marks (Microsoft Word Pilcrow ¶) -->
                <button type="button" id="btn-toggle-formatting-marks" class="p-1.5 text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800 rounded transition font-serif font-black text-xs leading-none" title="Tampilkan/Sembunyikan Tanda Pemformatan (¶ Pilcrow - Format Paragraf Word)">
                    ¶
                </button>
        </div>
        <div class="office-row">
                <button data-align="left" class="p-1.5 text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800 rounded transition" title="Rata Kiri">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h10M4 18h14"></path></svg>
                </button>
                <button data-align="center" class="p-1.5 text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800 rounded transition" title="Rata Tengah (Judul/Bab)">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M7 12h10M5 18h14"></path></svg>
                </button>
                <button data-align="right" class="p-1.5 text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800 rounded transition" title="Rata Kanan">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M10 12h10M6 18h14"></path></svg>
                </button>
                <button data-align="justify" class="p-1.5 text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800 rounded transition bg-gray-100 dark:bg-gray-800" title="Rata Kiri-Kanan / Justify (Standar Skripsi)">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path></svg>
                </button>
                <!-- Microsoft Word Style Line & Paragraph Spacing Dropdown -->
                <div class="relative inline-block" id="line-spacing-dropdown-wrapper">
                    <button id="btn-line-spacing-dropdown" type="button" class="p-1.5 text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800 rounded flex items-center gap-0.5 transition cursor-pointer" title="Spasi Baris dan Paragraf (Microsoft Word)">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16M7 4v16m0-16l-2 2m2-2l2 2m-2 16l-2-2m2 2l2-2" />
                        </svg>
                        <svg class="w-2.5 h-2.5 opacity-60" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                    </button>
                    <div id="line-spacing-dropdown-menu" class="hidden absolute left-0 mt-1 w-56 bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded-lg shadow-xl z-50 py-1 text-xs text-gray-800 dark:text-gray-200">
                        <button type="button" data-spacing-val="1.0" class="spacing-option-item w-full px-3 py-1.5 text-left hover:bg-indigo-50 dark:hover:bg-gray-800 flex items-center justify-between">
                            <span>1.0 (Tunggal)</span>
                            <span class="text-[10px] text-gray-400">Single</span>
                        </button>
                        <button type="button" data-spacing-val="1.15" class="spacing-option-item w-full px-3 py-1.5 text-left hover:bg-indigo-50 dark:hover:bg-gray-800 flex items-center justify-between">
                            <span>1.15</span>
                        </button>
                        <button type="button" data-spacing-val="1.5" class="spacing-option-item w-full px-3 py-1.5 text-left hover:bg-indigo-50 dark:hover:bg-gray-800 flex items-center justify-between font-semibold text-indigo-600 dark:text-indigo-400">
                            <span>1.5 (Standar Skripsi)</span>
                            <span class="text-[10px]">1.5 Lines</span>
                        </button>
                        <button type="button" data-spacing-val="2.0" class="spacing-option-item w-full px-3 py-1.5 text-left hover:bg-indigo-50 dark:hover:bg-gray-800 flex items-center justify-between">
                            <span>2.0 (Ganda)</span>
                            <span class="text-[10px] text-gray-400">Double</span>
                        </button>
                        <button type="button" data-spacing-val="2.5" class="spacing-option-item w-full px-3 py-1.5 text-left hover:bg-indigo-50 dark:hover:bg-gray-800 flex items-center justify-between">
                            <span>2.5</span>
                        </button>
                        <button type="button" data-spacing-val="3.0" class="spacing-option-item w-full px-3 py-1.5 text-left hover:bg-indigo-50 dark:hover:bg-gray-800 flex items-center justify-between">
                            <span>3.0</span>
                        </button>
                        <div class="border-t border-gray-100 dark:border-gray-800 my-1"></div>
                        <button type="button" data-action="add-space-before" class="w-full px-3 py-1.5 text-left hover:bg-indigo-50 dark:hover:bg-gray-800 flex items-center gap-2">
                            <span><i class="fa-solid fa-plus mr-1"></i> Tambah Spasi Sebelum Paragraf</span>
                        </button>
                        <button type="button" data-action="remove-space-before" class="w-full px-3 py-1.5 text-left hover:bg-indigo-50 dark:hover:bg-gray-800 flex items-center gap-2 text-gray-500">
                            <span><i class="fa-solid fa-minus mr-1"></i> Hapus Spasi Sebelum Paragraf</span>
                        </button>
                        <button type="button" data-action="add-space-after" class="w-full px-3 py-1.5 text-left hover:bg-indigo-50 dark:hover:bg-gray-800 flex items-center gap-2">
                            <span><i class="fa-solid fa-plus mr-1"></i> Tambah Spasi Sesudah Paragraf</span>
                        </button>
                        <button type="button" data-action="remove-space-after" class="w-full px-3 py-1.5 text-left hover:bg-indigo-50 dark:hover:bg-gray-800 flex items-center gap-2 text-gray-500">
                            <span><i class="fa-solid fa-minus mr-1"></i> Hapus Spasi Sesudah Paragraf</span>
                        </button>
                        <div class="border-t border-gray-100 dark:border-gray-800 my-1"></div>
                        <button type="button" data-action="open-paragraph-modal" class="w-full px-3 py-1.5 text-left hover:bg-indigo-50 dark:hover:bg-gray-800 font-medium text-indigo-600 dark:text-indigo-400 flex items-center justify-between">
                            <span>Opsi Spasi Baris...</span>
                            <span>↘</span>
                        </button>
                    </div>
                </div>
                <!-- Paragraph Shading (Microsoft Word Paint Bucket) -->
                <div class="relative inline-block" id="paragraph-shading-wrapper">
                    <button id="btn-paragraph-shading-dropdown" type="button" class="p-1.5 text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800 rounded transition flex items-center gap-0.5" title="Warna Latar Paragraf (Paragraph Shading)">
                        <svg class="w-4 h-4 text-amber-600" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M16.56 8.94L7.62 0 6.21 1.41l2.38 2.38-5.15 5.15c-.59.59-.59 1.54 0 2.12l5.5 5.5c.29.29.68.44 1.06.44s.77-.15 1.06-.44l5.5-5.5c.59-.58.59-1.53 0-2.12zM5.21 10L10 5.21 14.79 10H5.21zM19 11.5s-2 2.17-2 3.5c0 1.1.9 2 2 2s2-.9 2-2c0-1.33-2-3.5-2-3.5z"/>
                        </svg>
                        <svg class="w-2.5 h-2.5 opacity-60" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                    </button>
                    <div id="paragraph-shading-dropdown-menu" class="hidden absolute left-0 mt-1 w-48 bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded-lg shadow-xl z-50 p-2 text-xs space-y-2">
                        <div class="text-[10px] font-bold text-gray-400 uppercase">Warna Latar Paragraf</div>
                        <div class="grid grid-cols-4 gap-1.5">
                            <button type="button" data-para-shading="#fef08a" class="w-full h-6 rounded border border-amber-300 bg-[#fef08a]" title="Kuning Sorotan"></button>
                            <button type="button" data-para-shading="#fef9c3" class="w-full h-6 rounded border border-amber-200 bg-[#fef9c3]" title="Kuning Muda"></button>
                            <button type="button" data-para-shading="#e0f2fe" class="w-full h-6 rounded border border-sky-300 bg-[#e0f2fe]" title="Biru Lembut"></button>
                            <button type="button" data-para-shading="#dcfce7" class="w-full h-6 rounded border border-emerald-300 bg-[#dcfce7]" title="Hijau Muda"></button>
                            <button type="button" data-para-shading="#f3e8ff" class="w-full h-6 rounded border border-purple-300 bg-[#f3e8ff]" title="Lavender"></button>
                            <button type="button" data-para-shading="#ffe4e6" class="w-full h-6 rounded border border-rose-300 bg-[#ffe4e6]" title="Merah Muda"></button>
                            <button type="button" data-para-shading="#f3f4f6" class="w-full h-6 rounded border border-gray-300 bg-[#f3f4f6]" title="Abu-abu Lembut"></button>
                            <button type="button" data-para-shading="#e5e7eb" class="w-full h-6 rounded border border-gray-400 bg-[#e5e7eb]" title="Abu-abu"></button>
                        </div>
                        <div class="border-t border-gray-100 dark:border-gray-800 pt-1 flex items-center justify-between">
                            <span class="text-[11px] text-gray-500">Kustom:</span>
                            <input type="color" id="input-custom-para-shading" value="#fef9c3" class="w-6 h-6 p-0 border border-gray-300 dark:border-gray-700 rounded cursor-pointer" />
                        </div>
                        <button type="button" data-para-shading="none" class="w-full py-1 text-center bg-gray-100 dark:bg-gray-800 hover:bg-gray-200 dark:hover:bg-gray-700 rounded text-[11px] font-semibold text-gray-700 dark:text-gray-300">
                            Tanpa Latar (No Color)
                        </button>
                    </div>
                </div>

                <!-- Paragraph Borders (Microsoft Word Paragraph Borders Menu) -->
                <div class="relative inline-block" id="paragraph-borders-wrapper">
                    <button id="btn-paragraph-borders-dropdown" type="button" class="p-1.5 text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800 rounded transition flex items-center gap-0.5" title="Batas Garis Paragraf (Paragraph Borders)">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor"><rect x="3" y="3" width="18" height="18" rx="1" stroke-width="2"/><line x1="3" y1="12" x2="21" y2="12" stroke-width="1.5" stroke-dasharray="2 2"/><line x1="12" y1="3" x2="12" y2="21" stroke-width="1.5" stroke-dasharray="2 2"/></svg>
                        <svg class="w-2.5 h-2.5 opacity-60" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                    </button>
                    <div id="paragraph-borders-dropdown-menu" class="hidden absolute left-0 mt-1 w-48 bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded-lg shadow-xl z-50 py-1 text-xs text-gray-800 dark:text-gray-200">
                        <button type="button" data-para-border="bottom" class="w-full px-3 py-1.5 text-left hover:bg-indigo-50 dark:hover:bg-gray-800 flex items-center gap-2">
                            <span>_</span> Batas Bawah (Bottom Border)
                        </button>
                        <button type="button" data-para-border="top" class="w-full px-3 py-1.5 text-left hover:bg-indigo-50 dark:hover:bg-gray-800 flex items-center gap-2">
                            <span>‾</span> Batas Atas (Top Border)
                        </button>
                        <button type="button" data-para-border="left" class="w-full px-3 py-1.5 text-left hover:bg-indigo-50 dark:hover:bg-gray-800 flex items-center gap-2 font-medium text-indigo-600">
                            <span>|</span> Batas Kiri (Left / Quote Bar)
                        </button>
                        <button type="button" data-para-border="right" class="w-full px-3 py-1.5 text-left hover:bg-indigo-50 dark:hover:bg-gray-800 flex items-center gap-2">
                            <span>|</span> Batas Kanan (Right Border)
                        </button>
                        <button type="button" data-para-border="box" class="w-full px-3 py-1.5 text-left hover:bg-indigo-50 dark:hover:bg-gray-800 flex items-center gap-2">
                            <span>□</span> Kotak Paragraf (Outside Borders)
                        </button>
                        <div class="border-t border-gray-100 dark:border-gray-800 my-1"></div>
                        <button type="button" data-para-border="none" class="w-full px-3 py-1.5 text-left hover:bg-red-50 dark:hover:bg-red-950/40 text-red-600 flex items-center gap-2">
                            <span><i class="fa-solid fa-xmark mr-1"></i></span> Tanpa Batas (No Border)
                        </button>
                    </div>
                </div>
        </div>
        <span class="group-name">Paragraf</span>
                <button id="btn-open-paragraph-modal" data-action="open-paragraph-modal" class="p-1 text-gray-400 hover:text-indigo-600 dark:hover:text-indigo-400 hover:bg-gray-100 dark:hover:bg-gray-800 rounded transition ml-0.5" title="Kotak Dialog Format Paragraf (Microsoft Word Paragraph Options)">
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path></svg>
                </button>
    </div>
    <div class="office-group style-tools">
        <div class="office-styles">
            <button class="quick-style-btn" data-quick-style="figcaption">Keterangan</button>
            <button class="quick-style-btn" data-quick-style="h1">Judul 1</button>
            <button class="quick-style-btn" data-quick-style="h2">Judul 2</button>
            <button class="quick-style-btn" data-quick-style="h3">Judul 3</button>
            <button data-cmd="insertUnorderedList">Daftar</button>
            <button class="quick-style-btn" data-quick-style="p" aria-pressed="true">Normal</button>
            <button class="quick-style-btn" data-quick-style="blockquote">Rujukan</button>
            <button data-cmd="bold"><strong>Tebal</strong></button>
            <button id="office-more" title="Gaya lainnya" aria-label="Gaya lainnya"><span class="caret"></span></button>
        </div>
        <span class="group-name">Gaya</span>
    </div>
    <div class="office-group editing-tools">
        <button data-action="find-replace"><i class="fa-solid fa-magnifying-glass"></i>Cari<span class="caret"></span></button>
        <button data-action="find-replace"><i class="fa-solid fa-arrow-right-arrow-left"></i>Ganti</button>
        <button id="office-select"><i class="fa-solid fa-arrow-pointer"></i>Pilih<span class="caret"></span></button>
        <span class="group-name">Penyuntingan</span>
    </div>
    <div class="office-group addon-tools">
        <button id="office-addins" title="Asisten AI Xishie Studio"><span class="office-grid"></span>Asisten</button>
        <span class="group-name">Asisten</span>
    </div>
    <button class="office-collapse" title="Ciutkan pita" aria-label="Ciutkan pita"><span class="caret"></span></button>
</div>
