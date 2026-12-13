# Teori Idris I sebagai kandidat (paket 2, 2026-12-12)

Paket kurasi untuk jalur impor F-16 (usulan + tinjauan). Sumbernya paket 2 pemilik,
`draf-pemilik/Unifisika_Paket_2_Teori_Idris.json`. Menurut paket itu, status setiap klaim diambil mekanis dari neraca
v38 dan STATUS_KLAIM v38 (10 Des 2026). **Bukan** isi awal.

**Gerbang pra-impor (dari paket):** impor berkas ini hanya sesudah paket 1, `../kerabat-diskret-2026-12/`, diimpor
**dan disahkan** admin. Paket ini merujuk `quantum-cellular-automata` dan variabel `dimensi-spektral` dari paket 1. Sebelum
itu, pratinjau akan menolak kedua rujukan tersebut.

| Berkas | Isi |
|---|---|
| `idris.import.json` | `teori-idris-i` (kandidat, `speculative`), 4 klaim gugur di `teori-terbantah`, 8 masalah terbuka, 2 variabel baru, 5 eksperimen, 5 relasi, 5 tautan eksperimen, 9 tautan masalah, 5 tautan variabel, 2 rezim. Lolos `ImportValidator` (dijaga `tests/Feature/IdrisImportFileTest.php`) |
| `persamaan.json` | 7 persamaan Teori Idris untuk form teori admin; L_sym sudah ikut sebagai `equation_text`. Relasi CMB lama yang tersalip menjadi `equation_text` milik `konstanta-idris-d` |
| `rangkuman.md` | Lampiran untuk entri: gagasan, metode, kronologi, hitungan neraca, arah kerja, penilaian jujur, dan neraca v38 lengkap (79 entri; yang gugur atau dicabut ditampilkan tersalip). Tidak masuk basis data karena skema tidak punya tabelnya |
| `sumber.json` | 10 sumber: 8 dokumen internal (`kind=other`, tanpa url publik), Sunada 2008, dan D'Ariano–Erba–Perinotti 2017 |
| `tokoh.json` | Syamsuddin sebagai `founder` (form admin; impor belum mendukung `people[]`) |
| `draf-pemilik/` | Paket 2 asli, untuk audit |

## Pemetaan dari paket 2
| Di paket | Di berkas impor |
|---|---|
| `postulates` (7) dan `propositions` (4) | satu paragraf di kolom `postulates`, dengan status atau golongan tiap butir |
| `gap` | apa adanya, ditambah satu anak kalimat: K_skew hanya terdefinisi bila urutan lahir simpul ikut menjadi masukan (S-TI-ARAH §3) |
| `equations` (8) | 7 untuk Teori Idris; 1 yang tersalip (n_s = 5 − d_s, 𝔻 = 0,035) dipindah ke `konstanta-idris-d` |
| `variables` | `bilangan-betti-pertama` dan `panjang-sisi-graf` dibuat. `panjang-planck` tidak dibuat karena katalog sudah punya `lP`, sesuai instruksi paket. `dimensi-spektral` dari paket 1 |
| `experiments` (5) | 5 eksperimen baru, hanya bernama; hasilnya untuk Teori Idris ada di label tautan. Ke label A2 ditambahkan catatan dari Tinjauan baris 176: non-deteksi ini juga diramalkan teori apa pun yang invarian Lorentz pada orde linear |
| `open_problems` (8) | 8 simpul `idris-*`, semuanya `involves` Teori Idris; U-Weyl-BCC juga ditautkan ke QCA |
| `claims` tersalip dan `teori_terbantah_usulan` | 4 teori `teori-terbantah`/`refuted`, diturunkan dari `teori-idris-i` lewat `inherits`. B23 digabung ke panah waktu, dan garis SIG lama (A25, B19, B20, A27, A28) ke dimensi 4 |
| relasi `limit` ke QCA (hipotesis) | bukan relasi, melainkan masalah terbuka U-Weyl-BCC. Relasi `limit_of` berarti limit itu sudah ditunjukkan |
| relasi `conflict` ke ΛCDM (tersalip) | eksperimen Planck/ACT `refutes` `konstanta-idris-d`: yang menolak adalah data, dan yang ditolak hanya klaim itu |
| `rangkuman`, `neraca` | `rangkuman.md` |

## Tidak dimasukkan (perlu keputusan)
- **5 relasi `shares_method`**: tipe ini tidak ada di enum `relations.type` (docs/07). Menambahkannya berarti mengubah skema.
  Untuk CDT dan himpunan kausal, kaitannya kini terbaca lewat variabel bersama `dimensi-spektral`.
- **`origin: claude-draft` dan `review_status` per klaim**: lewat impor JSON semua klaim menjadi `origin=web`,
  `unverified`. Golongan tiap klaim tertuang di teks `postulates`, `gap`, dan catatan persamaan.
- **Penanda tersalip** di halaman teori: belum ada fiturnya. Klaim yang gugur tampil sebagai simpul `teori-terbantah`,
  dan di `rangkuman.md` sebagai baris tersalip.

## Batas verifikasi (wajib dibaca peninjau)
- Dokumen v38, v82, v1.1, dan PSI-0 tidak ada di disk. Repo lokal `Proyek/Teori Idris I` dan graf graphify-nya berhenti
  di 2026-11-26.
- Yang dicocokkan dengan dokumen di disk:
  - A8 (substrat 0 lawan langit 0,0349 ± 0,0044, 7,9σ) dan A7 (kehilangan masukan) di `Teori_Idris_Tinjauan_Menyeluruh.md`;
  - PSI I–VI dan Proposisi 1 di makalah PSI v1.0 (19 Nov);
  - obstruksi K_skew di `PSI-SIG_Dosir_ArahBaru_ResponsAljabar.md`.
- B23, B26, B27, C10, D13, D14, Proposisi 2–4, PSI VI′, dan hitungan neraca v38 hanya bersumber dari paket 2.
- **Konflik kepentingan:** pemilik program juga peninjau. Sumbernya internal dan belum terbit, jadi sebaiknya klaim
  berhenti di `sourced` sampai ada makalah terbit atau peninjau kedua.
- **Indeks ToE:** komponen P jangan diberi nilai positif. Ke-24 entri lolos tercatat sebelum pra-registrasi pertama, dan
  belum ada ramalan baru yang dikonfirmasi pengamatan.

## Cek cepat
```
php artisan test --filter=IdrisImportFileTest
```
