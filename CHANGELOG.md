# Changelog

Semua perubahan penting pada UNIFISIKA dicatat di sini. Format mengikuti [Keep a Changelog](https://keepachangelog.com/id-ID/1.1.0/); versi mengikuti [Semantic Versioning](https://semver.org/lang/id/). Selama `0.x`, rilis minor menandai slice roadmap yang selesai (docs/03_ROADMAP.md) dan belum menjanjikan kompatibilitas.

## [Unreleased]

### Ditambahkan
- **F-01 (bagian 1) Skema inti + seed import**: 13 tabel docs/07 (`branches`, `theories`, `equations`, `experiments`, `experiment_theory`, `open_problems`, `problem_theory`, `variables`, `theory_variable`, `relations`, `sources`, `claims`, `revisions`) beserta modelnya; CHECK `from≠to` pada `relations`.
- Perintah `unifisika:seed-import <berkas>`: memuat isi awal ke basis data graf kosong dan menolak bila tidak kosong (docs/22); tiap entitas ditulis bersama satu klaim `origin=ai`, `unverified` dan satu revisi pembuatan. Hasil seed: 62 teori, 23 eksperimen, 2 masalah terbuka, 80 variabel, 99 relasi, 31 + 4 tepi pivot, 243 pemakaian variabel pada teori, 56 rumus.
- `ImportValidator` untuk payload `unifisika.import.v1`: galat per baris (`tabel[i].kolom: pesan`), aturan integritas docs/07 #3, #4, #7, rujukan slug, dan baris ganda.
- `BranchSeeder`: 13 rumpun dengan bobot docs/07; nama `id` diturunkan dari slug (keputusan pemilik), tidak menimpa hasil kurasi.

### Diubah
- docs/07: `variables.slug` memakai kolasi `utf8mb4_bin` (peka huruf besar-kecil) karena seed memakai 10 pasang slug seperti `G`/`g` untuk variabel yang berbeda.
- Lisensi di `composer.json` diganti dari `MIT` (bawaan Laravel) ke `GPL-3.0-only`, sesuai berkas `LICENSE`.
- `docs/_TOKEN_LEDGER.json` tidak lagi di-track git karena memuat path absolut mesin lokal (metering token per mesin); `.gitignore` diperluas untuk berkas macOS, Windows/Linux, editor, dan alat lokal (`graphify-out/`, `.claude/settings.local.json`).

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

[Unreleased]: https://github.com/Syamsuddin/unifisika/compare/v0.1.0...HEAD
[0.1.0]: https://github.com/Syamsuddin/unifisika/releases/tag/v0.1.0
