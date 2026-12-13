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
| Paolo Perinotti | qubit.it (profil QUit) | tidak ada foto berlisensi bebas |
| Alessandro Bisio | qubit.it (profil QUit) | tidak ada |
| Tomasz Konopka | arXiv hep-th/0611197, arXiv 0801.0861, PIRSA 08060003, INSPIRE | tidak ada |
| Fotini Markopoulou | Wikipedia (en), arXiv | CC BY 2.0 |
| Lee Smolin | Wikipedia (en), arXiv | CC BY-SA 3.0 |
| Simone Severini | Wikipedia (en), arXiv | tidak ada |
| Stephen Wolfram | Wikipedia (en) | CC BY-SA 3.0 |
| Jonathan Gorard | wolframinstitute.org | tidak ada |
| Jan Ambjørn | Wikipedia (en) | tidak ada |
| Jerzy Jurkiewicz | Wikipedia (pl) | tidak ada (foto di artikel adalah makam, tidak dipakai) |
| Renate Loll | Wikipedia (en, de) | CC BY-SA 4.0 |
| Luca Bombelli | phy.olemiss.edu/~luca, APS (PRL 59, 521) | tidak ada |
| Joohan Lee | APS (PRL 59, 521) | tidak ada |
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
- **Rafael Sorkin**: tanggal wafat 2026-09-12 (Kitchener, Ontario) hanya dari Wikipedia dan baru terjadi. Cek sumber
  kedua sebelum menaikkan status.
- **Alessandro Bisio**: halaman qubit.it menulis jabatannya "Postdoc", sedangkan CV di repositori Unipv (tidak bisa
  dibuka karena tantangan bot) menurut hasil pencarian menyebut profesor madya sejak 2023. Karena itu jabatannya tidak
  ditulis.
- **Jonathan Gorard**: profil Wolfram Institute menyebut Cambridge. Hasil pencarian juga memuat profil Cardiff
  University yang tidak dibuka. Afiliasi terbarunya perlu dicek.
- **Simone Severini**: Wikipedia menyebut ia ikut memperkenalkan quantum graphity bersama Konopka, Markopoulou, dan
  Smolin, tetapi makalah 2006 (hep-th/0611197) hanya berpenulis tiga orang. Severini adalah rekan penulis makalah 2008
  (0801.0861), sehingga ditulis "ikut mengembangkan".
- **Tomasz Konopka** dan **Joohan Lee**: datanya tipis. Tidak ada tahun lahir, kebangsaan, atau jabatan terkini yang
  bisa dikonfirmasi.
- **Luca Bombelli**: jabatan ketua departemen (2016–2024) dan perbedaan sumber tentang institusi PhD hanya muncul di
  hasil pencarian, jadi tidak dimasukkan. Yang ditulis adalah halaman pribadinya (Ph.D. Syracuse 1987).
- **David Meyer**: identitasnya sebagai penulis makalah himpunan kausal 1987 dikuatkan oleh tesis MIT 1989 "The
  dimension of causal sets" (DSpace) dan profil UCSD (Ph.D. matematika MIT 1989).
- **Syamsuddin** (pendiri Teori Idris I) ada di berkas terpisah `pemilik.import.json`. Isinya disusun dari data yang
  diberikan pemilik sendiri (2026-12-13); tidak ada yang dicari di web. Teks Inggris diterjemahkan dari teks Indonesia
  pemilik tanpa tambahan isi. Hanya tahun lahir yang diberikan (tanpa tanggal). Foto (`foto/syamsuddin.jpg`) diberikan
  pemilik dengan lisensi GPL-3.0 (keputusan pemilik 2026-12-13); URL sumber dan situs web = blog pemilik.
- `name` dipertahankan seperti di basis data (mis. "Fotini Markopoulou"); nama lengkap masuk `full_name`.

## Cek cepat
```
php artisan test --filter=TokohImportFileTest
```
