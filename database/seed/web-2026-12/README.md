# Bahan dari situs publik non-Wikipedia (2026-12-12)

Kandidat isi graf untuk jalur impor F-16 (usulan + tinjauan), pelengkap `../wikipedia-2026-12/`. Semua halaman dibuka lewat
MCP kitesurf pada 2026-12-12. Daftar hadiah Nobel diambil lewat API resminya. **Bukan** isi awal: jangan dipakai dengan
`unifisika:seed-import`.

| Berkas | Isi | Sumber |
|---|---|---|
| `eksperimen.import.json` | 22 eksperimen baru dan 16 tautan `experiment_theory` | Rilis pers dan pidato Nobel Fisika, APS News, APS *Physics* |
| `eksperimen-en.import.json` | Kolom `en` (nama, ringkasan, hasil) untuk 23 eksperimen lama (baris `update`) | Tidak ada: draf terjemahan AI dari teks `id` yang sudah ada |
| `masalah-terbuka.import.json` | 6 masalah terbuka baru dan 9 tautan `problem_theory` | home.cern (dark matter, antimatter, supersymmetry, extra dimensions), Nobel 2011/2015 |
| `konstanta-codata.import.json` | 11 konstanta baru | NIST CODATA 2022 (`allascii.txt`) |
| `ringkasan-sep.import.json` | Ringkasan baru untuk 10 teori yang sebelumnya hanya berupa deskripsi singkat Wikidata (baris `update`) | Stanford Encyclopedia of Philosophy (pembuka entri) |

Dijaga oleh `tests/Feature/WebImportFileTest.php`: lolos `ImportValidator`, setiap baris membawa `curation` dan sumber dari
domain di atas, tidak ada tabrakan slug, dan berkas pembaruan tidak mengubah teks `id` yang sudah ada.

## Status kepercayaan (wajib dibaca peninjau)
- Semua isi masuk sebagai klaim `origin=web`, `review_status=unverified`, dengan `source_url` baris itu sebagai sumber.
  `source_urls_extra` adalah sumber pendamping.
- Teks `en` adalah parafrase atau kutipan pendek dari halaman sumber, tanpa fakta tambahan. Ringkasan SEP **bukan** salinan
  verbatim, karena isi SEP berhak cipta, sedangkan isi UNIFISIKA berlisensi MIT.
- Teks `id` adalah **draf terjemahan AI** dari teks `en`.
- Yang merupakan penilaian kurator (AI), bukan isi sumber: `pillar` eksperimen, `severity` masalah terbuka, jenis tautan
  (`outcome`, `role`), dan nama `id` konstanta. Semuanya ditandai di `curation`.
- `map_col`/`map_row` sengaja kosong; penempatan di peta diserahkan ke kurator.
- `source_url` dan `source_urls_extra` diperiksa validator (http/https) dan menjadi rujukan usulan (`proposals.source_refs`)
  yang tampil di layar tinjauan. Kunci tambahan lain (`accessed`, `curation`, `summary_before`, `source_pubinfo`) tidak
  punya kolom di docs/07: diabaikan validator, tetap utuh di berkas ini untuk kurasi.

## Yang belum terverifikasi
- Eksperimen Zeeman (Nobel 1902) **tidak** dimasukkan karena pidato Nobel yang dibuka tidak menjelaskan temuannya secara
  cukup rinci.
- Teori "perusakan simetri spontan" tidak diberi ringkasan SEP karena entri SEP-nya membahas simetri secara umum.

## Tahun yang diisi sesudah impor (2026-12-13)
Tiga eksperimen masuk dengan `year_label` kosong. Sesudah disahkan, tahunnya diisi lewat form eksperimen admin di basis
data lokal dan produksi, tetap `unverified`. Berkas `eksperimen.import.json` sengaja tidak diubah: berkas itu catatan
usulan yang sudah diimpor.

| Slug | `year_label` | `year_sort` | Sumber |
|---|---|---|---|
| `penzias-wilson-cmb` | 1964–1965 | 1964 | Awal: halaman fakta Nobel 1978 untuk Wilson ("studied cosmic radiation in 1964"). Akhir: Penzias & Wilson, ApJ 142, 419, terbit Juli 1965 (Crossref, DOI 10.1086/148307) |
| `franck-hertz` | 1914 | 1914 | Halaman fakta Nobel 1925 untuk Franck dan Hertz ("In 1914, Gustav Hertz and James Franck conducted an experiment") |
| `homestake-davis` | 1968–1994 | 1968 | Awal: Davis, Harmer & Hoffman, PRL 20, 1205, terbit 20 Mei 1968 (Crossref, DOI 10.1103/PhysRevLett.20.1205). Akhir: informasi populer Nobel 2002 ("gathered data until 1994") |

Halaman: `nobelprize.org/prizes/physics/1978/wilson/facts/`, `…/1925/franck/facts/`, `…/1925/hertz/facts/`,
`…/2002/popular-information/`, `…/2002/davis/biographical/`; metadata dari `api.crossref.org`. Semua dibuka 2026-12-13.

Catatan peninjau:
- Judul artikel APS News ("June 1963") tidak dipakai. Isi artikelnya tidak menyebut tanggal yang mendukung angka itu.
- Bulan pengamatan Penzias–Wilson belum dicocokkan ke teks makalahnya, karena teksnya hanya tersedia sebagai PDF.
- Homestake: 1968 adalah tahun hasil pertama terbit, bukan tahun detektor mulai beroperasi; sumber Nobel hanya menulis
  "In the 1960s". Untuk tahun akhir, otobiografi Davis di nobelprize.org menulis pengukuran berlanjut "until the late
  1990s, when the Homestake Mine ceased operating". Dipakai 1994 karena kalimat sumbernya khusus tentang pengumpulan data.

## Angka energi gelap (diputuskan 2026-12-13)
`energi-gelap` tetap memakai angka CERN, "approximately 68% of the universe". Basis data tidak diubah.

| Sumber | Angka | Keterangan |
|---|---|---|
| CERN, `home.cern/science/physics/dark-matter` | "approximately 68%" (materi gelap "about 27%", materi biasa "5%") | dipakai |
| Rilis pers Nobel 2011 | "about three quarters of the Universe" | perkiraan sebelum hasil Planck |
| Informasi populer Nobel 2011 | "more than 70 %" | sama |

Pembanding: Planck 2018 results. VI (arXiv 1807.06209, abstrak) memberi Ω_m = 0,315 ± 0,007 dengan model ΛCDM dasar.
Abstraknya tidak menyebut Ω_Λ. Hitungan kurator: ΛCDM dasar mengandaikan alam semesta datar, jadi energi gelap sekitar
1 − 0,315 ≈ 0,685, cocok dengan angka CERN. Halaman CERN, kedua halaman Nobel, dan abstrak arXiv dibuka 2026-12-13.

Koreksi asal teks: kalimat penutup deskripsi ("what it is remains an enigma, perhaps the greatest in physics today")
berasal dari rilis pers Nobel 2011, bukan dari CERN. Halaman itu sudah tercatat di `source_urls_extra`, jadi kalimat
tetap bersumber. Catatan `curation.en` ("parafrase dari sumber (source_url)") kurang tepat untuk kalimat ini. Bagian
lain deskripsi (ekspansi yang makin cepat, "distributed evenly … not only in space but also in time", 68%) dari CERN.

## Pencocokan 14 konstanta yang ada dengan CODATA 2022
Tidak ada nilai yang salah. Nilai lama yang memakai "≈" sengaja dibulatkan untuk dibaca dan tidak diusulkan diganti.

| Slug | Nilai di basis data | CODATA 2022 | Catatan |
|---|---|---|---|
| c | 299 792 458 m/s (tepat) | 299 792 458 m s⁻¹ (exact) | cocok |
| G | ≈ 6,674×10⁻¹¹ | 6,674 30(15)×10⁻¹¹ m³ kg⁻¹ s⁻² | cocok (dibulatkan) |
| h | 6,626 070 15×10⁻³⁴ J·s (tepat) | 6,626 070 15×10⁻³⁴ J Hz⁻¹ (exact) | cocok |
| hbar | ≈ 1,055×10⁻³⁴ J·s | 1,054 571 817…×10⁻³⁴ J s (exact) | cocok (dibulatkan) |
| kB | 1,380 649×10⁻²³ J/K (tepat) | 1,380 649×10⁻²³ J K⁻¹ (exact) | cocok |
| e | 1,602 176 634×10⁻¹⁹ C (tepat) | 1,602 176 634×10⁻¹⁹ C (exact) | cocok |
| me | ≈ 9,109×10⁻³¹ kg | 9,109 383 7139(28)×10⁻³¹ kg | cocok (dibulatkan) |
| eps0 | ≈ 8,854×10⁻¹² F/m | 8,854 187 8188(14)×10⁻¹² F m⁻¹ | cocok (dibulatkan) |
| mu0 | ≈ 1,257×10⁻⁶ H/m | 1,256 637 061 27(20)×10⁻⁶ N A⁻² | cocok (N A⁻² = H/m) |
| Ryd | ≈ 1,097×10⁷ m⁻¹ | 10 973 731,568 157(12) m⁻¹ | cocok (dibulatkan) |
| alpha | ≈ 1/137,036 | α⁻¹ = 137,035 999 177(21) | cocok (dibulatkan) |
| lP | ≈ 1,616×10⁻³⁵ m | 1,616 255(18)×10⁻³⁵ m | cocok (dibulatkan) |
| gfac | elektron ≈ 2,002 319 | −2,002 319 304 360 92(36) | besarnya cocok; CODATA memakai tanda negatif untuk elektron |
| Lam, H0 | — | tidak ada di CODATA | di luar cakupan sumber ini |

## Asal data
- Mentah: teks halaman yang diekstrak disimpan di `~/.kitesurf/output/` (nobel-*.txt, cern-*.txt) pada mesin kurator.
  Mentah tidak ikut repo karena hak cipta.
- Daftar motivasi Nobel: `https://api.nobelprize.org/2.1/nobelPrizes?nobelPrizeCategory=phy`.
