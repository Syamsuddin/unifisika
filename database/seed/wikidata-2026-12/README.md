# Panen teori fisika dari Wikidata (2026-12-16)

Kandidat isi graf untuk jalur impor F-16 (usulan + tinjauan), pelengkap `../wikipedia-2026-12/`. **Bukan** isi awal:
jangan dipakai dengan `unifisika:seed-import`.

| Berkas | Isi |
|---|---|
| `teori.import.json` | 54 teori baru, format `unifisika.import.v1`, lolos `ImportValidator` (dijaga `tests/Feature/WikidataImportFileTest.php`) |

## Asal data
- Kueri SPARQL ke `query.wikidata.org` pada 2026-12-16 atas tiga kelas akar beserta seluruh subkelasnya (`wdt:P279*`,
  106 kelas): *physical theory* (Q9357058), *interpretation of quantum mechanics* (Q899137), dan *cosmological model*
  (Q3318059). Yang diambil: item yang `P31` atau `P279`-nya salah satu kelas itu, ditambah kelas itu sendiri, asalkan
  punya artikel Wikipedia bahasa Inggris. Hasilnya 315 item.
- Saringan:

| Tahap | Jumlah | Keterangan |
|---|---|---|
| Hasil kueri | 315 | |
| Sudah ada | −133 | QID atau judul Wikipedia sama dengan isi graf, `../wikipedia-2026-12/teori.import.json`, atau `teori-susulan.import.json` |
| Bukan teori | −115 | Penilaian kurator (AI): kelas *physical theory* di Wikidata juga berisi rumus, persamaan tunggal, efek, bilangan tak berdimensi, besaran, deret spektrum, benda langit, solusi atau metrik khusus, koordinat, dan kelas payung (mis. *field theory*, *non-standard cosmology*) |
| Duplikat terselubung | −10 | Judul dialihkan Wikipedia ke artikel yang sudah ada atau ke artikel lain (*pilot wave theory* → De Broglie–Bohm, *Landau diamagnetism* → Diamagnetism, *covariant Hamiltonian field theory* → Hamiltonian field theory, *cosmological interpretation* → daftar, *non-minimally coupled inflation* → Inflaton), atau padanannya sudah ada (*11-dimensional supergravity*, *pure 4D N = 1 supergravity*, *Dirac hole theory* = lautan Dirac, *Maxwell's equations*, *Friedmann universe*) |
| Dibuang setelah membaca teks sumber | −3 | *Multiple time dimensions* (gagasan, bukan teori), *Banks–Zaks fixed point* (titik tetap), *Landau–Lifshitz model* (satu persamaan) |
| **Masuk berkas** | **54** | |

Hukum empiris bernama (Green, Kopp, Mersenne, aturan Eötvös) ikut diambil, sejalan dengan panen Wikipedia yang memuat
hukum Kepler, Dulong–Petit, dan Planck.

## Status kepercayaan (wajib dibaca peninjau)
Semua isi harus masuk sebagai klaim `origin=web`, `review_status=unverified`, dengan `source_url` baris itu sebagai sumber.
Per baris, kunci `curation` mencatat asal tiap kolom:
- `summary.en`: parafrase pendek deskripsi Wikidata dan paragraf pembuka Wikipedia (REST `page/summary`, nomor revisi
  tercatat), tanpa fakta tambahan. `summary.id`: draf terjemahan AI.
- `name.id`: label `id` Wikidata bila ada (3 baris); selain itu draf terjemahan AI. Beberapa padanan istilah adalah usulan
  (mis. "Dadal lari" untuk *runaway breakdown*).
- `who` = P61/P170, `named_after` = P138, `year_label` = P575/P571 dari Wikidata; tidak diisi dari teks Wikipedia.
- `branch` dan `category` adalah tebakan kurator. `category` mengikuti pasangan rumpun–kategori panen Wikipedia.
- `evidence_status` memakai aturan panen Wikipedia: kategori Wikipedia *Obsolete*/*Aether* → `refuted`; *String theory*,
  *Physics beyond the Standard Model*, *Fringe physics*, *Quantum gravity*, *Theories of gravity*, supersimetri,
  inflasi, multisemesta → `speculative`; rumpun `kandidat-penyatuan` → `speculative`, `teori-terbantah` → `refuted`;
  selain itu `established`. **Sebelas baris ditimpa** berdasarkan teks sumbernya sendiri, dan alasannya tercatat di
  `curation.evidence_status` (diawali `override:`). Contohnya *one-electron universe* (disebut hipotesis), *Landau–Hopf
  theory of turbulence* (diterima hanya sampai pertengahan 1970-an), dan *galactocentrism*.
- Catatan konsistensi: *concentric spheres* dan *galactocentrism* dimasukkan ke `teori-terbantah`/`refuted`, sedangkan
  `geocentrism` dan `celestial-spheres` di basis data berstatus `established` di `kosmologi-astrofisika`. Salah satunya
  perlu diseragamkan saat tinjauan.
- `similar_in_db` adalah slug yang sudah ada dan dekat isinya, sebagai petunjuk relasi (`limit_of`, `inherits`) bagi
  peninjau. Relasi belum dibuat.

Kunci tambahan (`who`, `named_after`, `source_url`, `wikidata`, `found_in`, `similar_in_db`, `curation`, `accessed`) tidak
punya kolom di docs/07: diabaikan validator, tetap utuh untuk kurasi.

## Cek cepat
```
php artisan test --filter=WikidataImportFileTest
```
