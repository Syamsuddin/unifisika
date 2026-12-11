# Teori fisika dari Wikipedia (2026-12)

Kandidat isi graf untuk jalur impor F-16 (usulan + tinjauan). **Bukan** isi awal: jangan dipakai dengan
`unifisika:seed-import` (perintah itu juga menolak basis data yang sudah berisi).

| Berkas | Isi |
|---|---|
| `teori.import.json` | 363 teori, format `unifisika.import.v1`, lolos `ImportValidator` (dijaga `tests/Feature/WikipediaImportFileTest.php`) |
| `teori-perlu-kurasi.import.json` | 17 teori tanpa ringkasan bersumber; ditolak validator sampai `summary` diisi, lalu pindahkan ke `teori.import.json` |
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

## Cek cepat
```
php artisan test --filter=WikipediaImportFileTest
```
