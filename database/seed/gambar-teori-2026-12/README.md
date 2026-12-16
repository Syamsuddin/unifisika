# Gambar teori (2026-12-17)

Paket gambar untuk kolom baru `theories.image_media_id` (docs/07; Mode Pembaruan, keputusan pemilik 2026-12-17:
gambar dari Wikimedia Commons bila ada, infografis dari data graf bila tidak). **Bukan** isi awal dan bukan format
impor `unifisika.import.v1`: dipasang dengan `php artisan unifisika:theory-images`.

| Berkas | Isi |
|---|---|
| `gambar.json` | Format `unifisika.theory-images.v1`: satu baris per teori (`theory_slug`, `kind` = `commons`/`infografis`, `file`, `license`, `attribution`, `source_url`, ukuran; baris commons juga `commons_file` dan `description_en`) |
| `berkas/*.webp` | Gambarnya, WebP, sisi terpanjang ≤ 960 px (commons) atau 1200×675 (infografis), masing-masing jauh di bawah 2 MB |
| `kurasi.json` | Hasil tinjauan visual satu per satu: gambar Commons yang ditolak beserta alasannya |
| `alat/` | Alat pembuat paket: `kumpulkan.py` (Commons), `olah.php` (raster → WebP), `infografis.php` (infografis) |

## Hasil (basis data lokal, 433 teori)
| | Teori |
|---|---|
| Gambar Commons diterima | 56 |
| Infografis | 377 |
| — tanpa gambar utama berlisensi bebas di Wikipedia | 268 |
| — tanpa artikel Wikipedia (sumber maupun judul persis) | 42 |
| — potret tokoh (filter otomatis) | 4 |
| — gambar kotak samping/navigasi (berkas dipakai ≥ 3 artikel) | 48 |
| — ditolak saat tinjauan visual (`kurasi.json`) | 13 |
| — duplikat berkas | 2 |

Total ukuran `berkas/` ±20 MB.

## Cara memasang
1. Rilis kode cabang ini dan jalankan migrasi `2026_12_17_100001_add_image_media_id_to_theories_table`
   (aditif, kolom NULL-able; backup dulu, docs/25).
2. `php artisan unifisika:theory-images database/seed/gambar-teori-2026-12 --dry-run` lalu tanpa `--dry-run`.
   Tiap baris divalidasi seperti unggah Admin › Media (docs/21: jpeg/png/webp dari isi berkas, maks 2 MB;
   docs/20 #11: lisensi, atribusi, URL sumber wajib). Teori yang sudah bergambar tidak ditimpa; aman diulang.
   Baris untuk teori yang tidak ada di basis data tujuan ditolak dan dilaporkan (perintah keluar dengan gagal),
   baris lain tetap dipasang.
3. Mengganti atau melepas gambar: form teori (Admin › Teori › Ubah, pilihan "Gambar").

## Cara paket dibuat
1. `teori.json` diekspor dari basis data lokal: slug, nama id/en, URL Wikipedia dari sumber klaim seluruh baris.
2. `python3 -I alat/kumpulkan.py teori.json KERJA` — untuk tiap teori: gambar utama halaman Wikipedia yang
   **berlisensi bebas** (`pageimages`, `pilicense=free`), metadata Commons (`extmetadata`: lisensi, pembuat,
   deskripsi), cuplikan 960 px (SVG → PNG, video → bingkai JPG). Teori tanpa sumber Wikipedia dicocokkan dengan
   artikel berjudul **persis** nama en lalu nama id (bukan disambiguasi; ditandai `match=judul-persis`).
   Ditolak otomatis: lisensi di luar PD/CC0/CC BY/CC BY-SA, dan potret tokoh (tokoh sudah tampil di kartu teori).
3. Tinjauan visual lembar kontak, keputusan di `kurasi.json`.
4. `php alat/olah.php KERJA .` — latar transparan diratakan ke putih (diagram tetap terbaca di mode gelap),
   WebP; satu berkas Commons hanya untuk satu teori (pemakai berikutnya → infografis).
5. `php alat/infografis.php KERJA . --site=https://unifisika.hsskab.id` — teori tanpa baris commons.

## Infografis
Isinya hanya data graf yang sudah ada (docs/20: tidak mengarang isi fisika): nama id/en, kategori, rumpun, tahun,
status bukti, ringkasan, sampai dua persamaan (KaTeX), dan tetangga relasi dengan pengelompokan kartu teori
(prasyarat, limit dari, dipakai oleh, limitnya, konflik; paling banyak lima simpul per lajur). Tanda `unverified`
tidak disembunyikan: relasi belum terverifikasi digambar putus-putus dengan legenda, persamaan membawa label
statusnya. Lisensi = lisensi data (`UNIFISIKA_DATA_LICENSE`, MIT); URL sumber = halaman teori di situs.

## Batas yang perlu diketahui peninjau
- **Infografis adalah cuplikan.** Tanggalnya tercetak di gambar. Relasi, persamaan, atau status tinjauan yang
  berubah sesudahnya tidak ikut berubah; buat ulang infografis teori itu lalu pasang lewat form teori.
- **Basis data sumber adalah salinan lokal**, yang tertinggal dari produksi (produksi punya lebih banyak teori dan
  relasi). Teori yang hanya ada di produksi belum punya gambar; infografis teori yang relasinya bertambah di
  produksi tampak kurang lengkap. Untuk hasil terbaik, buat ulang paket dari ekspor produksi.
- Gambar Commons adalah gambar utama artikel menurut editor Wikipedia; beberapa bersifat ilustrasi historis
  (mis. halaman judul buku asli), bukan diagram.
