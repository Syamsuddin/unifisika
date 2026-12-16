# 02 — SCOPE

## In-scope
- 25 fitur di docs/01_PRD.md, dibatasi **Peta Rancangan** yang disetujui: 9 menu, 30 submenu, 48 halaman, 113 rute, 23 tabel, 4 peran (`docs/_MANIFEST.json` → `requirements.blueprint_map`).
- Cakupan isi: 13 rumpun fisika (seed `branches` di docs/07_DATA_MODEL.md); dua pilar RU dan MK diisi paling dalam.

## Out-of-scope
- Aplikasi mobile native
- Perhitungan atau simulasi fisika numerik
- Forum diskusi atau komentar publik
- Bahasa ketiga selain id dan en
- Penilaian kebenaran kandidat ToE oleh sistem (sistem hanya mencatat skor bersumber)
- Database graf terpisah (Neo4j dan sejenisnya)
- Penyimpanan berkas di cloud object storage
- API tulis, kunci API, dan akun mesin (API v1 hanya baca, tanpa kunci)
- Pencarian semantik atau embedding; jawaban prosa buatan AI dari API
- Menu, halaman, rute, atau tabel di luar Peta Rancangan — hanya lewat Mode Pembaruan dengan persetujuan pemilik.
- Tabel relasi untuk tepi eksperimen→eksperimen dan masalah→masalah (2 tepi seed dilewati; lihat docs/16_DEBUGGING_GUIDE.md).

## Asumsi
- [ASUMSI] Versi Laravel dan PHP: stabil terbaru saat inisialisasi
- [ASUMSI] Isi awal 87 konsep, 136 relasi, 80 variabel diimpor dari JSON peta gabungan dengan status unverified
- [ASUMSI] Terjemahan en boleh dibuat AI dan berstatus unverified sampai ditinjau
- [ASUMSI] Impor JSON melewati antrean tinjauan yang sama dengan batch AI
- [ASUMSI] Admin pertama dibuat lewat seeder
- [ASUMSI] Peta Rancangan disetujui apa adanya (46 halaman, 102 rute, 23 tabel) tanpa tiga pangkasan opsional
- [ASUMSI] Ambang kelengkapan kurasi untuk garis dasar: keterhubungan >= 0,9 dan cakupan rumpun >= 0,8
- [ASUMSI] Profil 'ketat' adalah contoh: inti + S08-S12 berbobot 1
- [ASUMSI] Bobot rumpun 0 untuk matematika-penopang, kandidat-penyatuan, teori-terbantah; 1 untuk sepuluh rumpun lain
- [ASUMSI] API v1 terbuka tanpa kunci, dibatasi 60 permintaan/menit per IP (keputusan akses mengikuti rekomendasi; belum dijawab eksplisit)
- [ASUMSI] Server MCP masuk blueprint sekarang sebagai paket Node di folder mcp/ yang berjalan di mesin pemakai (mengikuti rekomendasi)
- [ASUMSI] SDK dan transport server MCP: SDK resmi v2 dengan transport stdio, dipilih saat slice F-24 (2026-12-10) setelah memeriksa dokumentasi terbaru; rincian versi di docs/09_STACK.md
- [ASUMSI] Server MCP juga dilayani lewat Streamable HTTP di VPS (`/mcp`) agar bisa dipakai dari claude.ai web, tanpa autentikasi dan berbagi batas laju `/api/v1` (keputusan pemilik 2026-12-12); rincian di docs/08_ARCHITECTURE.md
- [ASUMSI] Server MCP yang sama juga dipakai dari ChatGPT (konektor/aplikasi MCP kustom ke `https://unifisika.hsskab.id/mcp`, tanpa autentikasi), dengan dua alat tambahan `search` dan `fetch` berskema OpenAI untuk Deep Research; tanpa endpoint baru (keputusan pemilik 2026-12-17); rincian di docs/08_ARCHITECTURE.md
- [ASUMSI] Graf 3D: mode sumbu tegak bawaan = Indeks ToE; pustaka 3d-force-graph (API fx/fy/fz, onNodeClick, cameraPosition diperiksa ke dokumentasi pada 2026-12-04 dan 2026-12-10; versi dikunci 1.80.3 saat F-25, docs/09)
- [ASUMSI] Lisensi isi basis data untuk publik: MIT, diisi lewat `UNIFISIKA_DATA_LICENSE=MIT` dan tampil di `meta.license` API v1 (keputusan pemilik 2026-12-11)
- [ASUMSI] Lisensi kode sumber (aplikasi dan paket mcp/): MIT, berkas `LICENSE` di akar dan `mcp/LICENSE`; menggantikan GPL-3.0-only (keputusan pemilik 2026-12-12)
- [ASUMSI] Domain produksi: `unifisika.hsskab.id` (`APP_URL=https://unifisika.hsskab.id`); VPS: IDCloudHost (Ubuntu 24.04, alias ODIN `VPS2027`), web-root `/var/www/unifisika` (keputusan pemilik 2026-12-12)

## Terbuka
- [TERBUKA] Layanan penelusuran web untuk agen AI
- [TERBUKA] Ketersediaan domain dan kemungkinan bentrok merek untuk nama UNIFISIKA (belum diperiksa)
