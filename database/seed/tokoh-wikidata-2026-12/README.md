# Panen tokoh dari Wikidata + Wikipedia (2026-12-16)

Paket kurasi untuk jalur impor F-16 (usulan + tinjauan), kunci `people[]` dan `theory_person[]`. **Bukan** isi awal: jangan dipakai dengan
`unifisika:seed-import`. Pelengkap `../tokoh-2026-12/` (16 tokoh klaster gravitasi kuantum diskret + pemilik).

## Kenapa paket ini ada
Pemeriksaan 2026-12-16: basis data lokal memuat 433 teori aktif, tetapi hanya 17 tokoh, dan hanya 6 teori yang tertaut
ke tokoh (`theory_person`). Tokoh-tokoh dasar (Newton, Maxwell, Einstein, Bohr, Dirac, dst.) belum ada sama sekali.

| Berkas | Isi |
|---|---|
| `tokoh.import.json` | Format `unifisika.import.v1`, lolos `ImportValidator` (dijaga `tests/Feature/TokohWikidataImportFileTest.php`): `people[]` = 421 tokoh baru, `theory_person[]` = 711 tautan tokoh–teori baru, masing-masing dengan peran, `sort_order`, `source_url` bukti, dan `curation` (keyakinan + kalimat bukti) |
| `tautan.json` | Yang **tidak** dimasukkan: `rejected` (7 tautan yang ditolak pemilik setelah tayang, beserta alasannya), `skipped_existing` (tautan yang sudah ada; peran hasil kurasi tidak ditimpa), `weak_candidates` (63 tokoh berbukti lemah), `unconfirmed_hints` (15 petunjuk `who` yang tidak terkonfirmasi di artikelnya) |

## Cakupan
- Tautan menjangkau **324 teori**. Semua slug teori diperiksa ada di produksi lewat API publik `/api/v1/teori`
  (503 teori, 2026-12-16), termasuk 39 kandidat panen Wikidata/Wikipedia yang belum ada di basis data lokal pengembang.
- Peran: contributor medium 318, founder high 223, founder medium 168, critic medium 2.
- 3 tautan menunjuk tokoh yang sudah ada (Lee Smolin, Stephen Wolfram); tokoh itu tidak diusulkan ulang.
- Tautan yang sudah ada di produksi (CDT: Ambjørn, Jurkiewicz, Loll; QCA: D'Ariano, Perinotti, Bisio) tidak diusulkan
  ulang. `sort_order` tautan baru dimulai setelah tautan yang ada; dalam satu teori diurutkan founder high → founder
  medium → contributor → critic, lalu nama.
- Kelengkapan kolom tokoh: `born_year` 403, `birth_date` 357, `birth_place` 391, `country` 399, `fields` 318, `affiliations` 374, `education` 396, `doctoral_advisors` 293, `awards` 312, `website_url` 59.

## Cara memakai
1. Rilis kode yang mendukung `theory_person[]` di format impor (Mode Pembaruan, keputusan pemilik 2026-12-16).
2. Admin › Impor: unggah `tokoh.import.json`. Pratinjau terhadap produksi 2026-12-16 mestinya memberi 421 tokoh
   dan 718 tautan (versi berkas saat itu), semuanya baru. Konfirmasi membuat usulan `pending` dengan `source_url` sebagai rujukan di layar
   tinjauan.
3. Kurasi › Tinjauan: sahkan **tokoh lebih dulu**. Usulan tautan ke tokoh yang belum disahkan tertahan dengan pesan dan
   tetap `pending`. Status tokoh tetap `unverified` kecuali peninjau memilih sumber dan menaikkannya; tautan tidak punya
   status sendiri (perubahannya tercatat di riwayat tokoh).
4. Periksa peran saat mengesahkan tautan, terutama `founder medium` (lihat tabel aturan di bawah); peran bisa diubah
   setelahnya di form teori.

## Riwayat di produksi
- 2026-12-16: berkas (versi 718 tautan) dikonfirmasi sebagai batch impor 47, yaitu 1.139 usulan. Disahkan atas perintah
  pemilik oleh agen AI, bukan ditinjau kurator per butir: 153 tokoh yang punya tautan `founder high`, 223 tautan
  `founder high`, dan 52 tautan `founder medium` yang tokohnya sudah ada. Semua tetap `unverified`.
- 2026-12-16: tujuh tautan `founder medium` yang dasarnya hanya "dinamai menurut" dihapus dari produksi atas keputusan
  pemilik (satu revisi tokoh per tautan) dan dipindah dari `tokoh.import.json` ke `tautan.json` › `rejected`, agar
  impor ulang tidak mengusulkannya lagi.

## Asal data (alur deterministik)
1. **QID teori.** 351 teori basis data dipetakan dari URL Wikipedia di klaim sumbernya (API `pageprops`), 62 teori inti
   peta-awal dari judul artikel Wikipedia en yang dipilih kurator (tabel di bawah), dan kandidat impor dari kunci
   `wikidata` berkasnya. Teori Idris dan teori uji F-17 dilewati.
2. **Tautan dari Wikidata.** SPARQL `query.wikidata.org` atas properti teori P61 (penemu), P170 (pencipta), dan P138
   (dinamai menurut), dibatasi pada nilai manusia (`P31 = Q5`).
3. **Tautan dari Wikipedia.** Untuk tiap artikel teori diambil tautan di bagian 0 (revisi dicatat di URL `?oldid=`).
   Tautan dipakai hanya bila targetnya manusia di Wikidata **dan** nama belakangnya muncul di teks paragraf pembuka;
   tautan yang hanya ada di infobox atau sidebar (mis. daftar ilmuwan di sidebar mekanika kuantum) dibuang. Kalimat yang
   memuat nama itu disalin ke `evidence.detail`.
4. **Petunjuk `who`/`named_after`** di berkas seed dicocokkan dengan tokoh yang ditautkan di seluruh artikel teori;
   bila tak ada, dengan pencarian Wikidata yang dibatasi pada manusia berprofesi ilmuwan, dan nama belakangnya harus
   muncul di teks artikel. Petunjuk yang tak lolos masuk `unconfirmed_hints`.
5. **Biodata** dari entitas Wikidata tiap tokoh (rincian di `curation.data` tiap baris) dan ringkasan Wikipedia.

## Aturan peran dan keyakinan (`theory_person[].curation`)
| Bukti | Peran | Keyakinan |
|---|---|---|
| P61 atau P170 Wikidata | founder | high |
| Petunjuk `who` + kalimat sumber yang memuat namanya, atau + P138 | founder | high |
| P138 saja (dinamai menurut) | founder | medium: **wajib diperiksa**, mis. Newton ↔ formalisme pasca-Newton |
| Nama belakang tokoh ada di judul teori + disebut di paragraf pembuka | founder | medium |
| Petunjuk `who` saja | founder | medium |
| Kalimat pembuka memuat kata kritik (criticized, rejected, …) | critic | medium |
| Kalimat pembuka memuat kata kerja kontribusi (proposed, developed, published, work of, …) | contributor | medium |
| Disebut di paragraf pembuka tanpa kata-kata itu | contributor | low: **tidak dimasukkan**; tokoh yang hanya punya tautan semacam ini ada di `weak_candidates` |

Peran adalah usulan mesin dari bukti; peninjau yang memutuskan. Contoh yang perlu diperhatikan: tokoh yang disebut
sebagai konteks (Einstein di gravitasi kuantum kanonik) diusulkan `contributor`.

## Status kepercayaan (wajib dibaca peninjau)
Semua isi masuk sebagai klaim `origin=web`, `review_status=unverified`, dengan `source_url` baris itu sebagai sumber.
Per baris, kunci `curation` mencatat asal tiap kolom:
- `bio.en`: dua kalimat pembuka Wikipedia en (nomor revisi dicatat), tanda kurung lafal dan tanggal dibuang.
- `bio.id`: dua kalimat pembuka Wikipedia id bila artikelnya ada (182 tokoh); selain itu **draf terjemahan AI**
  dari `bio.en` (231 tokoh), diperiksa agar tidak menambah fakta. Delapan tokoh tanpa artikel Wikipedia memakai
  deskripsi Wikidata (mis. "Italian physicist"); Louis Crane tidak punya bio.
- `fields`: label P101 Wikidata (en, id); label id yang kosong (46 label) adalah terjemahan AI.
- `country`: label id P27; beberapa nilai dipisah `; ` (≤80 karakter), termasuk negara historis seperti di Wikidata.
- Tanggal: `birth_date`/`death_date` hanya bila presisi hari dan berkalender Gregorius. Tanggal berkalender Julius
  (mis. Newton, Galileo, Kepler) hanya mengisi tahun. Tahun sebelum Masehi dan nilai yang saling bertentangan
  dikosongkan. Semua keputusan ini tercatat di `curation.notes` baris yang bersangkutan.
- `awards`: maksimum 30 butir (batas docs/07), diurutkan menurut tahun; baris yang terpotong dicatat di `curation.notes`.
- `name` = label en Wikidata (atau `mul` bila en kosong). `full_name` tidak diisi.
- **Paul Appell**: kalimat pertama Wikipedia adalah catatan penjelas nama ("M. P. Appell"), dibuang dari bio.
- Kunci tambahan (`source_url`, `source_urls_extra`, `curation`, `accessed`) tidak punya kolom di docs/07: diabaikan
  validator, tetap utuh untuk kurasi.
- Foto tidak disertakan. Foto berlisensi bebas dari Commons bisa dipanen pada putaran berikut.

## Pemetaan teori inti peta-awal → artikel Wikipedia
| Slug | Artikel |
|---|---|
| `euclid` | Euclidean geometry |
| `kalkulus` | Calculus |
| `gauss` | Gaussian curvature |
| `variasi` | Action principles |
| `riemann` | Riemannian geometry |
| `tensor` | Tensor calculus |
| `christoffel` | Covariant derivative |
| `kelengkungan` | Riemann curvature tensor |
| `bianchi` | Bianchi identities |
| `galileo` | Galilean invariance |
| `newtonmek` | Newton's laws of motion |
| `newtongrav` | Newton's law of universal gravitation |
| `poisson` | Poisson's equation |
| `massa` | Equivalence principle |
| `mach` | Mach's principle |
| `maxwell` | Maxwell's equations |
| `lorentz` | Lorentz transformation |
| `rk` | Special relativity |
| `minkowski` | Minkowski space |
| `emc2` | Mass–energy equivalence |
| `ekuivalensi` | Equivalence principle |
| `geodesik` | Geodesics in general relativity |
| `kovariansi` | General covariance |
| `energimomentum` | Stress–energy tensor |
| `efe` | Einstein field equations |
| `pembelokan` | Gravitational lens |
| `newtonlim` | Newtonian limit |
| `schwarz` | Schwarzschild metric |
| `dilatasi` | Gravitational time dilation |
| `kosmologi` | Physical cosmology |
| `gelombang` | Gravitational wave |
| `lubanghitam` | Black hole |
| `aljabar` | Linear algebra |
| `optik` | Physical optics |
| `fourier` | Fourier analysis |
| `hamilton` | Hamiltonian mechanics |
| `statfis` | Statistical mechanics |
| `hilbert` | Hilbert space |
| `peluang` | Probability theory |
| `grup` | Group theory |
| `planck` | Planck's law |
| `foton` | Photon |
| `debroglie` | Matter wave |
| `bohr` | Bohr model |
| `spin` | Pauli exclusion principle |
| `matriks` | Matrix mechanics |
| `schrodinger` | Schrödinger equation |
| `born` | Born rule |
| `ketidakpastian` | Uncertainty principle |
| `statistik` | Quantum statistical mechanics |
| `formalisme` | Mathematical formulation of quantum mechanics |
| `dirac` | Dirac equation |
| `keterbelitan` | Quantum entanglement |
| `hidrogen` | Hydrogen atom |
| `terowongan` | Quantum tunnelling |
| `tafsir` | Interpretations of quantum mechanics |
| `qed` | Quantum electrodynamics |
| `bell` | Bell's theorem |
| `dekoherensi` | Quantum decoherence |
| `standar` | Standard Model |
| `komputasi` | Quantum computing |
| `hawking` | Hawking radiation |

## Cek cepat
```
php artisan test --filter=TokohWikidataImportFileTest
```
