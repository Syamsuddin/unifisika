# 08 — ARCHITECTURE

Stack: docs/09_STACK.md. Struktur folder: docs/12_PROJECT_STRUCTURE.md.

## Lapisan
```
Browser: Vue 3 (Inertia pages) ── store graf (satu salinan /graf.json) ── view: Cytoscape / D3 / tabel
   │ Inertia request                         │ fetch JSON
Laravel: Route → Middleware(locale, auth, role) → Controller tipis → FormRequest
   → Service/Action (logika) → Eloquent Model → MySQL
   → Job antrean (batch AI, cek URL sumber) → LlmClient (driver)
```
| Lapisan | Tanggung jawab | Dilarang |
|---|---|---|
| Controller | Terima request, panggil satu Service/Action, kembalikan Inertia/JSON | Logika bisnis, kueri kompleks |
| FormRequest | Validasi + otorisasi masukan | — |
| Service | `GraphService` (bangun+cache graf, BFS jalur), `AnalysisService` (head to head, konflik, rezim, skor), `ToeIndexService` (Indeks ToE, garis dasar, kelengkapan, kepekaan), `ReviewService` (sahkan/tolak → tulis entitas+claims+revisions), `IntakeService` (impor, batch), `GraphQueryService` (jalankan intent; dipakai tanya graf dan API baca) | Akses request/session langsung |
| Support | `ImportValidator`, `LlmClient` + driver, `Translatable` cast | — |
| Vue page | Proyeksi dari store graf; tanpa logika domain di luar penyaringan dan tata letak | Menghitung ulang aturan bisnis (verified, hak akses) |

## Keputusan kunci
| Keputusan | Alasan |
|---|---|
| Satu graf, banyak view: `/graf.json` memuat simpul (teori, eksperimen, masalah) + tepi (relations, experiment_theory, problem_theory) + variabel + pemakaian + `toe_index_inti` per teori | Ukuran ratusan–ribuan simpul; satu sumber untuk 9 view, tanpa kueri per view |
| Cache `graf:{locale}` dibuang setiap ada tulis ke entitas graf (observer, atau `GraphService::flush()` untuk tulis pivot), selalu setelah transaksi terluar di-commit (`DB::afterCommit`; 2026-12-13) | Konsistensi tanpa invalidasi parsial; pembaca bersamaan tidak membangun ulang cache dari isi yang belum di-commit |
| MySQL, tanpa database graf; BFS di PHP atas graf ter-cache | Skala kecil; satu teknologi data |
| Kolom dwibahasa JSON, bukan tabel terjemahan | Hemat ±8 tabel; satu baris = satu entitas |
| Semua jalur masuk non-admin → `proposals` → `ReviewService` | Satu titik penegakan aturan sumber dan pencatatan revisi |
| Tanya graf: LLM hanya memilih intent terdaftar; tidak pernah menghasilkan SQL atau jawaban bebas | Mencegah injeksi dan jawaban karangan |
| `LlmClient` antarmuka + driver dari `.env` | Penyedia bisa diganti tanpa mengubah Service |
| Head to head dan konflik dihitung dari data graf, tanpa tabel aspek tersendiri | Tidak ada fakta ganda; aspek = variabel bersama + relasi `conflicts_with` |
| Rute berbahasa Indonesia, tetap untuk kedua locale; locale di sesi/`users.locale` | Satu set rute; URL stabil |
| Indeks ToE dihitung di server dari graf ter-cache; parameter dan profil di `config/toe_index.php`, bukan di database | Riwayat perubahan bobot tercatat di git; tanpa tabel dan halaman baru |
| Profil dan himpunan pilihan lewat query pada rute yang ada: `GET /kandidat?profil=&himpunan=` | Tidak menambah rute; hasil bisa dibagikan lewat URL |
| Akses mesin = API hanya-baca deterministik; kecerdasan di sisi klien lewat server MCP, bukan AI di dalam API | Hasil bisa diuji, membawa sumber dan status, tanpa biaya model bahasa di server |
| API dan situs memanggil Service yang sama | Satu logika; tidak ada jawaban berbeda antara situs dan API |
| Graf 3D memakai `3d-force-graph`, dimuat malas hanya di `/graf-3d`; sumbu tegak dikunci lewat koordinat tetap simpul (`fy`), bidang datar dibiarkan ke simulasi | Halaman lain tidak menanggung ukuran pustaka 3D; ketinggian membawa makna, bukan hasil acak simulasi |
| Graf 3D melengkapi peta relasi 2D, tidak menggantikannya | 2D tetap tampilan untuk membaca teliti dan padanan aksesibel |

## Intent tanya graf (daftar tertutup)
`theories_using_variables(vars[], mode: all|any)` · `path_between(from, to)` · `ancestors(slug)` · `descendants(slug)` · `theories_by(branch?, status?, pillar?, year_from?, year_to?)` · `conflicts_of(slug)` · `problems_of(slug)` · `candidates_addressing(problem)` · `unknown`.

## Integrasi eksternal
| Integrasi | Lewat | Catatan |
|---|---|---|
| API model bahasa | `App\Support\Llm\LlmClient` | driver awal `anthropic`; kunci di `.env`; hanya dipanggil dari Job dan tanya graf |
| Google OAuth | Laravel Socialite | hanya login |
| Penelusuran web agen AI | [TERBUKA] | sampai diputuskan: AI menyertakan URL, Job `CheckSourceUrl` memeriksa keterjangkauan (HTTP 200) |

## API baca v1 (F-23)
Hanya `GET`, tanpa autentikasi, tanpa sesi, tanpa CSRF; JSON UTF-8. Controller `Api\V1\*` → `GraphQueryService` / `ToeIndexService` → Resource. Daftar rute: Peta Rute di bawah.

Konvensi:
- Amplop sukses `{"data": …, "meta": {"api_version":"v1","locale","generated_at","license"}}`; daftar menambah `meta.page`, `meta.per_page`, `meta.total`. Amplop galat `{"error":{"code","message"}}` (docs/14_ERROR_HANDLING.md).
- Parameter umum: `bahasa=id|en` (default `id`; teks `en` kosong jatuh ke `id` dan objeknya diberi `"fallback": true`), `halaman`, `per_halaman` (default 50, maks 200).
- `Cache-Control: public, max-age=300`. CORS: semua origin, hanya `GET`, hanya di `/api/v1`.
- Setiap objek teori, eksperimen, dan masalah terbuka membawa `review_status` (status terendah di antara klaimnya pada locale yang diminta) dan `url` halaman kanoniknya. Objek detail membawa `claims[]` dan `sources[]`.
- Tidak pernah diekspos: `users`, `social_accounts`, `proposals`, `intake_batches`, `revisions`.
- Perubahan tak-kompatibel → versi baru `/api/v2` (docs/22_CHANGE_POLICY.md).

| Titik | Parameter | Isi `data` |
|---|---|---|
| `/api/v1/rumpun` | — | daftar `{slug, name, weight, counts:{theories, established}}` |
| `/api/v1/teori` | `rumpun`, `status`, `pilar`, `kategori`, `q` (cocok kata pada nama dan ringkasan, kedua locale) | daftar `{slug, name, branch, category, pillar, evidence_status, is_candidate, year_label, summary, review_status, url}` |
| `/api/v1/teori/{slug}` | — | objek daftar + `problem, idea, postulates, gap, equations[], variables[], people[], experiments[], open_problems[], regimes[], toe_index (profil inti), claims[], sources[]`; tiap rezim `{axis, min_exp, max_exp, tested, fuzzy, note, review_status}` |
| `/api/v1/teori/{slug}/relasi` | `kedalaman` 1–3 (default 1) | `{ancestors[], descendants[], limits[], conflicts[], via_variables[]}`; tiap tepi `{type, label, basis, theory:{slug, name}}` |
| `/api/v1/variabel/{slug}` | — | `{slug, symbol, name, unit, dimension, value, kind, is_generic, evolution, theories:[{slug, name, note}]}` |
| `/api/v1/masalah` | `rumpun` | daftar `{slug, name, description, severity, status, criterion, theories:[{slug, name, role}], review_status, url}` |
| `/api/v1/jalur` | `dari`, `ke` (slug teori) | `{found, nodes[], edges[]}` |
| `/api/v1/indeks` | `himpunan` (≤ 12 slug; kosong = garis dasar), `profil` | `{profile, computed_at, index, components:{G,U,R,P}, k, frameworks[], completeness, flags[]}`; bila profil ≠ inti, tambah `index_inti` |

Nama field respons = nama kolom docs/07_DATA_MODEL.md kecuali yang didefinisikan di tabel ini. Kolom dwibahasa dikirim sebagai teks pada locale yang diminta, bukan objek.

## Server MCP (F-24)
Paket terpisah di `mcp/`, memanggil API v1 lewat HTTP(S) (`UNIFISIKA_API_URL`); SDK: docs/09_STACK.md. Dua transport, alat dan aturan yang sama:
- **stdio** — di mesin pemakai; klien MCP (Claude Desktop, Claude Code) menjalankan `node mcp/src/index.js` sebagai proses anak.
- **Streamable HTTP** (Mode Pembaruan 2026-12-12, untuk konektor kustom claude.ai) — `node mcp/src/http.js` di VPS sebagai layanan systemd `unifisika-mcp`, mendengar di `127.0.0.1` (`MCP_HTTP_HOST`, `MCP_HTTP_PORT`); nginx meneruskan `https://unifisika.hsskab.id/mcp` ke proses itu. Ini lokasi nginx, bukan rute Laravel, sehingga tidak masuk Peta Rute. Tanpa sesi (satu instans server per permintaan; `GET`/`DELETE` → 405), tanpa autentikasi, tanpa cookie. Hanya jalur `/mcp` (lainnya 404); `Host` di luar `MCP_ALLOWED_HOSTS` → 403 sebelum API dipanggil; badan > 256 KB → 413. Panggilan alat keluar dari IP VPS sehingga semua pemakai berbagi batas laju `/api/v1` (keputusan pemilik 2026-12-12).

Hasil alat = badan respons API apa adanya; galat API (404/422/429/5xx) menjadi galat alat dengan amplop yang sama.

| Alat | Memanggil |
|---|---|
| `unifisika_list_branches` | `/api/v1/rumpun` |
| `unifisika_search_theories` | `/api/v1/teori` |
| `unifisika_get_theory` | `/api/v1/teori/{slug}` |
| `unifisika_get_relations` | `/api/v1/teori/{slug}/relasi` |
| `unifisika_get_variable` | `/api/v1/variabel/{slug}` |
| `unifisika_list_open_problems` | `/api/v1/masalah` |
| `unifisika_find_path` | `/api/v1/jalur` |
| `unifisika_toe_index` | `/api/v1/indeks` |
| `search` | `/api/v1/teori?q=…&per_halaman=20` |
| `fetch` | `/api/v1/teori/{slug}` |

Aturan alat: hanya baca · hasil = JSON API apa adanya, tanpa diringkas atau ditulis ulang · deskripsi tiap alat menyebut bahwa `review_status` dan `sources` harus ikut disampaikan ke pengguna · galat API diteruskan sebagai galat alat.

`search` dan `fetch` (Mode Pembaruan 2026-12-17, untuk ChatGPT: Deep Research dan company knowledge hanya memakai dua alat berskema tetap ini; pengecualian docs/20 #16 terbatas pada bentuk berikut, keputusan pemilik 2026-12-17). Keduanya dilayani oleh kedua transport, di samping delapan alat di atas.
- `search {query}` → `{results:[{id, title, url}]}` = `slug`, `name`, `url` item daftar `/api/v1/teori`, nilainya tidak diubah, urutan API. Kueri utuh dulu (satu panggilan); bila tak ada hasil, paling banyak tiga kata terpanjang (≥ 3 huruf) dicari terpisah dan hasilnya diurutkan menurut jumlah kata yang cocok. Maksimal 20 hasil.
- `fetch {id}` → `{id, title, text, url, metadata}`; `text` = badan `/api/v1/teori/{slug}` apa adanya; `title`, `url`, dan `metadata` (`review_status`, `evidence_status`, `branch`, `year_label`, `locale`, `license`, `api_version`) disalin dari badan itu.
- Hasil dikirim sebagai `structuredContent` dan sebagai teks JSON yang sama di `content`. Galat API dan `id` yang bisa keluar jalur diperlakukan sama dengan alat lain.

## Peta Rute (113)
Sumber tunggal daftar rute. Peran: docs/05_USER_ROLE.md. Middleware: `publik` = tanpa auth; `publik (dibatasi laju)` = tanpa auth + throttle (docs/21_SECURITY_RULES.md); `pengguna` = `auth`+`verified`; `masuk` = `auth` saja (sesi aktif, email belum tentu terverifikasi — hanya untuk verifikasi email dan keluar); `kurator, admin` = `role:curator,admin`; `admin` = `role:admin`.

| Metode | Path | Halaman atau aksi | Peran | Asal |
|---|---|---|---|---|
| GET | / | Beranda (bola graf 3D, sorotan, statistik) | publik | F-25 (Mode Pembaruan 2026-12-16) |
| GET | /peta | Peta relasi | publik | F-02 |
| GET | /graf-3d | Graf 3D | publik | F-25 |
| GET | /waktu | Garis waktu | publik | F-03 |
| GET | /penyatuan | Pohon penyatuan | publik | F-09 |
| GET | /tokoh | Tokoh: daftar | publik | F-04 |
| GET | /tokoh/{slug} | Tokoh: detail | publik | F-04 |
| GET | /teori/{slug} | Teori: detail | publik | F-01 |
| GET | /variabel | Matriks variabel | publik | F-07 |
| GET | /variabel/{slug} | Variabel: detail | publik | F-07 |
| GET | /konstanta | Kubus konstanta | publik | F-08 |
| GET | /head-to-head | Head to head | publik | F-06 (pindah dari `/`, Mode Pembaruan 2026-12-16) |
| GET | /rezim | Peta rezim | publik | F-10 |
| GET | /frontier | Frontier: daftar | publik | F-11 |
| GET | /frontier/{slug} | Masalah terbuka: detail | publik | F-11 |
| GET | /konflik | Konflik | publik | F-12 |
| GET | /kandidat | Kandidat: perbandingan | publik | F-13 |
| GET | /kandidat/{slug} | Kandidat: detail skor | publik | F-13 |
| GET | /jalur | Pelacak jalur | publik | F-14 |
| GET | /tanya | Tanya graf | publik | F-18 |
| GET | /graf.json | Data graf untuk semua view | publik | F-01 |
| POST | /jalur | Hitung jalur antara dua teori atau jalur variabel | publik | F-14 |
| POST | /tanya | Kirim pertanyaan ke tanya graf | publik (dibatasi laju) | F-18 |
| POST | /bahasa | Ganti bahasa antarmuka | publik | F-20 |
| GET | /api/v1/rumpun | API: daftar rumpun + jumlah teori | publik (dibatasi laju) | F-23 |
| GET | /api/v1/teori | API: daftar teori (saring rumpun, status, pilar, kategori, q) | publik (dibatasi laju) | F-23 |
| GET | /api/v1/teori/{slug} | API: satu teori lengkap + klaim + sumber | publik (dibatasi laju) | F-23 |
| GET | /api/v1/teori/{slug}/relasi | API: relasi satu teori | publik (dibatasi laju) | F-23 |
| GET | /api/v1/variabel/{slug} | API: satu variabel + teori pemakai | publik (dibatasi laju) | F-23 |
| GET | /api/v1/masalah | API: masalah terbuka + teori terkait | publik (dibatasi laju) | F-23 |
| GET | /api/v1/jalur | API: jalur antara dua teori | publik (dibatasi laju) | F-23 |
| GET | /api/v1/indeks | API: Indeks ToE (himpunan, profil; tanpa himpunan = garis dasar) | publik (dibatasi laju) | F-23 |
| GET | /masuk | Masuk | publik | F-19 |
| POST | /masuk | Proses masuk | publik | F-19 |
| GET | /daftar | Daftar | publik | F-19 |
| POST | /daftar | Proses daftar | publik | F-19 |
| POST | /keluar | Keluar | masuk | F-19 |
| GET | /masuk/google | Alihkan ke Google | publik | F-19 |
| GET | /masuk/google/callback | Kembali dari Google | publik | F-19 |
| GET | /sandi/lupa | Lupa sandi | publik | F-19 |
| POST | /sandi/lupa | Kirim tautan reset | publik | F-19 |
| GET | /sandi/reset/{token} | Form reset | publik | F-19 |
| POST | /sandi/reset | Simpan sandi baru | publik | F-19 |
| GET | /email/verifikasi | Verifikasi email | masuk | F-19 |
| GET | /email/verifikasi/{id}/{hash} | Konfirmasi email | masuk | F-19 |
| POST | /email/verifikasi/kirim | Kirim ulang verifikasi | masuk | F-19 |
| GET | /akun/usulan | Usulan saya | pengguna | F-17 |
| GET | /akun/usulan/buat | Form usulan | pengguna | F-17 |
| POST | /akun/usulan | Simpan usulan | pengguna | F-17 |
| GET | /akun/profil | Profil | pengguna | F-19 |
| PATCH | /akun/profil | Simpan profil | pengguna | F-19 |
| GET | /kurasi/tinjauan | Tinjauan: antrean | kurator, admin | F-17 |
| GET | /kurasi/tinjauan/{id} | Tinjauan: detail | kurator, admin | F-17 |
| POST | /kurasi/tinjauan/{id}/sahkan | Sahkan | kurator, admin | F-17 |
| POST | /kurasi/tinjauan/{id}/tolak | Tolak | kurator, admin | F-17 |
| POST | /kurasi/tinjauan/{id}/sumber | Jadikan sumber dari rujukan usulan (URL dari `source_refs`, bukan dari permintaan) | kurator, admin | F-17 (Mode Pembaruan 2026-12-13) |
| GET | /admin | Admin: dasbor | admin | F-05 |
| GET | /admin/teori | Admin teori: daftar | admin | F-05 |
| GET | /admin/teori/buat | Admin teori: form baru | admin | F-05 |
| POST | /admin/teori | Admin teori: simpan | admin | F-05 |
| GET | /admin/teori/{id}/ubah | Admin teori: form ubah | admin | F-05 |
| PUT | /admin/teori/{id} | Admin teori: perbarui | admin | F-05 |
| DELETE | /admin/teori/{id} | Admin teori: hapus | admin | F-05 |
| GET | /admin/tokoh | Admin tokoh: daftar | admin | F-05 |
| GET | /admin/tokoh/buat | Admin tokoh: form baru | admin | F-05 |
| POST | /admin/tokoh | Admin tokoh: simpan | admin | F-05 |
| GET | /admin/tokoh/{id}/ubah | Admin tokoh: form ubah | admin | F-05 |
| PUT | /admin/tokoh/{id} | Admin tokoh: perbarui | admin | F-05 |
| DELETE | /admin/tokoh/{id} | Admin tokoh: hapus | admin | F-05 |
| GET | /admin/variabel | Admin variabel: daftar | admin | F-05 |
| GET | /admin/variabel/buat | Admin variabel: form baru | admin | F-05 |
| POST | /admin/variabel | Admin variabel: simpan | admin | F-05 |
| GET | /admin/variabel/{id}/ubah | Admin variabel: form ubah | admin | F-05 |
| PUT | /admin/variabel/{id} | Admin variabel: perbarui | admin | F-05 |
| DELETE | /admin/variabel/{id} | Admin variabel: hapus | admin | F-05 |
| GET | /admin/eksperimen | Admin eksperimen: daftar | admin | F-05 |
| GET | /admin/eksperimen/buat | Admin eksperimen: form baru | admin | F-05 |
| POST | /admin/eksperimen | Admin eksperimen: simpan | admin | F-05 |
| GET | /admin/eksperimen/{id}/ubah | Admin eksperimen: form ubah | admin | F-05 |
| PUT | /admin/eksperimen/{id} | Admin eksperimen: perbarui | admin | F-05 |
| DELETE | /admin/eksperimen/{id} | Admin eksperimen: hapus | admin | F-05 |
| GET | /admin/masalah | Admin masalah terbuka: daftar | admin | F-11 |
| GET | /admin/masalah/buat | Admin masalah terbuka: form baru | admin | F-11 |
| POST | /admin/masalah | Admin masalah terbuka: simpan | admin | F-11 |
| GET | /admin/masalah/{id}/ubah | Admin masalah terbuka: form ubah | admin | F-11 |
| PUT | /admin/masalah/{id} | Admin masalah terbuka: perbarui | admin | F-11 |
| DELETE | /admin/masalah/{id} | Admin masalah terbuka: hapus | admin | F-11 |
| GET | /admin/kandidat | Admin kandidat: daftar | admin | F-13 |
| GET | /admin/kandidat/buat | Admin kandidat: form baru | admin | F-13 |
| POST | /admin/kandidat | Admin kandidat: simpan | admin | F-13 |
| GET | /admin/kandidat/{id}/ubah | Admin kandidat: form ubah | admin | F-13 |
| PUT | /admin/kandidat/{id} | Admin kandidat: perbarui | admin | F-13 |
| DELETE | /admin/kandidat/{id} | Admin kandidat: hapus | admin | F-13 |
| POST | /admin/teori/{id}/relasi | Tambah relasi | admin | F-02 |
| DELETE | /admin/relasi/{id} | Hapus relasi | admin | F-02 |
| GET | /admin/sumber | Admin sumber | admin | F-21 |
| POST | /admin/sumber | Simpan sumber | admin | F-21 |
| PUT | /admin/sumber/{id} | Perbarui sumber | admin | F-21 |
| DELETE | /admin/sumber/{id} | Hapus sumber | admin | F-21 |
| GET | /admin/media | Admin media | admin | F-04 |
| POST | /admin/media | Unggah media | admin | F-04 |
| DELETE | /admin/media/{id} | Hapus media | admin | F-04 |
| GET | /admin/ai | Pengisian AI | admin | F-15 |
| POST | /admin/ai | Jalankan batch AI | admin | F-15 |
| GET | /admin/ai/{id} | Status batch | admin | F-15 |
| GET | /admin/impor | Impor / Ekspor | admin | F-16 |
| POST | /admin/impor/pratinjau | Pratinjau berkas JSON | admin | F-16 |
| POST | /admin/impor/konfirmasi | Masukkan ke antrean tinjauan | admin | F-16 |
| GET | /admin/ekspor | Unduh JSON | admin | F-16 |
| GET | /admin/pengguna | Admin pengguna | admin | F-05 |
| PATCH | /admin/pengguna/{id}/peran | Ubah peran | admin | F-05 |
| GET | /admin/riwayat | Riwayat perubahan | admin | F-21 |
| POST | /admin/riwayat/{id}/kembalikan | Kembalikan perubahan | admin | F-21 |

Nama rute: kebab path dengan titik, mis. `admin.teori.index`. Controller: lihat docs/12_PROJECT_STRUCTURE.md.
