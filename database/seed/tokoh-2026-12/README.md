# Biodata 16 tokoh (2026-12-13)

Paket kurasi untuk jalur impor F-16 (usulan + tinjauan) yang mengisi kolom profil tokoh baru (docs/07 `people`,
Mode Pembaruan 2026-12-13). **Bukan** isi awal: jangan dipakai dengan `unifisika:seed-import`.

| Berkas | Isi |
|---|---|
| `tokoh.import.json` | Format `unifisika.import.v1`, kunci `people[]`: 16 tokoh yang sudah ada di basis data (semua menjadi usulan **koreksi**). Lolos `ImportValidator` (dijaga `tests/Feature/TokohImportFileTest.php`) |
| `pemilik.import.json` | Biodata **Syamsuddin** (pendiri Teori Idris I), 1 usulan koreksi. Bersumber dari pernyataan pemilik di sesi kurasi 2026-12-13, bukan dari web, jadi baris ini tidak membawa `source_url` |
| `foto.json` | Metadata 7 foto (6 berlisensi CC dari Commons, 1 milik pemilik berlisensi GPL-3.0): lisensi, atribusi, URL berkas Commons, ukuran |
| `foto/*.jpg` | Berkas fotonya (thumbnail Commons). Diunggah lewat Admin › Media, lalu dipasang di form tokoh |

## Cara memakai
1. Rilis kode cabang ini dan jalankan migrasi `2026_12_13_100001_add_profile_columns_to_people_table` (gerbang manusia, docs/22).
2. Admin › Impor: unggah `tokoh.import.json`. Pratinjau terhadap basis data lokal 2026-12-13 memberi 16 baris `update`
   tanpa galat. Konfirmasi membuat 16 usulan `pending` dengan `source_url` sebagai rujukan di layar tinjauan.
3. Kurasi › Tinjauan: periksa tiap usulan terhadap rujukannya, lalu sahkan. Statusnya tetap `unverified` kecuali
   peninjau memilih sumber dan menaikkannya.
4. Admin › Media: unggah tiap berkas di `foto/` dengan isian dari `foto.json`, lalu pilih fotonya di form tokoh.

## Tokoh dan sumber
| Tokoh | Sumber utama | Foto |
|---|---|---|
| Giacomo Mauro D'Ariano | Wikipedia (en) | CC BY-SA 4.0 |
| Paolo Perinotti | qubit.it, ORCID, INSPIRE | tidak ada foto berlisensi bebas |
| Alessandro Bisio | arXiv 1601.04864 (tesis PhD), qubit.it, INSPIRE, ORCID | tidak ada |
| Tomasz Konopka | INSPIRE (tesis, pembimbing, afiliasi makalah), alumni Perimeter, arXiv, PIRSA | tidak ada |
| Fotini Markopoulou | Wikipedia (en), arXiv | CC BY 2.0 |
| Lee Smolin | Wikipedia (en), arXiv | CC BY-SA 3.0 |
| Simone Severini | Wikipedia (en), arXiv | tidak ada |
| Stephen Wolfram | Wikipedia (en) | CC BY-SA 3.0 |
| Jonathan Gorard | wolframphysics.org, wolframinstitute.org, Wolfram Summer School 2017, INSPIRE | tidak ada |
| Jan Ambjørn | Wikipedia (en) | tidak ada |
| Jerzy Jurkiewicz | Wikipedia (pl) | tidak ada (foto di artikel adalah makam, tidak dipakai) |
| Renate Loll | Wikipedia (en, de) | CC BY-SA 4.0 |
| Luca Bombelli | profil Ole Miss, ORCID, INSPIRE, Mississippi Lab, APS | tidak ada |
| Joohan Lee | Crossref/APS/AIP (tiga makalah), INSPIRE | tidak ada |
| David Meyer | DSpace MIT (tesis 1989), profil UCSD, APS | tidak ada |
| Rafael Sorkin | Wikipedia (en), APS | CC BY-SA 2.5 SI |

Foto profil universitas tidak diambil: hak ciptanya tidak berlisensi bebas (docs/26 melarang foto tanpa atribusi
dan lisensi). Tokoh tanpa foto tetap tampil dengan inisial.

## Status kepercayaan (wajib dibaca peninjau)
- Disusun kurator AI. Setiap isian disalin atau diterjemahkan dari halaman yang **dibuka langsung** lewat peramban
  Kitesurf pada 2026-12-13 (URL di `source_url` dan `source_urls_extra` tiap baris). Hasil mesin pencari hanya dipakai
  untuk menemukan URL, tidak sebagai isi.
- Kolom yang tidak diterjemahkan (tempat lahir, institusi, pendidikan, pembimbing, penghargaan) memakai bentuk bahasa
  sumbernya. `country` ditulis dalam bahasa Indonesia, dan hanya diisi bila sumber menyebut kebangsaan.
- **Rafael Sorkin**: tanggal wafat 2026-09-12 (Kitchener, Ontario) kini dikuatkan sumber kedua, berita Perimeter
  Institute "Perimeter remembers eminent physicist Rafael Sorkin, 1945-2026" (15 September 2026), yang juga menjadi sumber
  riwayat Perimeter dan kontribusi konstanta kosmologi "everpresent" (pembaruan 2026-12-16). Tempat lahir tetap tidak
  ada: Wikipedia dan berita itu hanya menyebut ia tumbuh di Chicago. Situs pribadinya di pitp.ca sudah mati.
- **Pembaruan 2026-12-16** (enam profil tipis, `source_urls_extra` tiap baris): sumber baru yang dibuka langsung adalah
  rekam penulis INSPIRE-HEP, ORCID publik, Crossref, profil resmi Ole Miss, halaman Wolfram Physics Project, Wolfram
  Summer School 2017, daftar alumni Perimeter, dan naskah arXiv 1601.04864. Halaman Princeton (login), alphaXiv,
  UWSpace, unifind Unipv, AIP, dan Semantic Scholar menampilkan tantangan bot sehingga tidak dipakai.
- **Pembaruan 2026-12-16 (empat profil sedang)**: D'Ariano, Severini, Ambjørn, dan Meyer dilengkapi dari artikel Wikipedia
  lengkap (bagian karier dan penghargaan), halaman QUit D'Ariano, homepage UCL Severini, Wikidata (beserta rujukan
  klaimnya), INSPIRE, ORCID, Crossref, dan daftar anggota Akademi Kerajaan Denmark 2016 (PDF).
  - **Jan Ambjørn**: tanggal lahir 1951-03-17 dan keanggotaan Akademi sejak 1996 dari daftar anggota Det Kongelige
    Danske Videnskabernes Selskab 2016 (rujukan Wikidata). Alamat dan nomor telepon di PDF itu sengaja tidak diambil.
    Situs NBI-nya tidak aktif lagi; `website_url` diisi profil riset KU yang tercantum di ORCID dan Wikidata (halaman
    itu menampilkan tantangan bot, jadi isinya tidak dibaca).
  - **Simone Severini**: tahun lahir 1975 hanya dari Wikidata (rujukan katalog OPAC SBN Italia). Tempat lahir tidak ada.
  - **Giacomo Mauro D'Ariano**: tidak ada pembimbing doktoral karena ia lulus Laurea (1978) sebelum Italia punya sekolah
    doktor; `doctoral_advisors` dibiarkan kosong.
  - **David Meyer**: INSPIRE mencantumkan Sorkin dan Freedman sebagai pembimbing bertipe "other"; hanya Freedman yang
    ditulis karena DSpace MIT menyebutnya pembimbing tesis. INSPIRE juga mencatat masa PhD MIT 1980–1986, sedangkan
    tesisnya bertahun 1989 (DSpace); yang ditulis tahun tesis. Tidak ada QID Wikidata dan penghargaan yang ditemukan.
- **Alessandro Bisio**: halaman qubit.it menulis jabatannya "Postdoc", sedangkan unifind Unipv (tidak bisa dibuka,
  tantangan bot) menurut hasil pencarian menyebut profesor madya. Karena itu jabatannya tetap tidak ditulis. Tesis PhD
  (Pavia, pembimbing D'Ariano) dikonfirmasi pernyataan di naskah arXiv 1601.04864; tahun tesis tidak ada di sumber.
  `country` Italia dari alamat di ORCID.
- **Jonathan Gorard**: afiliasi Cardiff (2023) dan Princeton Plasma Physics Laboratory (2025) berasal dari afiliasi
  makalah di INSPIRE, bukan halaman profil. Gelar MPhil Cambridge yang muncul di hasil pencarian (halaman Princeton yang
  butuh login) tidak dimasukkan.
- **Paolo Perinotti**: riwayat pendidikan dan jabatan dari ORCID (diisi sendiri oleh pemiliknya). Nama pembimbing hanya
  "L. Lanz" seperti di INSPIRE.
- **Simone Severini**: Wikipedia menyebut ia ikut memperkenalkan quantum graphity bersama Konopka, Markopoulou, dan
  Smolin, tetapi makalah 2006 (hep-th/0611197) hanya berpenulis tiga orang. Severini adalah rekan penulis makalah 2008
  (0801.0861), sehingga ditulis "ikut mengembangkan".
- **Tomasz Konopka**: tesis 2007, pembimbing, dan afiliasi Utrecht dari INSPIRE. Profil ResearchGate bernama sama di
  bidang bioinformatika (Queen Mary) tidak bisa dipastikan orang yang sama, jadi tidak dimasukkan. Tahun lahir dan
  jabatan terkini tetap tidak ada.
- **Joohan Lee**: nama lengkap di ketiga makalah dikonfirmasi Crossref. Afiliasi University of Seoul berasal dari
  makalah 2002–2014 yang INSPIRE tautkan ke rekam penulis yang sama dengan makalah 1986–1988; ia tidak tercantum di daftar
  dosen fisika University of Seoul saat ini. Profesor "이주한" di departemen teknik elektro University of Seoul adalah
  orang lain (ahli laser). Tahun lahir dan jabatan terkini tidak ada.
- **Luca Bombelli**: riwayat karier dan keanggotaan dari profil resmi Ole Miss; ORCID dan INSPIRE sepakat. Tahun
  Laurea: profil Ole Miss dan ORCID menulis 1980, bio ORCID menulis 1981; ditulis 1980.
- **David Meyer**: identitasnya sebagai penulis makalah himpunan kausal 1987 dikuatkan oleh tesis MIT 1989 "The
  dimension of causal sets" (DSpace) dan profil UCSD (Ph.D. matematika MIT 1989).
- **Syamsuddin** (pendiri Teori Idris I) ada di berkas terpisah `pemilik.import.json`. Isinya disusun dari data yang
  diberikan pemilik sendiri (2026-12-13); tidak ada yang dicari di web. Teks Inggris diterjemahkan dari teks Indonesia
  pemilik tanpa tambahan isi. Hanya tahun lahir yang diberikan (tanpa tanggal). Foto (`foto/syamsuddin.jpg`) diberikan
  pemilik dengan lisensi GPL-3.0 (keputusan pemilik 2026-12-13); URL sumber dan situs web = blog pemilik.
- `name` dipertahankan seperti di basis data (mis. "Fotini Markopoulou"); nama lengkap masuk `full_name`.

- **Foto (penelusuran 2026-12-16)**: untuk sepuluh tokoh tanpa foto (Perinotti, Bisio, Konopka, Severini, Gorard,
  Ambjørn, Jurkiewicz, Bombelli, Joohan Lee, Meyer) dicari di Wikimedia Commons (MediaSearch dan pencarian berkas),
  Oberwolfach Photo Collection, Flickr berlisensi Creative Commons, dan mesin pencari. Tidak ada foto berlisensi bebas
  yang ditemukan; foto profil universitas, institut, dan berita berhak cipta sehingga tidak dipakai (docs/26). Satu-
  satunya berkas Commons terkait adalah foto makam Jurkiewicz, yang tidak dipakai sebagai foto profil.
- **Pembimbing doktoral Markopoulou dan Loll** tidak diisi: Wikipedia hanya menyebut Christopher Isham sebagai
  "academic advisor" Markopoulou, dan tidak ada sumber yang menyebut pembimbing Loll.

## Cek cepat
```
php artisan test --filter=TokohImportFileTest
```
