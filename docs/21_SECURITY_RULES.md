# 21 — SECURITY_RULES

Peran dan matriks: docs/05_USER_ROLE.md. Kolom sensitif: docs/07_DATA_MODEL.md.

| Area | Aturan |
|---|---|
| Autentikasi | Sesi Laravel (cookie httponly, samesite=lax, secure di produksi). Sandi `Hash::make`, minimal 8 karakter. Verifikasi email wajib sebelum mengusulkan. Google lewat Socialite; pengguna Google dianggap terverifikasi. |
| Otorisasi | Middleware `EnsureRole` di grup rute + Policy/Gate di Service untuk aturan pengusul≠peninjau. Antarmuka menyembunyikan menu, tetapi penegakan selalu di server. |
| Validasi | Setiap aksi tulis memakai FormRequest. Payload JSON (usulan, impor, keluaran LLM) melewati `ImportValidator`: daftar kunci tertutup, slug `[a-z0-9-]`, enum sesuai docs/07, panjang maksimum per kolom. Query `profil` harus nama profil di config (selain itu → `inti`); `himpunan` ≤ 12 slug valid. |
| Keluaran | Vue meng-escape secara bawaan; `v-html` dilarang kecuali keluaran KaTeX (`throwOnError:false`, `trust:false`). URL sumber hanya `http(s)`; tautan keluar `rel="noopener noreferrer"`. |
| Unggah media | Hanya admin; mime jpeg/png/webp; maks 2 MB; nama berkas diacak; simpan di disk `public`; tanpa SVG. |
| LLM | Kunci hanya di server. Teks pengguna (tanya graf) dan isi basis data diperlakukan sebagai data, bukan instruksi. Keluaran LLM selalu diparse sebagai JSON terhadap skema; gagal parse = gagal, tanpa eksekusi sebagian. Intent di luar daftar docs/08 → `unknown`. |
| Rate limit | `/masuk`, `/daftar`, `/sandi/lupa`: 5/menit per IP. `POST /tanya`: 10/menit per IP dan 100/hari per IP. `POST /akun/usulan`: 20/jam per pengguna. `POST /jalur`: 60/menit per IP. `/api/v1/*`: 60/menit per IP [ASUMSI]. Server MCP HTTP `/mcp`: tanpa batas sendiri; panggilan alatnya keluar dari IP VPS sehingga semua pemakai berbagi 60/menit `/api/v1` (keputusan pemilik 2026-12-12). |
| CSRF | Aktif untuk semua rute tulis (bawaan); tidak ada pengecualian. |
| API baca v1 | Hanya `GET`; tanpa sesi dan cookie; semua parameter divalidasi (slug `[a-z0-9-]`, enum tertutup, `per_halaman` ≤ 200, `himpunan` ≤ 12); CORS terbuka hanya untuk `/api/v1` dan hanya `GET`; tidak mengembalikan tabel pengguna, usulan, batch, atau revisi; `q` dicocokkan dengan parameter terikat, bukan disisipkan ke SQL. |
| Server MCP HTTP | Hanya baca dan tanpa autentikasi (datanya sama dengan API publik); dengar di `127.0.0.1`, masuk lewat nginx; hanya jalur `/mcp`; `Host` wajib di `MCP_ALLOWED_HOSTS`; badan maks 256 KB; tanpa sesi dan cookie. |
| Rahasia | Hanya di `.env`; `.env` tidak di-commit; `.env.example` tanpa nilai. |
| Privasi | Email pengguna tidak tampil publik; usulan publik hanya menampilkan nama. [TERBUKA] kebijakan privasi tertulis sebelum rilis publik. |
| Impor | Berkas maks 5 MB; hanya admin; tidak pernah menulis entitas langsung (kecuali `unifisika:seed-import` pada DB kosong). |

Perubahan pada dokumen ini = perubahan keamanan: gerbang manusia (docs/22_CHANGE_POLICY.md).
