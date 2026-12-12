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

### F-24 server MCP lewat HTTP (diminta pemilik 2026-12-12: dipakai dari claude.ai web)
Keputusan pemilik: jatah laju bersama (panggilan alat keluar dari IP VPS dan berbagi batas `/api/v1`); bangun lalu rilis ke produksi.
- [x] `node mcp/src/http.js` melayani MCP Streamable HTTP tanpa sesi di `/mcp`; klien MCP lewat HTTP melihat delapan alat yang sama (nama, anotasi hanya-baca) dan hasil alat = badan API apa adanya, galat API = galat alat (sama dengan stdio) (`mcp/test/http.test.js` "the eight read-only tools…"; uji nyata ke aplikasi lokal: delapan alat OK, 404 → galat alat)
- [x] Hanya `/mcp` yang dilayani (jalur lain 404); `Host` di luar `MCP_ALLOWED_HOSTS` → 403 tanpa memanggil API; badan permintaan > 256 KB → 413; tanpa cookie dan tanpa tulis (`http.test.js` "only /mcp", "Host outside the allowlist", "body over 256 KB" termasuk chunked, "stateless and cookieless"; uji mutasi 4/5 tertangkap, 1 setara: cek `Content-Length` dilapis `readBody`)
- [x] Transport stdio tetap berjalan seperti sebelumnya (tes F-24 lama hijau; `npm --prefix mcp test` 31 tes: 30 lulus, 1 live dilewati tanpa `UNIFISIKA_API_URL`)
- [ ] Produksi: `https://unifisika.hsskab.id/mcp` menjawab `tools/list` dengan delapan alat; ditambahkan sebagai konektor kustom di claude.ai dan satu panggilan alat berhasil (manual)
- Verifikasi: `npm --prefix mcp test` · `php artisan test` · `bash scripts/validate.sh`
