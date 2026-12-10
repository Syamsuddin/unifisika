# 23 — ACCEPTANCE_CRITERIA

Fitur: docs/01_PRD.md. DoD universal: docs/24_DEFINITION_OF_DONE.md. Kriteria antarmuka umum (berlaku semua fitur ber-UI, pola milik docs/26_UI_CONVENTIONS.md): empat state tampil · layak di 768 px dan tanpa gulir samping di 360 px · terang dan gelap terbaca · semua teks dari berkas i18n dua bahasa · aksi destruktif meminta konfirmasi.

Blok verifikasi: perintah di docs/11_COMMANDS.md. "Lulus" = keluar 0 dan semua asersi hijau. Fitur bertanda — diverifikasi manual sesuai butirnya.

Arsip: fitur yang sudah diterima dipindah ke `docs/_archive/23-<kode>.md`.

## Fase 1

Semua fitur fase 1 sudah diterima dan diarsipkan (`docs/_archive/23-F-*.md`).

## Fase 2

Semua fitur fase 2 sudah diterima dan diarsipkan (`docs/_archive/23-F-0*.md`).

## Fase 3

Semua fitur fase 3 sudah diterima dan diarsipkan (`docs/_archive/23-F-10.md`, `docs/_archive/23-F-11.md`, `docs/_archive/23-F-12.md`, `docs/_archive/23-F-13.md`, `docs/_archive/23-F-22.md`, `docs/_archive/23-F-14.md`, `docs/_archive/23-F-23.md`, `docs/_archive/23-F-24.md`, `docs/_archive/23-F-25.md`).

## Fase 4

### F-17 — Usulan pengguna dan tinjauan
- [ ] Usulan pengguna masuk `pending`; kurator melihat banding before/after
- [ ] Sahkan menulis entitas + claim + revision dan membuang cache graf
- [ ] Pengusul = peninjau (non-admin) → 403; tolak tanpa catatan → 422
- [ ] Sebelum email diverifikasi, `/akun/usulan/buat` dan `POST /akun/usulan` menolak (pindahan dari F-19, docs/_archive/23-F-19.md)
- Verifikasi: `php artisan test --filter=ReviewTest`

### F-16 — Impor dan ekspor JSON
- [ ] Pratinjau melaporkan galat per baris tanpa menulis apa pun
- [ ] Konfirmasi membuat `intake_batches(type=json)` + `proposals`, tidak menulis entitas
- [ ] Ekspor menghasilkan berkas yang lulus pratinjau impor
- Verifikasi: `php artisan test --filter=ImportTest`

### F-15 — Pengisian AI lewat API
- [ ] Menjalankan batch membuat job; dengan `LLM_DRIVER=fake` menghasilkan `proposals` ber-`batch_id`
- [ ] Keluaran LLM tidak valid → batch `failed`, tanpa usulan rusak
- [ ] Halaman batch menampilkan status dan statistik
- Verifikasi: `php artisan test --filter=AiBatchTest`

### F-18 — Tanya graf
- [ ] Pertanyaan terpetakan → jawaban + simpul tersorot
- [ ] Intent `unknown` / hasil kosong → pesan baku, tanpa teks karangan
- [ ] Lebih dari 10 permintaan/menit → 429
- Verifikasi: `php artisan test --filter=AskTest`
