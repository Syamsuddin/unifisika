# Gambar teori (2026-12-17)

Paket gambar untuk kolom baru `theories.image_media_id` (docs/07; Mode Pembaruan, keputusan pemilik 2026-12-17:
gambar dari Wikimedia Commons bila ada, infografis dari data graf bila tidak). **Bukan** isi awal dan bukan format
impor `unifisika.import.v1`: dipasang dengan `php artisan unifisika:theory-images`.

| Berkas | Isi |
|---|---|
| `gambar.json` | Format `unifisika.theory-images.v1`: satu baris per teori (`theory_slug`, `kind` = `commons`/`infografis`, `file`, `license`, `attribution`, `source_url`, ukuran; baris commons juga `commons_file` dan `description_en`) |
| `berkas/*.webp` | Gambarnya, WebP, sisi terpanjang ≤ 960 px (commons) atau 1200×675 (infografis), masing-masing jauh di bawah 2 MB |
| `kurasi.json` | Hasil tinjauan visual satu per satu: gambar Commons yang ditolak beserta alasannya |
| `alat/` | Alat pembuat paket: `ambil_produksi.py` + `muat_produksi.php` (data produksi publik → salinan sementara), `kumpulkan.py` (Commons), `olah.php` (raster → WebP), `infografis.php` (infografis) |

## Hasil (data produksi 2026-12-17, 503 teori)
| | Teori |
|---|---|
| Gambar Commons diterima | 63 |
| Infografis | 440 |
| — tanpa gambar utama berlisensi bebas di Wikipedia | 327 |
| — tanpa artikel Wikipedia (sumber maupun judul persis) | 42 |
| — potret tokoh (filter otomatis) | 6 |
| — gambar kotak samping/navigasi (berkas dipakai ≥ 3 artikel) | 48 |
| — ditolak saat tinjauan visual (`kurasi.json`) | 15 |
| — duplikat berkas | 2 |

## Cara memasang
1. Rilis kode cabang ini dan jalankan migrasi `2026_12_17_100001_add_image_media_id_to_theories_table`
   (aditif, kolom NULL-able; backup dulu, docs/25).
2. `php artisan unifisika:theory-images database/seed/gambar-teori-2026-12 --dry-run` lalu tanpa `--dry-run`.
   Tiap baris divalidasi seperti unggah Admin › Media (docs/21: jpeg/png/webp dari isi berkas, maks 2 MB;
   docs/20 #11: lisensi, atribusi, URL sumber wajib). Teori yang sudah bergambar tidak ditimpa; aman diulang.
   Baris untuk teori yang tidak ada di basis data tujuan ditolak dan dilaporkan (perintah keluar dengan gagal),
   baris lain tetap dipasang.
3. Memperbarui gambar yang sudah terpasang dari versi paket ini (mis. infografis cuplikan lama):
   `php artisan unifisika:theory-images database/seed/gambar-teori-2026-12 --timpa --dry-run` lalu tanpa
   `--dry-run`. Hanya gambar asal paket yang diganti (atribusi infografis UNIFISIKA atau URL sumber sama dengan
   barisnya); berkas identik dilewati; gambar pilihan admin dari sumber lain dilaporkan dan tidak disentuh. Tiap
   penggantian menulis satu revisi teori, dan media lama yang tidak lagi dipakai dihapus.
4. Mengganti atau melepas gambar satu per satu: form teori (Admin › Teori › Ubah, pilihan "Gambar").

## Cara paket dibuat
Paket dibuat dari **data produksi** yang diambil lewat endpoint publik hanya-baca (tanpa dump basis data):
1. `python3 -I alat/ambil_produksi.py DATA` — `/graf.json`, `GET /api/v1/teori?bahasa=en`, dan
   `GET /api/v1/teori/{slug}` per teori (jeda ±1 s, di bawah batas 60/menit).
2. Basis data salinan sementara (nama wajib berakhiran `_gambar`; `muat_produksi.php` menolak nama lain):
   `DB_DATABASE=unifisika_produksi_gambar php artisan migrate:fresh --force --seed --seeder=BranchSeeder`, lalu
   `DB_DATABASE=unifisika_produksi_gambar php alat/muat_produksi.php DATA`. Dibuang setelah paket jadi.
3. `teori.json` dari DATA: slug, nama id/en, URL Wikipedia dari sumber klaim seluruh baris.
4. `python3 -I alat/kumpulkan.py teori.json KERJA` — untuk tiap teori: gambar utama halaman Wikipedia yang
   **berlisensi bebas** (`pageimages`, `pilicense=free`), metadata Commons (`extmetadata`: lisensi, pembuat,
   deskripsi), cuplikan 960 px (SVG → PNG, video → bingkai JPG). Teori tanpa sumber Wikipedia dicocokkan dengan
   artikel berjudul **persis** nama en lalu nama id (bukan disambiguasi; ditandai `match=judul-persis`).
   Ditolak otomatis: lisensi di luar PD/CC0/CC BY/CC BY-SA, dan potret tokoh (tokoh sudah tampil di kartu teori).
   Hasil lama dipakai ulang; hanya teori baru atau yang URL Wikipedia-nya berubah dikumpulkan lagi.
5. Tinjauan visual lembar kontak, keputusan di `kurasi.json`.
6. `php alat/olah.php KERJA .` — latar transparan diratakan ke putih (diagram tetap terbaca di mode gelap),
   WebP; gambar kotak samping (≥ 3 artikel) ditolak kecuali `izinkan`; satu berkas Commons hanya untuk satu teori.
7. `DB_DATABASE=unifisika_produksi_gambar php alat/infografis.php KERJA . --site=https://unifisika.hsskab.id` —
   teori tanpa baris commons.

## Infografis
Isinya hanya data graf yang sudah ada (docs/20: tidak mengarang isi fisika): nama id/en, kategori, rumpun, tahun,
status bukti, ringkasan, sampai dua persamaan (KaTeX), dan tetangga relasi dengan pengelompokan kartu teori
(prasyarat, limit dari, dipakai oleh, limitnya, konflik; paling banyak lima simpul per lajur). Tanda `unverified`
tidak disembunyikan: relasi belum terverifikasi digambar putus-putus dengan legenda, persamaan membawa label
statusnya. Lisensi = lisensi data (`UNIFISIKA_DATA_LICENSE`, MIT); URL sumber = halaman teori di situs.

## Batas yang perlu diketahui peninjau
- **Infografis adalah cuplikan.** Tanggalnya tercetak di gambar. Relasi, persamaan, atau status tinjauan yang
  berubah sesudahnya tidak ikut berubah; buat ulang infografis teori itu lalu pasang lewat form teori.
- **Teori yang ditambahkan di produksi setelah 2026-12-17** belum ada di paket; perintah pemasangan melaporkan baris
  teori yang tidak ada, dan teori baru diberi gambar dengan menjalankan ulang langkah di atas (hasil lama dipakai ulang).
- Gambar Commons adalah gambar utama artikel menurut editor Wikipedia; beberapa bersifat ilustrasi historis
  (mis. halaman judul buku asli), bukan diagram.
