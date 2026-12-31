# Sahabat Penelitian

Ruang kerja penulisan ilmiah untuk peneliti Indonesia. Di beranda, tunjukkan hubungan klaim dengan kutipan. Di panel, dahulukan naskah yang bisa dilanjutkan. Di editor, utamakan halaman dan pertahankan letak alat.

## Sistem visual

Sumber token ada di `resources/css/tokens.css`. Komposisi acuan 85% netral, 12% hijau, 3% aksen. Gunakan jarak, ukuran huruf dan garis pemisah agar urutan baca tetap jelas dalam skala abu-abu.

| Peran | Terang | Gelap |
| --- | --- | --- |
| Halaman | #FAF9F6 | #14181F |
| Lembar antarmuka | #FFFFFF | #1C222B |
| Navigasi dan bidang sekunder | #F1EFEA | #10141A |
| Garis pemisah | #E2DFD7 | #2A3240 |
| Teks | #1B2430 | #E8EAED |
| Metadata | #52606D | #A3B0BE |
| Tautan, fokus, tindakan utama | #1F4E46 | #76C7B3 |
| Teks tombol utama | #FFFFFF | #111A18 |
| Anotasi, perubahan, kesalahan | #9E3B24 | #E8A27A |

Gunakan Source Serif 4 untuk judul beranda dan contoh bacaan. Instrument Sans untuk navigasi, panel dan ribbon. IBM Plex Mono untuk kode, pengenal, URL teknis dan prompt. Times New Roman 12 pt tetap menjadi bawaan naskah. Pilihan font penulis dan hasil cetak bebas dari tema antarmuka.

## Tata letak dan perilaku

- Judul dan daftar rata kiri. Satu tindakan utama per kelompok. Pisahkan bagian dengan ruang kosong dan garis 1 px. Radius kontrol 6 px, panel 10 px dan dialog 14 px. Bayangan lembut hanya pada kertas A4, menu dan dialog.
- Beranda menampilkan dua klaim yang dapat dipilih, kutipan asli dan tautan untuk memeriksa sumber. Bedakan contoh dari data pengguna. Skor kesiapan adalah simulasi daftar periksa.
- Dashboard memakai waktu pembaruan terakhir dan aktivitas tersimpan. Tampilkan keadaan kosong saat belum ada data. AI Studio memisahkan status pengaktifan dari hasil uji koneksi.
- Pertahankan ikon buku, susunan ribbon, penggaris, kertas A4 putih dan meja abu-abu netral di editor. Aksen menunjukkan pilihan dan fokus.
- Aksi baris tetap tersedia tanpa hover. Target sentuh minimal 44 px. Daftar beralih ke baris bertumpuk saat ruang sempit. Dialog mendukung Escape dan mengembalikan fokus. Gunakan label teks pada setiap status.
- Periksa kedua tema pada 390 dan 1280 px, lebar minimum 320 px, penggunaan keyboard, serta alur simpan dan buka kembali.
