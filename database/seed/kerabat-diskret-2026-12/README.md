# Lima kerabat ruang-waktu diskret (2026-12-12)

Paket kurasi untuk jalur impor F-16 (usulan + tinjauan). Isinya lima pendekatan yang memperlakukan ruang-waktu sebagai
struktur diskret atau emergen: automaton seluler kuantum (QCA) D'Ariano–Perinotti, quantum graphity, model Wolfram,
triangulasi dinamis kausal (CDT), dan himpunan kausal. **Bukan** isi awal: jangan dipakai dengan `unifisika:seed-import`.

| Berkas | Isi |
|---|---|
| `kerabat.import.json` | Format `unifisika.import.v1`: 5 teori (3 baru, 2 koreksi), 6 masalah terbuka, 1 variabel, 17 relasi, 19 tautan masalah–teori, 19 tautan teori–variabel. Lolos `ImportValidator` (dijaga `tests/Feature/KerabatImportFileTest.php`) |
| `persamaan.json` | 18 persamaan kunci (LaTeX, nama, catatan, letak di sumber). Format impor belum mendukung persamaan, jadi persamaan ini dimasukkan lewat form teori admin. Persamaan pertama tiap teori baru sudah ikut berkas impor sebagai `equation_text` |
| `sumber.json` | 23 sumber (makalah) untuk Admin > Sumber, masing-masing dengan arXiv, DOI, rujukan jurnal, dan keterangan seberapa jauh sumber itu dibaca |
| `tokoh.json` | 16 peran tokoh (founder/contributor) untuk form teori admin; format impor belum mendukung `people[]` |

## Hasil pratinjau terhadap basis data lokal (2026-12-12)
Tanpa galat. Rencana: buat 3 teori, 6 masalah, 1 variabel, 17 relasi, 19 tautan masalah–teori, 19 tautan
teori–variabel, dan 2 rezim (QCA dan himpunan kausal pada skala Planck). Untuk `causal-dynamical-triangulation` dan `causal-sets` yang diubah hanya `problem`, `idea`, `gap`, dan
`year_label`. Nama, ringkasan, kategori, dan status bukti keduanya disalin apa adanya dari basis data.

## Relasi
| Tipe | Isi |
|---|---|
| `limit_of` (9, semua `basis=author_claim`) | QCA → Dirac, Maxwell, relativitas khusus · CDT → alam semesta de Sitter · himpunan kausal → relativitas umum (aksi saja) · model Wolfram → relativitas umum, relativitas khusus, himpunan kausal · quantum graphity → teori gauge (U(1) emergen) |
| `conflicts_with` (4) | himpunan kausal ↔ CDT (dimensi spektral naik vs turun) · QCA ↔ himpunan kausal (Lorentz terdeformasi vs diskret tanpa pelanggaran Lorentz) · CDT ↔ gravitasi kuantum Euklides · quantum graphity ↔ gravitasi kuantum simpal |
| `inherits` / `math_prerequisite` (4) | jangkar bagi tiga teori baru: gravitasi kuantum → quantum graphity, model Wolfram; komputasi kuantum → QCA; teori grup → QCA (graf Cayley) |
| Variabel bersama | `dspec` (dimensi spektral, baru) menghubungkan CDT, himpunan kausal, dan Hořava–Lifshitz. `Lam` menghubungkan CDT, himpunan kausal, dan model Wolfram. `S`, `Rs`, `lP`, `H` juga dipakai bersama |

## Masalah terbuka baru
`lorentz-invariance-of-discrete-spacetime` · `emergence-of-continuum-spacetime` · `uv-fixed-point-of-lattice-quantum-gravity` ·
`quantum-dynamics-of-causal-sets` · `interactions-and-gravity-in-qca-field-theory` · `cosmological-constant-value`.
Kelima teori juga ditautkan ke masalah `qg` yang sudah ada (CDT, himpunan kausal, dan model Wolfram sebagai `addresses`,
dua lainnya sebagai `involves`).

## Status kepercayaan (wajib dibaca peninjau)
- Disusun kurator AI. Setiap isi fisika (rumus, angka, tahun, klaim) disalin dari sumber yang dibaca langsung pada
  2026-12-12 lewat ar5iv. Letaknya tercatat di `source_keys` dan `source_where` tiap baris, serta `source_key` dan
  `source_where` tiap persamaan.
- Dua sumber **tidak dibaca isinya**: `wolfram-2020` (hanya metadata arXiv) dan `blms-1987` (data bibliografi diambil dari
  daftar pustaka `surya-2019`). Tidak ada klaim yang bersandar hanya pada keduanya.
- Semua `basis` relasi `limit_of` adalah `author_claim`: belum ada yang dinaikkan ke `independent` atau `experimental`
  (docs/07 aturan #2 mewajibkan klaim `verified` untuk itu).
- Tiga penilaian kurator yang perlu diputuskan peninjau (tercatat di kunci `curation`):
  1. himpunan kausal `limit_of` relativitas umum. Yang terbukti baru limit aksinya, belum persamaan geraknya.
  2. QCA `conflicts_with` himpunan kausal. Pertentangan ini disimpulkan dari dua makalah terpisah; tidak ada sumber yang
     membandingkan keduanya secara langsung.
  3. quantum graphity `conflicts_with` gravitasi kuantum simpal. Ini perbedaan pendekatan menurut makalah sekerabat
     (`hamma-2010`), bukan pertentangan ramalan.
- Slug `quantum-cellular-automata`, nama ketiga teori baru, dan `is_candidate=true` untuknya mengikuti draf pemilik
  `Unifisika_Draf_Entri_Teori_Idris_dan_Kerabat.json`. CDT dan himpunan kausal tetap `is_candidate=false` seperti di
  basis data. Kartu skor S01–S13 untuk kandidat belum diisi.
- Rezim draf pemilik hanya diambil untuk QCA dan himpunan kausal, karena skala Planck keduanya didukung sumber yang
  dibaca. Rezim quantum graphity, model Wolfram, dan CDT di draf adalah perkiraan penyusun, jadi tidak dimasukkan.

Kunci tambahan (`source_url`, `source_keys`, `source_where`, `curation`) tidak punya kolom di docs/07. Validator
mengabaikannya, tetapi isinya tetap utuh untuk kurasi.

## Cek cepat
```
php artisan test --filter=KerabatImportFileTest
```
