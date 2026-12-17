# 23 — ACCEPTANCE_CRITERIA

Fitur: docs/01_PRD.md. DoD universal: docs/24_DEFINITION_OF_DONE.md. Kriteria antarmuka umum (berlaku semua fitur ber-UI, pola milik docs/26_UI_CONVENTIONS.md): empat state tampil · layak di 768 px dan tanpa gulir samping di 360 px · terang dan gelap terbaca · semua teks dari berkas i18n dua bahasa · aksi destruktif meminta konfirmasi.

Blok verifikasi: perintah di docs/11_COMMANDS.md. "Lulus" = keluar 0 dan semua asersi hijau. Fitur bertanda — diverifikasi manual sesuai butirnya.

Arsip: fitur yang sudah diterima dipindah ke `docs/_archive/23-<kode>.md`.

## Fase 1

Semua fitur fase 1 sudah diterima dan diarsipkan (`docs/_archive/23-F-*.md`).

## Fase 2

Semua fitur fase 2 sudah diterima dan diarsipkan (`docs/_archive/23-F-0*.md`).

## Fase 3

Semua fitur fase 3 sudah diterima dan diarsipkan (`docs/_archive/23-F-10.md`, `docs/_archive/23-F-11.md`, `docs/_archive/23-F-12.md`, `docs/_archive/23-F-13.md`, `docs/_archive/23-F-22.md`, `docs/_archive/23-F-14.md`, `docs/_archive/23-F-23.md`, `docs/_archive/23-F-24.md`, `docs/_archive/23-F-25.md`).

## Fase 4

Semua fitur fase 4 sudah diterima dan diarsipkan (`docs/_archive/23-F-17.md`, `docs/_archive/23-F-16.md`, `docs/_archive/23-F-15.md`, `docs/_archive/23-F-18.md`).

## Pembaruan (Mode Pembaruan)

Rezim di jalur masuk (memperluas F-16, F-15, F-17 untuk data F-10; disetujui pemilik 2026-12-11) sudah memenuhi kriterianya dan diarsipkan (`docs/_archive/23-F-10-jalur-masuk.md`).

Status tinjauan per rezim (diminta pemilik 2026-12-12) sudah memenuhi kriterianya dan diarsipkan (`docs/_archive/23-F-10-klaim-rezim.md`).

Beranda graf 3D dan pemindahan Head to head ke Analisis (diminta pemilik 2026-12-16) sudah memenuhi kriterianya dan diarsipkan (`docs/_archive/23-F-25-beranda.md`).

### F-17 jadikan sumber dari rujukan usulan (diminta pemilik 2026-12-13)
Keputusan pemilik: kurator juga boleh, terbatas pada rujukan usulan yang sedang ia tinjau; ubah, hapus, dan tambah sumber bebas tetap khusus admin (docs/05).
- [x] Di `/kurasi/tinjauan/{id}` usulan `pending`, peninjau yang berhak melihat tombol "Jadikan sumber" pada rujukan yang URL-nya belum ada di `sources`; dialog berisi judul (terisi nama host), penulis, tahun, jenis, dan URL yang tidak bisa diubah. Simpan menulis satu baris `sources` lewat ReviewService, lalu sumber itu langsung terpilih di panel sahkan (ReviewSourceTest; peramban Kitesurf, DB sekali-pakai, kurator uji: dialog terisi nama host, URL `A–B` tetap, judul kosong → "Judul wajib diisi." dialog tetap terbuka, simpan → flash + sumber terpilih di panel sahkan; baris `sources` benar)
- [x] Rujukan yang URL-nya sudah tercatat ditandai "Sudah tercatat" dengan tombol "Pakai" (memilih sumber itu); mengirim ulang URL yang sama tidak membuat baris kedua (ReviewSourceTest "tidak mencatat URL yang sama dua kali"; peramban: "Pakai sumber ini" memilih sumber dan berubah jadi "Terpilih")
- [x] URL selalu diambil dari `proposals.source_refs` di server (kunci `ref` = indeks rujukan); URL di badan permintaan diabaikan. Indeks tak ada atau usulan bukan `pending` → 422 tanpa menulis; pengguna biasa dan tamu ditolak; kurator pengusul usulan itu ditolak (403) seperti saat mengesahkan, admin boleh (ReviewSourceTest: URL penyusup diabaikan, 7 kasus 422 tanpa tulis, usulan tanpa rujukan, matriks peran; uji mutasi cek URL ganda tertangkap)
- [x] Judul wajib ≤ 300, penulis ≤ 300, tahun bilangan, jenis dari `sources.kind`; teks dua bahasa; empat state dan 360 px tanpa gulir samping (ReviewSourceTest 422; peramban: id/en lengkap, 360 px gelap tanpa gulir samping setelah kolom `.side` dibatasi `minmax(0, 1fr)`, galat tampil di dialog, console 0 galat)
- Verifikasi: `php artisan test --filter=ReviewSourceTest` · `php artisan test` · `bash scripts/validate.sh`

### F-24 server MCP lewat HTTP (diminta pemilik 2026-12-12: dipakai dari claude.ai web)
Keputusan pemilik: jatah laju bersama (panggilan alat keluar dari IP VPS dan berbagi batas `/api/v1`); bangun lalu rilis ke produksi.
- [x] `node mcp/src/http.js` melayani MCP Streamable HTTP tanpa sesi di `/mcp`; klien MCP lewat HTTP melihat delapan alat yang sama (nama, anotasi hanya-baca) dan hasil alat = badan API apa adanya, galat API = galat alat (sama dengan stdio) (`mcp/test/http.test.js` "the eight read-only tools…"; uji nyata ke aplikasi lokal: delapan alat OK, 404 → galat alat)
- [x] Hanya `/mcp` yang dilayani (jalur lain 404); `Host` di luar `MCP_ALLOWED_HOSTS` → 403 tanpa memanggil API; badan permintaan > 256 KB → 413; tanpa cookie dan tanpa tulis (`http.test.js` "only /mcp", "Host outside the allowlist", "body over 256 KB" termasuk chunked, "stateless and cookieless"; uji mutasi 4/5 tertangkap, 1 setara: cek `Content-Length` dilapis `readBody`)
- [x] Transport stdio tetap berjalan seperti sebelumnya (tes F-24 lama hijau; `npm --prefix mcp test` 31 tes: 30 lulus, 1 live dilewati tanpa `UNIFISIKA_API_URL`)
- [ ] Produksi: `https://unifisika.hsskab.id/mcp` menjawab `tools/list` dengan delapan alat; ditambahkan sebagai konektor kustom di claude.ai dan satu panggilan alat berhasil (manual)
- Verifikasi: `npm --prefix mcp test` · `php artisan test` · `bash scripts/validate.sh`

### F-24 server MCP untuk ChatGPT: `search` dan `fetch` (diminta pemilik 2026-12-17)
Keputusan pemilik: tambah dua alat ke server `/mcp` yang ada (bukan endpoint baru), dengan pengecualian docs/20 #16 terbatas pada bentuk hasil OpenAI.
- [x] `tools/list` memuat delapan alat lama ditambah `search` (input `query`) dan `fetch` (input `id`), semuanya hanya-baca, keduanya dengan `outputSchema`, lewat stdio dan HTTP (`mcp/test/chatgpt.test.js` "search and fetch are listed…", `tools.test.js`, `http.test.js` 10 alat)
- [x] `search` → `{results:[{id,title,url}]}` dari `slug`/`name`/`url` item `/api/v1/teori` tanpa diubah, sebagai `structuredContent` dan teks JSON; kueri utuh satu panggilan; tanpa hasil → maks tiga kata terpanjang diurutkan menurut jumlah cocok; maks 20 hasil (`chatgpt.test.js` "one API call for the phrase", "no hit for the phrase", "single word…", "longer than the API q limit", "capped")
- [x] `fetch` → `{id,title,text,url,metadata}` dengan `text` = badan `/api/v1/teori/{slug}` byte demi byte; 404/429 dan galat jaringan → galat alat beramplop sama; `id` yang bisa keluar jalur ditolak sebelum permintaan (`chatgpt.test.js`; uji mutasi 6/6 tertangkap; uji nyata ke API produksi: tiga kueri `search`, `fetch newtongrav`, 404)
- [ ] Produksi: setelah rilis, `https://unifisika.hsskab.id/mcp` menjawab `tools/list` dengan sepuluh alat; ditambahkan di ChatGPT sebagai server MCP kustom (tanpa autentikasi) dan satu panggilan `search` + `fetch` berhasil (manual)
- Verifikasi: `npm --prefix mcp test` · `bash scripts/validate.sh`

### F-04 gambar teori: opsi `--timpa` (diminta pemilik 2026-12-17)
Keputusan pemilik: ganti 433 infografis lama dengan versi paket dari data produksi, tanpa menyentuh gambar pilihan admin.
- [x] `unifisika:theory-images --timpa` mengganti gambar terpasang yang berasal dari paket (atribusi berawalan `UNIFISIKA — infografis dari data graf`, atau URL sumber sama dengan barisnya) dengan satu revisi teori per penggantian, lalu menghapus media lama beserta berkasnya bila tidak lagi dipakai; `--dry-run` tidak menulis; tanpa `--timpa` perilaku lama tetap (`tests/Feature/TheoryImageTest.php` "--timpa mengganti infografis…")
- [x] Berkas yang isinya identik dengan media terpasang dilewati tanpa media atau revisi baru; gambar pilihan admin dari sumber lain dilaporkan "tidak ditimpa" dan tidak disentuh; media lama yang masih dipakai teori lain tidak dihapus (`TheoryImageTest` tiga uji `--timpa` lain; uji mutasi 6/6 tertangkap)
- [ ] Produksi: `--timpa --dry-run` lalu `--timpa` atas paket `gambar-teori-2026-12`; infografis lama terganti, jumlah media yatim 0 (manual)
- Verifikasi: `php artisan test --filter=TheoryImageTest` · `php artisan test` · `bash scripts/validate.sh`
