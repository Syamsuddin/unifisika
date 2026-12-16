# CLAUDE.md

File ini selalu aktif. Untuk hal di luar ini → buka INDEX.md.

## Proyek
UNIFISIKA — Atlas teori fisika dan ukuran jaraknya menuju Theory of Everything. Sistem informasi teori fisika: satu graf pengetahuan bersumber, sepuluh view, lima alat analisis, dan Indeks ToE (rumus: docs/06 P5). Detail: docs/00_EXECUTIVE_SUMMARY.md. Scope: docs/02_SCOPE.md.

## Prinsip kerja agen (non-negotiable)
1. Friksi sebanding irreversibilitas.
2. Lapisan deterministik (validasi, constraint, tes) di bawah penalaran.
3. Human-in-the-loop untuk high-stakes (migrasi DB, hapus data, keamanan, rilis).
4. Jangan refactor keputusan yang disengaja diam-diam.
5. Hormati scope (docs/02). Out-of-scope → berhenti & tanya.

## Stack  (sumber: docs/09)
Laravel + MySQL 8 + Vue 3 via Inertia + Pinia + Cytoscape.js + D3 + KaTeX; tes Pest. — Terlarang: jQuery, Tailwind, pustaka komponen UI, database graf, SPA terpisah, API tulis publik, tabel terjemahan.

## Struktur & konvensi  (sumber: docs/12)
- Controller tipis; logika di `app/Services/`; setiap tulis entitas graf lewat Service (menulis `claims` + `revisions`).
- Kolom dwibahasa `json {id,en}` dengan cast `Translatable`; tampil lewat `t()`.
- Satu salinan graf di klien: `resources/js/stores/graph.js` dari `/graf.json`.
- Skema hanya di docs/07; rute hanya di docs/08 (Peta Rute).

## Perintah penting  (sumber: docs/11)
`php artisan test` · `php artisan migrate` ⚠️ · `npm run dev` · `php artisan queue:work --tries=1` · `bash scripts/validate.sh`

## Guardrail inti  (penuh: docs/20, 21, 22)
- Menu, halaman, rute, dan tabel di luar Peta Rancangan dilarang ditambah tanpa persetujuan pengguna (Mode Pembaruan).
- JANGAN izinkan `verified` tanpa sumber; JANGAN sembunyikan tanda `unverified`.
- JANGAN mengarang isi fisika (tahun, nama, angka, rumus) di kode, seeder, atau tes.
- JANGAN biarkan LLM menulis entitas langsung, menghasilkan SQL, atau menjawab bebas.
- JANGAN commit ke `main`, menaruh rahasia di repo, atau melonggarkan tes.
- API `/api/v1` hanya baca; setiap respons membawa `review_status` dan sumber.
- Dokumen ≠ kode → berhenti, laporkan, minta keputusan.

## Antarmuka  (sumber: docs/26_UI_CONVENTIONS.md)
Jangkar: gaya Jenkins (Georgia untuk nama + huruf sistem, topbar arang, footer biru, tombol warna lembut, warna per kategori). Larangan: nilai di luar `resources/css/tokens.css`; pustaka UI; halaman tanpa empat state.

## Alur per-task  (penuh: docs/17, 19)
Baca INDEX.md → muat dokumen relevan → konfirmasi scope → vertical slice → tes (docs/13) → DoD (docs/24).

## Definisi selesai (ringkas; penuh: docs/24)
Kriteria terima docs/23 terpenuhi, tes hijau, dua bahasa, klaim+revisi tercatat, tidak melampaui Peta Rancangan.

## Untuk apa pun di luar ini → INDEX.md
