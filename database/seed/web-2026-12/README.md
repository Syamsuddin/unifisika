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
- `penzias-wilson-cmb`: `year_label` dikosongkan. Judul APS News berbunyi "June 1963", sedangkan rujukan lain (belum dibuka)
  menyebut 1964–1965. Isi setelah dicek ke makalah aslinya.
- `homestake-davis` dan `franck-hertz`: tahun tidak disebut di halaman Nobel yang dibuka, jadi `year_label` dikosongkan.
- `energi-gelap`: CERN menyebut sekitar 68% isi alam semesta, sedangkan rilis pers Nobel 2011 menyebut "about three
  quarters". Dipakai angka CERN.
- Eksperimen Zeeman (Nobel 1902) **tidak** dimasukkan karena pidato Nobel yang dibuka tidak menjelaskan temuannya secara
  cukup rinci.
- Teori "perusakan simetri spontan" tidak diberi ringkasan SEP karena entri SEP-nya membahas simetri secara umum.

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
