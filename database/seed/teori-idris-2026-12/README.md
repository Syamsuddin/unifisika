# Teori Idris I sebagai kandidat (2026-12-12)

Paket kurasi untuk jalur impor F-16 (usulan + tinjauan), dipetakan dari draf pemilik
`Unifisika_Draf_Entri_Teori_Idris_dan_Kerabat.json` (2026-12-12). Menurut draf itu, statusnya diambil dari neraca v38 dan
STATUS_KLAIM v38 (10 Des 2026). **Bukan** isi awal.

**Urutan impor:** paket ini merujuk `quantum-cellular-automata` dan variabel `dspec` dari
`../kerabat-diskret-2026-12/`. Impor dan sahkan paket kerabat dulu. Sebelum itu, pratinjau berkas ini akan menolak kedua
rujukan tersebut.

| Berkas | Isi |
|---|---|
| `idris.import.json` | `teori-idris-i` (kandidat, `speculative`), 4 klaim gugur di rumpun `teori-terbantah`, 2 masalah terbuka, 2 variabel, 3 eksperimen, 5 relasi, 3 tautan eksperimen, 3 tautan masalah, 5 tautan variabel, 2 rezim. Lolos `ImportValidator` (dijaga `tests/Feature/IdrisImportFileTest.php`) |
| `persamaan.json` | 5 persamaan Teori Idris untuk form teori admin; L_sym sudah ikut sebagai `equation_text` |
| `sumber.json` | 7 sumber: 4 dokumen internal (`kind=other`, tanpa url), TIME_LINE.md, Sunada 2008, D'Ariano–Erba–Perinotti 2017 |
| `tokoh.json` | Syamsuddin sebagai `founder` (form admin; impor belum mendukung `people[]`) |

## Pemetaan dari draf
| Di draf | Di paket |
|---|---|
| `postulates` (daftar PSI I–VI′) | satu paragraf; kolom `postulates` berupa teks |
| `gap` (PSI V, K_skew, B27, 14 gugur dari 18) | apa adanya |
| `teori_terbantah_usulan` (4 butir) | 4 teori `teori-terbantah`/`refuted`, masing-masing diturunkan dari `teori-idris-i` lewat `inherits`; `idris-energi-gelap-w-d` diturunkan dari `konstanta-idris-d` karena w dihitung dari 𝔻 |
| `open_problems` U-Weyl-BCC, D13 | simpul masalah terbuka `idris-u-weyl-bcc`, `idris-d13-skala-sisi-graf` |
| relasi `teori-idris-i → quantum-cellular-automata` bertipe `limit`, status hipotesis | **bukan relasi**; kedua teori ditautkan ke masalah `idris-u-weyl-bcc`. Relasi `limit_of` berarti limit itu sudah ditunjukkan, padahal uji ini belum dipra-registrasi |
| relasi `conflict` ke `lambda-cdm-model` | eksperimen `planck-act-dr6-ns` dengan `outcome=refutes` pada `konstanta-idris-d`. Yang menolak klaim itu adalah data, bukan model ΛCDM, dan yang ditolak adalah klaim yang sudah gugur, bukan seluruh teori |
| `experiments` A2, D13, A8/C1 | 3 eksperimen baru, hanya bernama; hasilnya untuk Teori Idris ada di label `experiment_theory` |
| `variables` | `dspec` (dari paket kerabat, dipakai bersama CDT, himpunan kausal, Hořava–Lifshitz), `lP` (sudah ada), `betti1` dan `lgraf` (baru) |
| `regimes` | apa adanya; batas sumbu energi diberi tanda "perkiraan penyusun draf, periksa" |

## Tidak dimasukkan (perlu keputusan)
- **5 relasi `shares_method`** (ke quantum graphity, model Wolfram, CDT, himpunan kausal, SO(10)): tipe ini tidak ada di
  enum `relations.type` (docs/07). Menambahkannya berarti mengubah skema, yang butuh persetujuan pemilik. Untuk CDT dan
  himpunan kausal, kaitan metodenya kini terbaca lewat variabel bersama `dspec`.
- **Masalah C10, PSI V, trilema kategori-B, D14**: tidak dijadikan simpul. PSI V dan K_skew sudah tercatat di `gap`,
  sedangkan H-RW di postulat PSI VI′.
- **Klaim per isian dengan `origin: claude-draft`**: nilai itu tidak ada di enum. Lewat impor JSON semua klaim menjadi
  `origin=web`, `unverified`. Golongan klaim di draf (teorema, bersyarat, gugur) sudah tertuang di teks `postulates`,
  `gap`, dan persamaan.

## Batas verifikasi (wajib dibaca peninjau)
- STATUS_KLAIM v38 dan neraca v38 tidak ada di disk. Repo lokal `Proyek/Teori Idris I` (commit terakhir 2026-11-26)
  hanya memuat neraca lama yang masih mencatat A7 dan A8 sebagai LOLOS.
- Yang dicocokkan dengan `TIME_LINE.md`: A8 gugur 7,9σ dan A7 kehilangan masukannya (27 Okt 2026, baris 1905), serta
  pra-registrasi pertama 30 Juli (baris 1387).
- B25, B26, B27, C10, D13, D14, PSI VI′, dan angka "18 entri baru, 14 gugur" hanya bersumber dari draf.
- Judul S-QCA-2 di draf keliru. Menurut Crossref judulnya *Isotropic quantum walks on lattices and the Weyl equation*
  (D'Ariano, Erba, Perinotti 2017).
- **Konflik kepentingan:** pemilik program juga peninjau Unifisika. Sumbernya dokumen internal yang belum terbit, jadi
  menaikkan klaim Teori Idris ke `verified` akan bertumpu pada sumber yang tidak dapat diperiksa pihak lain. Sebaiknya
  klaim ini berhenti di `sourced` sampai ada makalah terbit atau peninjau kedua.
- Teori Idris akan menjadi satu-satunya teori `is_candidate` di basis data bersama tiga kerabat baru. Kandidat besar
  seperti teori dawai dan gravitasi kuantum simpal belum ditandai kandidat, sehingga tampilan kandidat dan Indeks ToE
  belum mencerminkan perbandingan yang adil.

## Cek cepat
```
php artisan test --filter=IdrisImportFileTest
```
