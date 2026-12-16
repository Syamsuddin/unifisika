# Teori fisika dari Wikipedia (2026-12)

Kandidat isi graf untuk jalur impor F-16 (usulan + tinjauan). **Bukan** isi awal: jangan dipakai dengan
`unifisika:seed-import` (perintah itu juga menolak basis data yang sudah berisi).

| Berkas | Isi |
|---|---|
| `teori.import.json` | 363 teori, format `unifisika.import.v1`, lolos `ImportValidator` (dijaga `tests/Feature/WikipediaImportFileTest.php`) |
| `teori-susulan.import.json` | 16 teori susulan dari 17 yang semula tanpa ringkasan bersumber (berkas `teori-perlu-kurasi.import.json`, kini dihapus). Lolos `ImportValidator`; lihat bagian "Susulan 2026-12-16" |
| `relasi.import.json` | 131 relasi antarteori dari pernyataan Wikidata (diambil 2026-12-11): P279/P31/P361/P527/P1269/P2579 → `inherits` (from = kerangka induk), P461 → `conflicts_with`; properti lain dilewati. Jenis relasi adalah pemetaan mekanis, wajib ditinjau. Sumber per baris di `source_url` |
| `teori-fisika.md` | Daftar baca-manusia 394 teori (termasuk 14 yang sudah ada di basis data), dengan tokoh, tahun, dan sumber |

## Asal data
- Diambil 2026-12-06 lewat MCP kitesurf dari [Outline of physics](https://en.wikipedia.org/wiki/Outline_of_physics),
  [Category:Theoretical physics](https://en.wikipedia.org/wiki/Category:Theoretical_physics) dan ±30 subkategorinya,
  [List of quantum field theories](https://en.wikipedia.org/wiki/List_of_quantum_field_theories), dan
  [Timeline of cosmological theories](https://en.wikipedia.org/wiki/Timeline_of_cosmological_theories).
- Pemilahan "teori" dari ±1.000 judul adalah penilaian kurator (AI); konsep, partikel, efek, eksperimen, buku, dan tokoh dibuang.
- Tokoh, tahun, label Indonesia, dan ringkasan berasal dari Wikidata item yang terikat ke artikel enwiki yang sama:
  `who` = P61/P170, `named_after` = P138 (bukan berarti penemu), `year_label` = P575/P571.
- 14 teori yang sudah ada persis di basis data dikeluarkan dari berkas impor; padanan yang hanya mirip dicatat di `similar_in_db`.

## Status kepercayaan (wajib dibaca peninjau)
Semua isi harus masuk sebagai klaim `origin=web`, `review_status=unverified`, dengan `source_url` baris itu sebagai sumber.
Per baris, kunci `curation` mencatat asal tiap kolom:
- `evidence_status` diturunkan dari kategori Wikipedia asal (Obsolete/Aether → `refuted`; Fringe, gravitasi kuantum, dawai,
  GUT, di luar Model Standar, supersimetri, alternatif RU → `speculative`; selain itu `established`).
- `category` ditebak dari rumpun.
- `name.id` / `summary.id` yang kosong di Wikidata diisi **draf terjemahan AI** dari teks en bersumber (304 nama, 335 ringkasan),
  tanpa menambah fakta; beberapa padanan istilah adalah usulan (mis. "Bola-bulu" untuk *fuzzball*).

Kunci tambahan (`who`, `named_after`, `source_url`, `wikidata`, `found_in`, `similar_in_db`, `curation`) tidak punya kolom di
docs/07: diabaikan validator, tetap utuh untuk kurasi. `people[]` dan `sources[]` sengaja kosong karena belum didukung jalur impor.

## Susulan 2026-12-16
`teori.import.json` sudah seluruhnya tayang di produksi (363 dari 363). Ke-17 baris tertunda tidak ditambahkan ke berkas itu
agar pratinjau impor tidak mengusulkan ulang 363 baris lama, yang bisa menimpa suntingan kurator. Baris yang sudah lengkap
dipisah ke `teori-susulan.import.json`, yang cukup diimpor sendiri.
- Ringkasan diambil 2026-12-16 lewat API Wikipedia (REST `page/summary`, dan Action API `parse` untuk bagian artikel).
  `summary.en` adalah parafrase pendek teks itu tanpa fakta tambahan. `summary.id` adalah draf terjemahan AI. Nomor revisi
  artikel tercatat di `curation.summary`.
- Tiga judul dialihkan Wikipedia ke halaman lain, sehingga `source_url` diganti ke halaman tujuan (`curation.source_url`):
  Hertz's principle of least curvature → bagian di *Gauss's principle of least constraint*; Non-equilibrium statistical
  mechanics → bagian di *Statistical mechanics*; Yukawa model → *Yukawa coupling*. Untuk dua yang berupa bagian artikel,
  `wikidata` dibiarkan kosong karena item Wikidata halaman tujuan adalah konsep lain.
- `local-quantum-field-theory` **dibuang**: judulnya dialihkan ke *Algebraic quantum field theory*, yang sudah ada di graf
  sebagai `algebraic-quantum-field-theory`.
- `who`, `named_after`, dan `year_label` hanya diisi bila teks Wikipedia yang sama menyebutnya (Lifshitz 1954,
  Fowler–Nordheim 1928, BFSS 1997, Sanders untuk BSTV, Yukawa sebagai nama). Asalnya dicatat di `curation`.
- `category` dan `evidence_status` tidak diubah dari panen 2026-12-06 dan tetap wajib ditinjau.

## Cek cepat
```
php artisan test --filter=WikipediaImportFileTest
```
