# Changelog

Semua perubahan penting pada UNIFISIKA dicatat di sini. Format mengikuti [Keep a Changelog](https://keepachangelog.com/id-ID/1.1.0/); versi mengikuti [Semantic Versioning](https://semver.org/lang/id/). Selama `0.x`, rilis minor menandai slice roadmap yang selesai (docs/03_ROADMAP.md) dan belum menjanjikan kompatibilitas.

## [Unreleased]

### Ditambahkan
- **Gambar teori** (Mode Pembaruan, keputusan pemilik 2026-12-17): kolom `theories.image_media_id` (FK `media` SET NULL, migrasi aditif). Admin memilih gambar di form teori dengan pratinjau dan kredit; kartu dan halaman teori menampilkan `TheoryFigure` (gambar + atribusi, lisensi, tautan sumber). Pasang/lepas gambar lewat `ReviewService` menulis revisi tanpa mengubah klaim isi; gambar tidak bisa dipasang lewat impor atau usulan. Hapus media melepas gambar teori dengan satu revisi per teori; daftar media menghitung teori pemakai. docs/07, docs/11, docs/26.
- Perintah `unifisika:theory-images` memasang gambar dari paket `gambar.json` dengan validasi unggah media yang sama (docs/21) dan tidak menimpa gambar yang sudah ada. Opsi `--timpa` (keputusan pemilik 2026-12-17) mengganti gambar terpasang hanya bila berasal dari paket (atribusi infografis UNIFISIKA atau URL sumber sama), melewati berkas yang isinya identik, tidak menyentuh gambar pilihan admin dari sumber lain, menulis satu revisi per penggantian, dan menghapus media lama yang tidak lagi dipakai. Paket `database/seed/gambar-teori-2026-12` untuk 503 teori produksi (data diambil lewat endpoint publik, 2026-12-17): 63 gambar utama Wikipedia berlisensi bebas dari Wikimedia Commons yang ditinjau visual satu per satu, dan 440 infografis dari data graf untuk teori tanpa gambar Commons yang cocok.
- 16 tes baru di `TheoryImageTest`.

### Diubah
- **Versi PHP minimum**: `^8.4.1` (sebelumnya `^8.3`), menyelaraskan blueprint dengan `composer.lock` yang memuat Symfony 8.2 (butuh PHP ≥ 8.4.1); produksi memakai php8.4-fpm (keputusan pemilik 2026-12-12). docs/09, docs/10, `composer.json`.
- **Domain produksi**: `unifisika.hsskab.id` di VPS IDCloudHost (keputusan pemilik 2026-12-12); docs/02, docs/10, dan `docs/_MANIFEST.json` menutup butir terbuka "Nama domain dan penyedia VPS".
- **Lisensi**: kode sumber (aplikasi dan paket `mcp/`) berpindah dari `GPL-3.0-only` ke `MIT` (keputusan pemilik 2026-12-12); `LICENSE`, `mcp/LICENSE`, `composer.json`, `mcp/package.json`, `CITATION.cff`, dan README diperbarui. Isi basis data sudah MIT sejak 2026-12-11 (`UNIFISIKA_DATA_LICENSE=MIT`, docs/02).

### Ditambahkan
- **Server MCP untuk ChatGPT** (Mode Pembaruan, keputusan pemilik 2026-12-17): alat `search` dan `fetch` berskema OpenAI di paket `mcp/` (stdio dan `https://unifisika.hsskab.id/mcp`) agar atlas bisa dipakai dari ChatGPT, termasuk Deep Research. `search` mengembalikan `{results:[{id,title,url}]}` dari daftar teori API v1; `fetch` mengembalikan teori dengan `text` = JSON API apa adanya. Pengecualian terbatas docs/20 #16; docs/02, 08, 13, 23; 12 tes baru di `mcp/test/chatgpt.test.js`.
- **F-16 `theory_person[]` di format impor** (Mode Pembaruan, keputusan pemilik 2026-12-16): tautan tokoh ke teori (`theory`, `person`, `role` DEFAULT `founder`, `sort_order`; kunci baris = PK teori+tokoh) bisa diimpor sebagai usulan `subject_type='theory_person'`. Sahkan menulis pivot tanpa klaim dan satu revisi tokoh yang merujuk usulan; tautan ke tokoh yang belum disahkan tertahan. Ekspor menyertakan tautan tokoh ke teori yang tidak terhapus dan tetap lulus pratinjau tanpa perubahan. Pratinjau impor kini juga menampilkan jumlah baris `people`. docs/07, arsip 23 F-16.
- Paket kurasi `database/seed/relasi-lengkap-2026-12`: 296 relasi antarteori, 6 tautan eksperimen–teori, dan 30 tautan masalah terbuka–teori bersumber kalimat Wikipedia, untuk jalur impor F-16 (teori tanpa relasi 74 → 4 bila semua disahkan). Susulan `susulan.import.json` (2026-12-17): relasi `conformal-gravity` → `conformal-supergravity` dan tautan masalah terbuka materi gelap, pengganti relasi keliru `quantum-field-theory` → `conformal-gravity` yang dihapus di produksi bersama lima relasi lain.
- Paket kurasi `database/seed/tokoh-wikidata-2026-12`: 421 tokoh dan 718 tautan tokoh–teori bersumber Wikidata + Wikipedia untuk 328 teori (`tokoh.import.json`).
- **F-04 Jelajah tokoh dan foto (bagian 2, tuntas)**: halaman Admin › Media (`/admin/media`) untuk mengunggah foto dengan lisensi, atribusi, dan URL sumber wajib (tanpa salah satunya → 422), daftar dengan pratinjau dan jumlah tokoh pemakai, serta hapus lewat dialog yang menyebut jumlah tokoh terdampak (docs/22). Unggahan mengikuti docs/21: hanya admin, jpeg/png/webp dibaca dari isi berkas (SVG tertolak), maks 2 MB, nama berkas acak di disk `public`.
- Form tokoh memuat pilihan foto dengan pratinjau `PersonAvatar` beserta kreditnya; `photo_media_id` ditulis lewat `ReviewService::savePerson` (klaim + revisi). `ReviewService::storeMedia` dan `deleteMedia`: hapus media melepas foto tokoh dengan satu revisi per tokoh sebelum berkas dibuang.
- 17 tes baru di `MediaTest`; suite 259 hijau.
- **F-05 Panel admin (bagian 2, tuntas)**: admin tokoh, variabel, dan eksperimen — daftar dengan cari dan halaman (saringan jenis untuk variabel, pilar untuk eksperimen), buat, ubah, hapus lewat dialog konfirmasi; 18 rute docs/08 dan menu Admin › Tokoh/Variabel/Eksperimen.
- Form eksperimen memuat tautan teori (`experiment_theory`: teori, hubungan, label dwibahasa) yang disimpan bersama eksperimen; teori terhapus yang masih tertaut tetap terbaca dengan penanda.
- `ReviewService::savePerson`, `saveVariable`, `saveExperiment`, `deleteEntity`: tiap tulis memperbarui klaim seluruh baris `origin=admin` dan menambah satu revisi; snapshot revisi kini ikut menyimpan pivot ke teori (`theory_person`, `theory_variable`, `experiment_theory`) agar hapus fisik bisa dipulihkan oleh "kembalikan revisi" (F-21).
- 54 tes baru di `AdminCrudTest` (akses 403 untuk 18 rute baru, CRUD ketiga entitas, `verified` tanpa sumber → 422); suite 227 hijau.

## [0.2.0] - 2026-12-05

Fase 1 berlanjut: graf inti bisa dijelajahi publik lewat kartu teori dan peta relasi (F-01, F-02), dan admin bisa mengelola teori langsung dari panel (F-05 bagian 1). Slice berikutnya: sisa panel admin (tokoh, variabel, eksperimen, sumber, riwayat).

### Ditambahkan
- **F-01 (bagian 1) Skema inti + seed import**: 13 tabel docs/07 (`branches`, `theories`, `equations`, `experiments`, `experiment_theory`, `open_problems`, `problem_theory`, `variables`, `theory_variable`, `relations`, `sources`, `claims`, `revisions`) beserta modelnya; CHECK `from≠to` pada `relations`.
- Perintah `unifisika:seed-import <berkas>`: memuat isi awal ke basis data graf kosong dan menolak bila tidak kosong (docs/22); tiap entitas ditulis bersama satu klaim `origin=ai`, `unverified` dan satu revisi pembuatan. Hasil seed: 62 teori, 23 eksperimen, 2 masalah terbuka, 80 variabel, 99 relasi, 31 + 4 tepi pivot, 243 pemakaian variabel pada teori, 56 rumus.
- `ImportValidator` untuk payload `unifisika.import.v1`: galat per baris (`tabel[i].kolom: pesan`), aturan integritas docs/07 #3, #4, #7, rujukan slug, dan baris ganda.
- `BranchSeeder`: 13 rumpun dengan bobot docs/07; nama `id` diturunkan dari slug (keputusan pemilik), tidak menimpa hasil kurasi.
- **F-01 (bagian 2) `/graf.json` + kartu teori**: `GraphService` membangun graf per locale (simpul `t:`/`e:`/`p:`, tepi relasi dan pivot, variabel, pemakaian, rumpun) dengan teks yang sudah jatuh ke `id` serta daftar `untranslated`; cache `graf:{locale}` dibuang `GraphCacheObserver` setelah commit tiap tulis entitas graf, atau lewat `php artisan unifisika:graph-flush`.
- `/teori/{slug}`: halaman kartu penuh (Inertia) sekaligus JSON bagian berat kartu (isi panjang, persamaan, sumber, status tinjauan per isian) untuk modal.
- Komponen `TheoryCard` (tujuh bagian docs/26, varian modal dan halaman, empat state), `Modal` (`<dialog>` bawaan), `Formula` (KaTeX; rumus yang tak terurai tampil apa adanya); store Pinia `stores/graph.js` sebagai satu-satunya salinan graf; modal kartu global di `AppShell` lewat `graph.openCard(slug)`, dimuat malas.
- **F-21 (butir 1)**: lencana status tinjauan per isian di kartu dan `review_status` per simpul, tepi relasi, dan variabel di graf; seed tampil `unverified`.
- Dependensi `pinia` 3 dan `katex` 0.19 (docs/09; disetujui pemilik). KaTeX 0.19 dipilih karena 0.16–0.18.1 terkena GHSA-238p-pmpm-9mq7.
- 13 tes baru (`GraphTest`, `ClaimTest`); suite 96 hijau.
- **F-02 Peta relasi** (`/peta`): kanvas Cytoscape dengan posisi preset `map_col`/`map_row`, gaya garis per tipe relasi dan pivot sesuai docs/26 (pola garis, bukan warna saja), sorot tetangga saat simpul diklik sekaligus membuka kartu teori, panel tepi berisi label dan variabel bersama, saringan rumpun/status bukti/pilar (OR dalam grup, AND antar grup), serta daftar simpul sebagai padanan aksesibel kanvas. Menu Jelajah › Peta relasi.
- Komponen `GraphCanvas` dan `FilterBar`; adaptor gambar `views/cytoscape.js`; dependensi `cytoscape` 3.35 (docs/09). F-01 butir 3–4 (klik simpul dari view, lencana di view) tuntas.
- **F-05 Panel admin (bagian 1)**: area `/admin` dengan sidebar; dasbor metrik docs/15 (simpul per rumpun, sebaran status tinjauan klaim per bahasa, indikator kelengkapan kurasi Indeks ToE; usulan pending, batch AI terakhir, dan syarat tercatat tampil "belum tersedia" sampai F-17/F-15/F-13).
- Admin teori: daftar dengan cari, saring rumpun, dan halaman; buat, ubah, dan hapus lunak; form bertab Isi, Relasi, Variabel, Persamaan, Rezim, Tokoh; tambah dan hapus relasi lewat rute sendiri. Admin pengguna: ubah peran lewat dialog konfirmasi.
- `ReviewService` sebagai satu titik tulis entitas graf: setiap tulis admin memperbarui klaim seluruh baris (`origin=admin`) dan menambah satu revisi berisi isi sebelum/sesudah termasuk isi tab, siap dipakai "kembalikan revisi" (F-21) dan jalur sahkan usulan (F-17).
- Tabel `people`, `theory_person`, `media`, `regimes` (docs/07) beserta modelnya, dibuat lebih awal untuk tab Tokoh dan Rezim (keputusan pemilik); unggah media tetap F-04, view rezim F-10.
- `ToeIndexService::completeness()` (empat indikator kelengkapan kurasi docs/06 P5) dan `GraphService::stats()`.
- Komponen `DataTable` (cari, saring, halaman; kartu bertumpuk di bawah 600 px), `ConfirmDialog`; `FormField` kini punya varian textarea dan dwibahasa (kolom ID/EN berdampingan).
- **F-21 (butir 2)**: klaim `verified` tanpa sumber ditolak 422, ditegakkan di FormRequest dan di `ReviewService`.
- Tes `AdminCrudTest` (akses per peran × rute, CRUD teori dan tab, aturan relasi, peran) dan tambahan `ClaimTest`; suite 155 hijau.

### Diubah
- docs/26: gaya tepi `involves`/`addresses` dan `enabled_by` ditetapkan (keputusan pemilik).
- docs/23: kriteria F-01 dan F-02 diarsipkan ke `docs/_archive/`; butir F-05 dan F-21 yang tuntas dicentang.
- docs/07: `variables.slug` memakai kolasi `utf8mb4_bin` (peka huruf besar-kecil) karena seed memakai 10 pasang slug seperti `G`/`g` untuk variabel yang berbeda.
- Lisensi di `composer.json` diganti dari `MIT` (bawaan Laravel) ke `GPL-3.0-only`, sesuai berkas `LICENSE`.
- `docs/_TOKEN_LEDGER.json` tidak lagi di-track git karena memuat path absolut mesin lokal (metering token per mesin); `.gitignore` diperluas untuk berkas macOS, Windows/Linux, editor, dan alat lokal (`graphify-out/`, `.claude/settings.local.json`).

### Keamanan
- Middleware `EnsureRole` (alias `role`) menegakkan peran di server untuk seluruh grup `/admin` (`auth` + `verified` + `role:admin`); kurator dan pengguna mendapat 403, tamu diarahkan ke halaman masuk.
- Admin tidak bisa mengubah perannya sendiri; perubahan peran dicatat ke log (`role_changed`, tanpa email) sesuai docs/15.
- Aturan integritas docs/07 #1–#3, #6, #7 ditegakkan di lapis Service, bukan hanya di validasi form.

### Catatan
- Migrasi `2026_12_05_200001_create_people_media_regimes_tables` perlu dijalankan di basis data yang sudah ada (`php artisan migrate`).
- Belum ada: CRUD tokoh, variabel, eksperimen; admin sumber; riwayat dan kembalikan revisi (F-05 bagian 2, F-21 butir 3).

## [0.1.0] - 2026-12-05

Slice pertama Fase 1: akun dan dwibahasa (F-19, F-20). Belum ada isi graf; slice berikutnya adalah skema inti dan seed import (F-01, F-21).

### Ditambahkan
- Blueprint VCBD (CLAUDE.md, INDEX.md, docs/00–26) sebagai sumber kebutuhan proyek.
- Kerangka Laravel 13 + Inertia 3 + Vue 3 + vue-i18n + Pest, tanpa Tailwind maupun pustaka komponen UI (docs/09).
- **F-19 Akun dan login**: daftar dengan email dan verifikasi email; masuk dan keluar; lupa dan reset sandi lewat tautan; masuk dengan Google (Socialite) yang membuat atau menautkan akun dan langsung terverifikasi; halaman profil (nama, bahasa).
- **F-20 Dwibahasa**: pengalih ID/EN di topbar; pilihan disimpan di sesi (pengunjung) atau `users.locale` (pengguna masuk); email dan pesan galat mengikuti bahasa penerima; cast `Translatable` untuk kolom `json {id,en}` dengan `t()` yang jatuh ke `id` dan tanda `fallback`.
- Skema `users` (dengan `role`, `locale`) dan `social_accounts` sesuai docs/07; seeder admin pertama dari `.env`.
- Token desain beku `resources/css/tokens.css` (terang/gelap), komponen AppShell, LocaleSwitch, FormField, Button, Badge, StateBlock, Toast; font Newsreader dan Inter di-host sendiri saat build.
- 42 tes (AuthTest, LocaleTest, TranslatableTest) pada MySQL.

### Diubah
- docs/08: peran baru `masuk` (`auth` tanpa `verified`) untuk rute verifikasi email dan `/keluar`, agar pengguna yang belum terverifikasi tetap bisa memverifikasi dan keluar.
- Kriteria terima F-19 dan F-20 diarsipkan ke `docs/_archive/`; dua butir lanjutan dipindah ke F-17 (usulan ditolak sebelum verifikasi) dan F-01 (lencana "belum diterjemahkan" pada isi).

### Keamanan
- Batas laju 5 permintaan/menit per IP pada `POST /masuk`, `/daftar`, `/sandi/lupa`.
- Pesan lupa sandi sama untuk email terdaftar maupun tidak (tanpa enumerasi akun).
- `role` dan `email_verified_at` tidak bisa diisi lewat mass assignment.
- Rute health `/up` bawaan Laravel dicabut karena di luar Peta Rute.

### Catatan
- Masuk dengan Google baru diuji dengan Socialite tiruan; kredensial Google belum dipasang.
- Belum ada rilis produksi; docs/25_RELEASE_CHECKLIST.md berlaku saat deploy pertama.

[Unreleased]: https://github.com/Syamsuddin/unifisika/compare/v0.2.0...HEAD
[0.2.0]: https://github.com/Syamsuddin/unifisika/compare/v0.1.0...v0.2.0
[0.1.0]: https://github.com/Syamsuddin/unifisika/releases/tag/v0.1.0
