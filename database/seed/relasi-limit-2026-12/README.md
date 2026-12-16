# Relasi `limit_of` bersumber (2026-12-16)

Kandidat relasi untuk jalur impor F-16 (usulan + tinjauan). Tujuannya menaikkan indikator **keterhubungan** pada
kelengkapan kurasi (docs/06 P5): teori T yang terserap lewat `limit_of` dibagi |T|. **Bukan** isi awal: jangan dipakai
dengan `unifisika:seed-import`.

| Berkas | Isi |
|---|---|
| `relasi.import.json` | 49 relasi `limit_of`, tanpa teori baru. Lolos `ImportValidator` dengan rujukan ke teori yang sudah ada (dijaga `tests/Feature/RelasiLimitImportFileTest.php`) |

## Cara menyusun
1. Paragraf pembuka artikel Wikipedia bahasa Inggris untuk 411 teori di graf diambil lewat Action API (`extracts`,
   `exintro`) pada 2026-12-16. Teori dari isi awal yang bernama Indonesia dipetakan ke judul artikel padanannya
   (misalnya `rk` → *Special relativity*, `qed` → *Quantum electrodynamics*).
2. Kalimat yang memuat penanda hubungan (*special case*, *limit*, *approximation*, *derived*, *reduces to*,
   *generalization*, *extension*, *low-energy*, *effective theory*, dan sejenisnya) **dan** menyebut nama teori lain di
   graf dijadikan kandidat: 209 kandidat dari 109 artikel.
3. Setiap kandidat dibaca kurator (AI). Yang diterima hanya yang kalimatnya sendiri menyatakan bahwa satu teori adalah
   limit, hampiran, kasus khusus, turunan, atau bagian yang termuat dari teori lain. Arah mengikuti docs/04: `from`
   memuat `to` sebagai limit, atau `to` dapat diturunkan dari `from`.

Yang **ditolak**: kemunculan bersama nama tanpa klaim limit; hubungan kesetaraan rumusan (mekanika Hamilton sebagai
rumusan ulang mekanika Lagrange); "perluasan" antar-tafsir kuantum (*many-minds* atas *many-worlds*, *consistent histories*
atas Kopenhagen); upaya yang belum berhasil (*composite gravity* "attempted to derive"); program riset (*quantum
thermodynamics* "addresses the emergence of"); hubungan *is-a* yang lebih cocok sebagai `inherits` (*Liouville field
theory* adalah CFT dua dimensi); dan 7 pasangan yang sudah punya `limit_of`.

## Tiap baris
- `basis` = `author_claim`, dasar terendah. Docs/07 aturan #2 hanya mengizinkan `independent`/`experimental` bila relasi
  itu punya klaim `verified`.
- `quote` adalah kalimat sumber apa adanya (kutipan pendek), `source_url` artikel tempat kalimat itu, `source_revision`
  nomor revisi yang dibaca. `label` adalah ringkasan kurator; `label.id` adalah draf terjemahan AI.
- Empat pasangan sudah punya tepi `inherits` (supersymmetry → N = 1 SYM, Yang–Mills → Yang–Mills 2D, FLRW → Milne,
  `planck` → hukum Planck). `limit_of` ditambahkan di sampingnya; kunci unik relasi adalah (from, to, type).
- Dua baris memetakan "type IIA/IIB string theory" di kalimat sumber ke `type-ii-string-theory`, karena graf belum
  memisahkan keduanya. Tercatat di `curation.note`.

## Dampak bila semua diterima
Keterhubungan naik dari 17 menjadi **38 dari 229** teori T (7,4% → 16,6%). Ambangnya 90% [ASUMSI docs/06 P5].

Yang perlu ditimbang peninjau:
- Lima teori T terserap **hanya** lewat teori spekulatif: `quantum-chromodynamics` (lewat *chiral color*),
  `quantum-mechanics` (lewat *causal fermion systems*), `wess-zumino-model` dan `n-1-supersymmetric-yang-mills-theory`
  (lewat `supersymmetry`), dan `standar` (lewat empat perluasan BSM). Rumus keterhubungan menghitungnya, karena
  `from` tidak disyaratkan mapan, tetapi maknanya "diklaim terkandung dalam kandidat", bukan "diturunkan dari teori mapan".
- Ambang 90% kemungkinan tidak tercapai lewat relasi bersumber saja. Sebagian besar teori T adalah model di dalam
  kerangka (misalnya model Hubbard, model Ising, teori BCS) yang terhubung lewat `inherits` (451 tepi), bukan `limit_of`,
  dan rumus hanya menghitung `limit_of` atau `is_framework_root`. Menandai kerangka akar dan meninjau ambang adalah
  keputusan pemilik.

## Cek cepat
```
php artisan test --filter=RelasiLimitImportFileTest
```
