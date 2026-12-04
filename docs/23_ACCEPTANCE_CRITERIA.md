# 23 — ACCEPTANCE_CRITERIA

Fitur: docs/01_PRD.md. DoD universal: docs/24_DEFINITION_OF_DONE.md. Kriteria antarmuka umum (berlaku semua fitur ber-UI, pola milik docs/26_UI_CONVENTIONS.md): empat state tampil · layak di 768 px dan tanpa gulir samping di 360 px · terang dan gelap terbaca · semua teks dari berkas i18n dua bahasa · aksi destruktif meminta konfirmasi.

Blok verifikasi: perintah di docs/11_COMMANDS.md. "Lulus" = keluar 0 dan semua asersi hijau. Fitur bertanda — diverifikasi manual sesuai butirnya.

Arsip: fitur yang sudah diterima dipindah ke `docs/_archive/23-<kode>.md`.

## Fase 1

### F-01 — Data graf inti dan kartu teori
- [x] Setelah setup awal: 62 teori, 23 eksperimen, 2 masalah terbuka, 80 variabel, 99 relasi, 31 experiment_theory, 4 problem_theory (slice skema inti + seed import; `SeedImportTest`)
- [x] `GET /graf.json` memuat semua simpul berprefiks `t:`/`e:`/`p:` dan semua tepi; respons kedua dilayani dari cache (slice graf.json+kartu; `GraphTest`)
- [ ] Klik simpul di view mana pun membuka modal kartu dengan tujuh bagian docs/26; `/teori/{slug}` menampilkan isi yang sama (modal `graph.openCard` + halaman penuh selesai; bukti klik dari view menunggu slice peta relasi F-02)
- [ ] Isi tanpa `en` tampil `id` dengan lencana "belum diterjemahkan" di kartu dan view (pindahan dari F-20; mekanisme server sudah teruji, docs/_archive/23-F-20.md; kartu selesai, `untranslated` per simpul/tepi tersedia di graf.json; lencana di view menunggu F-02)
- Verifikasi: `php artisan test --filter=GraphTest`

### F-21 — Asal-usul, sumber, riwayat
- [x] Setiap isian di kartu menampilkan lencana status tinjauan; seed tampil `unverified` (slice graf.json+kartu; `ClaimTest`)
- [ ] Menyimpan klaim `verified` tanpa sumber → 422
- [ ] Setiap tulis entitas menambah satu baris `revisions`; kembalikan revisi memulihkan nilai dan menambah revisi baru
- Verifikasi: `php artisan test --filter=ClaimTest`

### F-05 — Panel admin
- [ ] Admin bisa buat/ubah/hapus teori, tokoh, variabel, eksperimen; form teori memuat tab relasi, variabel, persamaan, rezim, tokoh
- [ ] Kurator dan pengguna mendapat 403 di semua rute `/admin`
- [ ] Dasbor menampilkan metrik docs/15
- Verifikasi: `php artisan test --filter=AdminCrudTest`

### F-02 — Peta relasi
- [ ] Peta menampilkan teori dan relasi dengan gaya garis per tipe; klik simpul menyorot tetangga, klik tepi menampilkan label dan variabel bersama
- [ ] Saring rumpun, status bukti, pilar berfungsi; tata letak preset memakai `map_col`/`map_row` bila ada
- Verifikasi: manual di peramban (terang, gelap, 768 px) + `php artisan test --filter=GraphTest`

### F-03 — Garis waktu
- [ ] Simpul tersusun menurut `year_sort`; simpul tanpa tahun di lajur terpisah
- [ ] Saring rentang tahun berfungsi; klik membuka kartu
- Verifikasi: manual di peramban (terang, gelap, 768 px) + `php artisan test --filter=GraphTest`

### F-04 — Jelajah tokoh dan foto
- [ ] Daftar tokoh bisa dicari; detail menampilkan teori terkait per peran
- [ ] Foto menampilkan atribusi dan lisensi; tanpa foto → inisial
- [ ] Unggah media tanpa lisensi/atribusi/URL sumber → 422
- Verifikasi: `php artisan test --filter=MediaTest`

## Fase 2

### F-07 — Variabel dan matriks
- [ ] Kartu teori memuat tabel variabel (simbol, nama, satuan, peran)
- [ ] Klik variabel menyorot semua teori pemakai dan tepi di antaranya
- [ ] Matriks variabel × teori bisa disaring per jenis; variabel umum ditandai
- Verifikasi: `php artisan test --filter=VariableTest`

### F-06 — Head to head
- [ ] Beranda menampilkan tiga kolom RU | titik temu | MK
- [ ] Tabel aspek berasal dari variabel bersama dan relasi `conflicts_with` (tanpa teks keras di kode)
- [ ] Akar bersama, jembatan, zona tabrakan sesuai definisi docs/06; kandidat tampil dengan skor
- Verifikasi: `php artisan test --filter=HeadToHeadTest`

### F-08 — Kubus konstanta
- [ ] Delapan sudut c/G/ħ menampilkan teori menurut konstanta yang dipakai (`theory_variable` → slug `c`,`G`,`hbar`/`h`)
- [ ] Sudut tanpa teori established ditandai kosong
- Verifikasi: `php artisan test --filter=ConstantCubeTest`

### F-09 — Pohon penyatuan
- [ ] Pohon dibangun dari relasi `unifies`; cabang tanpa induk bersama tampil terpisah
- [ ] Kosong → pesan "Belum ada relasi penyatuan"
- Verifikasi: manual di peramban (terang, gelap, 768 px) + `php artisan test --filter=GraphTest`

## Fase 3

### F-11 — Papan frontier
- [ ] Daftar masalah terbuka dengan keparahan dan teori terkait; detail menautkan ke kartu teori
- [ ] Admin CRUD masalah terbuka
- Verifikasi: `php artisan test --filter=ProblemTest`

### F-12 — Pemeriksa konflik
- [ ] Daftar memuat tiap relasi `conflicts_with` + variabel non-umum bersama
- [ ] Kosong → "Belum ada konflik tercatat"
- Verifikasi: `php artisan test --filter=ConflictTest`

### F-10 — Peta rezim
- [ ] Pita per teori pada sumbu terpilih; `tested=false` digambar berbeda; `fuzzy` digambar kabur
- [ ] Selang tanpa cakupan teruji ditandai sebagai gap
- Verifikasi: `php artisan test --filter=RegimeGapTest`

### F-13 — Kartu skor kandidat
- [ ] Tabel kandidat × syarat S01–S13 dikelompokkan per lapis; sel tanpa baris = tidak diketahui
- [ ] `basis` independent/experimental tanpa sumber → 422; tiga tingkat bukti dibedakan visual dengan teks
- [ ] Admin mengisi capaian dan tingkat bukti per syarat; reproduksi teori mapan diisi sebagai relasi `limit_of` ber-`basis`
- Verifikasi: `php artisan test --filter=CandidateScoreTest`

### F-22 — Indeks ToE
- [ ] `/kandidat` menampilkan Indeks ToE tiap kandidat, garis dasar fisika mapan, empat indikator kelengkapan, dan tabel kepekaan per profil
- [ ] Setiap angka tampil bersama profil, tanggal, komponen G, U, R, P, dan daftar kerangka mandiri; profil selain `inti` menampilkan dua angka
- [ ] `?himpunan=` menghitung himpunan pilihan (≤ 12); `?profil=` tak dikenal jatuh ke `inti`
- [ ] Pada seed, garis dasar bertanda "kurasi belum cukup"
- [ ] Sifat rumus docs/06 P5 lulus uji (ToE lengkap = 1,00; refuted = 0; bobot 0 netral)
- Verifikasi: `php artisan test --filter=ToeIndexTest`

### F-23 — API baca publik v1
- [ ] Delapan titik `/api/v1` mengembalikan bentuk docs/08; setiap objek membawa `review_status` dan `url`; detail membawa `claims` dan `sources`
- [ ] `bahasa=en` pada isi tanpa terjemahan mengembalikan teks `id` dengan `fallback: true`
- [ ] Slug salah → 404 JSON; lebih dari 60 permintaan/menit → 429; `POST` → 405; tidak ada data pengguna di respons
- [ ] Hasil `/api/v1/indeks` sama dengan angka di `/kandidat` untuk himpunan dan profil yang sama
- Verifikasi: `php artisan test --filter=ApiV1Test`

### F-24 — Server MCP (alat untuk asisten AI)
- [ ] Delapan alat terdaftar dan masing-masing memanggil titik API yang benar
- [ ] Hasil alat = JSON API tanpa perubahan; tidak ada alat tulis
- [ ] Dengan `UNIFISIKA_API_URL` menunjuk ke aplikasi lokal, `unifisika_search_theories` mengembalikan teori seed
- Verifikasi: `npm --prefix mcp test`

### F-25 — Graf 3D
- [ ] `/graf-3d` menampilkan teori sebagai simpul 3D yang bisa diputar, diperbesar, dan digeser; klik simpul membuka kartu teori yang sama
- [ ] Mode `indeks` (bawaan): ketinggian simpul sebanding `toe_index_inti`, ada penanda puncak "ToE = 1,00"; mode `tahun` dan `bebas` berfungsi dan tersimpan di `?sumbu=`
- [ ] Menyentuh simpul menyorot tetangga dan menampilkan nama serta tipe relasi; kotak cari mengarahkan kamera ke teori
- [ ] Putar otomatis mati secara bawaan dan tidak tersedia saat `prefers-reduced-motion`; tanpa WebGL tampil pesan dengan tautan ke `/peta`
- [ ] Pustaka 3D tidak ada di bundel halaman lain (periksa keluaran `npm run build`)
- Verifikasi: manual di peramban (terang, gelap, 768 px) + `php artisan test --filter=GraphTest`

### F-14 — Pelacak jalur
- [ ] Dua simpul terhubung → rantai tersorot; tidak terhubung → "Tidak ada jalur"
- [ ] Mode variabel menampilkan subgraf teori pemakai
- Verifikasi: `php artisan test --filter=PathTest`

## Fase 4

### F-17 — Usulan pengguna dan tinjauan
- [ ] Usulan pengguna masuk `pending`; kurator melihat banding before/after
- [ ] Sahkan menulis entitas + claim + revision dan membuang cache graf
- [ ] Pengusul = peninjau (non-admin) → 403; tolak tanpa catatan → 422
- [ ] Sebelum email diverifikasi, `/akun/usulan/buat` dan `POST /akun/usulan` menolak (pindahan dari F-19, docs/_archive/23-F-19.md)
- Verifikasi: `php artisan test --filter=ReviewTest`

### F-16 — Impor dan ekspor JSON
- [ ] Pratinjau melaporkan galat per baris tanpa menulis apa pun
- [ ] Konfirmasi membuat `intake_batches(type=json)` + `proposals`, tidak menulis entitas
- [ ] Ekspor menghasilkan berkas yang lulus pratinjau impor
- Verifikasi: `php artisan test --filter=ImportTest`

### F-15 — Pengisian AI lewat API
- [ ] Menjalankan batch membuat job; dengan `LLM_DRIVER=fake` menghasilkan `proposals` ber-`batch_id`
- [ ] Keluaran LLM tidak valid → batch `failed`, tanpa usulan rusak
- [ ] Halaman batch menampilkan status dan statistik
- Verifikasi: `php artisan test --filter=AiBatchTest`

### F-18 — Tanya graf
- [ ] Pertanyaan terpetakan → jawaban + simpul tersorot
- [ ] Intent `unknown` / hasil kosong → pesan baku, tanpa teks karangan
- [ ] Lebih dari 10 permintaan/menit → 429
- Verifikasi: `php artisan test --filter=AskTest`
