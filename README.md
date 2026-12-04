<div align="center">

# UNIFISIKA

**Atlas teori fisika dan ukuran jaraknya menuju Theory of Everything.**
*An atlas of physics theories and their distance to a Theory of Everything.*

[![Lisensi: GPL-3.0-only](https://img.shields.io/badge/lisensi-GPL--3.0--only-blue.svg)](LICENSE)
[![Versi](https://img.shields.io/badge/versi-0.1.0-informational.svg)](CHANGELOG.md)
[![Status](https://img.shields.io/badge/status-pra--rilis-orange.svg)](#status-proyek)
[![PHP](https://img.shields.io/badge/PHP-%E2%89%A5%208.3-777bb4.svg)](https://www.php.net/)
[![Laravel](https://img.shields.io/badge/Laravel-13-ff2d20.svg)](https://laravel.com/)
[![Vue](https://img.shields.io/badge/Vue-3-42b883.svg)](https://vuejs.org/)
[![MySQL](https://img.shields.io/badge/MySQL-8-4479a1.svg)](https://www.mysql.com/)

</div>

---

## In English

UNIFISIKA is a knowledge-graph information system for physics theories. Every theory, experiment, open problem, and physical variable is stored as one sourced graph in a relational database. The same data drives ten views (relation map, 3D graph, timeline, general relativity vs. quantum mechanics head-to-head, and others), five analysis tools, and a **ToE Index** (0–1). The ToE Index measures how far a single theory, a chosen set of theories, or all established physics is from a Theory of Everything, against explicit and weighted criteria.

Every field carries provenance: its origin, a review status (`unverified` → `sourced` → `verified`), its source, and a full revision history. Nothing can be `verified` without a source, and the `unverified` flag is never hidden. The interface and content are bilingual (Indonesian and English). The machine-readable side is a read-only public API (`/api/v1`) and an MCP server for AI assistants; both are planned for phase 3.

**Honest limits:** UNIFISIKA maps the requirements and gaps on the way to a ToE. It does not discover a ToE and does not judge whether a candidate theory is true.

The project is pre-release (v0.2.0) and under active development. The rest of this document is in Indonesian.

---

## Daftar isi

- [Tentang](#tentang)
- [Status proyek](#status-proyek)
- [Fitur](#fitur)
- [Prinsip editorial dan ilmiah](#prinsip-editorial-dan-ilmiah)
- [Model data dan asal-usul](#model-data-dan-asal-usul)
- [Indeks ToE](#indeks-toe)
- [Isi awal](#isi-awal)
- [Arsitektur dan teknologi](#arsitektur-dan-teknologi)
- [Memulai](#memulai)
- [Pengujian dan mutu kode](#pengujian-dan-mutu-kode)
- [Struktur repositori](#struktur-repositori)
- [Dokumentasi](#dokumentasi)
- [Berkontribusi](#berkontribusi)
- [Keamanan](#keamanan)
- [Lisensi](#lisensi)
- [Cara mengutip](#cara-mengutip)

---

## Tentang

### Masalah

Teori fisika tersebar di buku dan artikel sebagai cerita yang terpisah-pisah. Beberapa hal tidak pernah terlihat dalam satu tempat: hubungan antarteori, variabel yang dipakai bersama, wilayah berlakunya masing-masing teori, dan titik tabrakan relativitas umum (RU) dengan mekanika kuantum (MK). Akibatnya, gap menuju *Theory of Everything* (ToE) sulit dipetakan.

### Pendekatan

UNIFISIKA menyimpan seluruh teori fisika sebagai **satu graf pengetahuan bersumber**:

- **Simpul**: teori, eksperimen, dan masalah terbuka.
- **Tepi bertipe**: pewarisan, prasyarat matematis, limit, penyatuan, konflik, serta uji eksperimental.
- **Variabel fisis**: lengkap dengan satuan SI, dimensi, dan peran di tiap teori.

Semua view adalah proyeksi dari data yang sama, sehingga tidak ada fakta yang disimpan dua kali.

### Pengguna sasaran

| Peran | Kebutuhan |
|---|---|
| Pengunjung (pelajar, pengajar, peminat fisika) | Menjelajah teori, relasi, sejarah, dan gap tanpa akun |
| Kontributor (pengguna terdaftar) | Mengusulkan koreksi dan isi baru beserta sumbernya |
| Kurator | Meninjau usulan: membandingkan, mengesahkan, atau menolak dengan catatan |
| Admin | Mengelola entitas, sumber, media, pengguna, dan pengisian massal |

### Batas jujur

UNIFISIKA **memetakan syarat dan gap** menuju ToE. Sistem ini **tidak menemukan ToE** dan **tidak menilai kebenaran** teori kandidat. Skor kandidat hanya mencatat capaian yang bersumber pada kriteria yang sama untuk semua kandidat.

---

## Status proyek

> **Pra-rilis.** Belum ada instans publik dan API belum dibuka. Lisensi isi basis data belum ditetapkan (lihat [Lisensi](#lisensi)).

Pengembangan berjalan per *vertical slice* menurut [docs/03_ROADMAP.md](docs/03_ROADMAP.md). Satu fase baru dimulai setelah kriteria terima fase sebelumnya ([docs/23_ACCEPTANCE_CRITERIA.md](docs/23_ACCEPTANCE_CRITERIA.md)) lulus.

| Fase | Tujuan yang bisa didemokan | Status |
|---|---|---|
| 1 | Ensiklopedia graf dua pilar bisa dijelajahi publik dan dikelola admin | **Berjalan** |
| 2 | Beranda *head to head* RU vs MK berfungsi dari data graf | Direncanakan |
| 3 | Alat analisis gap berjalan dan datanya bisa diambil mesin | Direncanakan |
| 4 | Isi bertambah lewat tiga jalur dengan satu antrean tinjauan | Direncanakan |

Kemajuan Fase 1:

| Slice | Fitur | Status |
|---|---|---|
| Akun dan dwibahasa | F-19, F-20 | Selesai (v0.1.0) |
| Skema inti dan *seed import* | F-01 (bagian 1) | Selesai (v0.2.0) |
| `/graf.json` dan kartu teori | F-01 (bagian 2), F-21 (butir 1) | Selesai (v0.2.0) |
| Peta relasi | F-02 | Selesai (v0.2.0) |
| Panel admin bagian 1: dasbor, teori, pengguna | F-05, F-21 (butir 2) | Selesai (v0.2.0) |
| Panel admin bagian 2: tokoh, variabel, eksperimen, sumber, riwayat | F-05, F-21 | Berikutnya |
| Garis waktu, tokoh dan media | F-03, F-04 | Direncanakan |

Riwayat perubahan lengkap ada di [CHANGELOG.md](CHANGELOG.md).

---

## Fitur

Ada 25 fitur, semuanya berprioritas MVP. Spesifikasi lengkap ada di [docs/01_PRD.md](docs/01_PRD.md).

<details>
<summary><strong>Fase 1 — Jelajah dan pengelolaan</strong></summary>

| Kode | Fitur | Ringkasan |
|---|---|---|
| F-01 | Data graf inti dan kartu teori | Tabel inti graf, endpoint `/graf.json`, kartu teori tujuh bagian (modal dan halaman penuh) |
| F-02 | Peta relasi | Graf teori dengan relasi bertipe; sorot dan saring |
| F-03 | Garis waktu | Simpul pada sumbu waktu |
| F-04 | Jelajah tokoh dan foto | Profil tokoh dengan foto berlisensi dan beratribusi |
| F-05 | Panel admin | CRUD entitas, dasbor, kelola peran |
| F-19 | Akun dan login | Email dan sandi dengan verifikasi, Google OAuth, profil |
| F-20 | Dwibahasa | Antarmuka dan isi `id`/`en` dengan pengalih bahasa |
| F-21 | Asal-usul, sumber, riwayat | Klaim per isian, sumber, revisi, dan pemulihan revisi |

</details>

<details>
<summary><strong>Fase 2 — Head to head RU vs MK</strong></summary>

| Kode | Fitur | Ringkasan |
|---|---|---|
| F-06 | Head to head | RU vs MK per aspek: akar bersama, jembatan, zona tabrakan, kandidat |
| F-07 | Variabel dan matriks | Variabel, satuan, dan peran per teori; matriks variabel × teori |
| F-08 | Kubus konstanta | Teori dikelompokkan menurut pemakaian *c*, *G*, *ħ* |
| F-09 | Pohon penyatuan | Pohon dari relasi `unifies` |

</details>

<details>
<summary><strong>Fase 3 — Analisis gap dan akses mesin</strong></summary>

| Kode | Fitur | Ringkasan |
|---|---|---|
| F-10 | Peta rezim | Rentang berlaku per sumbu skala; wilayah kosong |
| F-11 | Papan frontier | Masalah terbuka dan teori terkait |
| F-12 | Pemeriksa konflik | Relasi `conflicts_with` beserta variabel penyebabnya |
| F-13 | Kartu skor kandidat | Skor kandidat ToE pada kriteria yang sama |
| F-14 | Pelacak jalur | Jalur terpendek antara dua teori; jalur satu variabel |
| F-22 | Indeks ToE | Skor 0–1 untuk satu teori, himpunan pilihan, atau fisika mapan |
| F-23 | API baca publik v1 | Delapan titik `GET /api/v1/*`, hanya baca, tanpa kunci |
| F-24 | Server MCP | Delapan alat baca untuk asisten AI, 1:1 dengan API v1 |
| F-25 | Graf 3D | Graf gaya-pegas tiga dimensi; sumbu tegak = Indeks ToE, tahun, atau bebas |

</details>

<details>
<summary><strong>Fase 4 — Pertumbuhan isi lewat tinjauan</strong></summary>

| Kode | Fitur | Ringkasan |
|---|---|---|
| F-15 | Pengisian AI lewat API | Batch draf masuk antrean tinjauan; tidak pernah langsung terbit |
| F-16 | Impor dan ekspor JSON | Berkas `unifisika.import.v1` dengan pratinjau dan konfirmasi |
| F-17 | Usulan pengguna dan tinjauan | Antrean banding–sahkan–tolak |
| F-18 | Tanya graf | Pertanyaan bahasa biasa → intent kueri terdaftar → hasil tersorot |

</details>

---

## Prinsip editorial dan ilmiah

Sebagai rujukan ilmiah, UNIFISIKA menerapkan disiplin editorial yang lazim dalam penerbitan fisika. Prinsip berikut ditetapkan di blueprint dan **ditegakkan oleh kode dan tes**, bukan sekadar anjuran. Prinsip yang fiturnya belum dibangun diberi tanda *(direncanakan)*.

1. **Setiap pernyataan punya asal-usul.** Setiap isian tercatat sebagai klaim dengan asal (`ai`, `web`, `admin`, `user`), tingkat keyakinan, dan status tinjauan.
2. **Tidak ada `verified` tanpa sumber.** Status `verified` mensyaratkan rujukan ke tabel `sources` (judul, penulis, tahun, URL, jenis: makalah, buku, web). Upaya menyimpannya tanpa sumber ditolak dengan galat 422 *(direncanakan, F-21)*. Status ini juga tidak bisa diisi lewat *mass assignment*.
3. **Status `unverified` tidak pernah disembunyikan.** Lencana status tinjauan tampil di setiap isian kartu dan dibawa di setiap respons API.
4. **Riwayat lengkap dan dapat dipulihkan.** Setiap tulis entitas menambah satu baris `revisions` (sebelum dan sesudah). Memulihkan revisi juga tercatat sebagai revisi baru *(pemulihan direncanakan, F-21)*.
5. **Satu antrean tinjauan untuk semua jalur.** Usulan pengguna, impor JSON, dan draf AI melewati validator yang sama dan dinilai kurator. Pengusul tidak boleh meninjau usulannya sendiri, dan penolakan wajib disertai catatan *(direncanakan, F-15–F-17)*.
6. **AI tidak menulis fakta.** Model bahasa hanya menghasilkan draf yang masuk antrean tinjauan, atau memilih intent kueri dari daftar tertutup. AI tidak pernah menulis entitas langsung, menghasilkan SQL, atau menjawab dengan prosa bebas *(direncanakan, F-15, F-18)*.
7. **Tidak ada isi fisika karangan di kode.** Tahun, nama, angka, dan rumus hanya berasal dari data bersumber, tidak pernah dari kode, seeder, atau tes.
8. **Tingkat bukti dibedakan.** Relasi limit dan capaian kandidat dibedakan menurut dasar buktinya: `author_claim` (klaim penulis teori), `independent` (penurunan independen), atau `experimental` (uji eksperimen).

### Konvensi notasi

| Aspek | Konvensi |
|---|---|
| Satuan | SI untuk semua variabel (`variables.unit`), disertai dimensi (`variables.dimension`) |
| Rumus | LaTeX, dirender dengan [KaTeX](https://katex.org/); rumus yang tidak terurai ditampilkan apa adanya, tidak dibuang |
| Simbol | Identitas variabel peka huruf besar-kecil (`G` ≠ `g`); simbol yang sama boleh dipakai variabel berbeda |
| Tahun | Teks tampil apa adanya (`year_label`, mis. rentang tahun); tahun urut numerik dengan nilai negatif untuk SM |
| Rezim | Batas rentang berlaku dalam log₁₀ pada sumbu panjang (m), energi (eV), kecepatan (*c*), dan gravitasi (*φ*) |
| Bahasa | Kolom isi dwibahasa `{id, en}`; `en` yang kosong tampil sebagai `id` dengan lencana "belum diterjemahkan" |

---

## Model data dan asal-usul

Skema lengkap: [docs/07_DATA_MODEL.md](docs/07_DATA_MODEL.md). Diagram berikut menggambarkan skema rancangan; tabel `people` dan `regimes` dibuat bersama fiturnya (F-04, F-10).

```mermaid
erDiagram
    branches ||--o{ theories : "rumpun"
    theories ||--o{ relations : "dari / ke"
    theories ||--o{ equations : "memuat"
    theories }o--o{ variables : "theory_variable"
    theories }o--o{ experiments : "experiment_theory"
    theories }o--o{ open_problems : "problem_theory"
    theories }o--o{ people : "theory_person"
    theories ||--o{ regimes : "wilayah berlaku"
    claims }o--|| sources : "bersumber"
    claims }o--|| theories : "subjek (morf)"
    revisions }o--|| theories : "subjek (morf)"
```

### Tipe relasi teori → teori

| Tipe | Makna |
|---|---|
| `inherits` | Teori tujuan mewarisi konsep dari teori asal |
| `math_prerequisite` | Teori asal adalah prasyarat matematis teori tujuan |
| `challenges` | Teori asal menantang teori tujuan |
| `limit_of` | Teori tujuan adalah limit dari teori asal; dasar bukti dicatat (`basis`) |
| `unifies` | Teori asal disatukan ke dalam teori tujuan |
| `conflicts_with` | Kedua teori bertentangan |

Tepi eksperimen → teori bertipe `tests`, `refutes`, `motivates`, dan `enabled_by`. Tepi masalah terbuka → teori bertipe `involves` dan `addresses`.

### Status tinjauan

| Status | Arti |
|---|---|
| `unverified` | Belum ditinjau; status bawaan untuk isi awal dan draf AI |
| `sourced` | Memiliki rujukan yang dapat dijangkau, tetapi belum disahkan kurator |
| `verified` | Disahkan kurator dengan sumber terikat |

---

## Indeks ToE

Indeks ToE (F-22) mengukur capaian himpunan teori $S$ menuju ToE pada skala 0–1. Spesifikasi lengkap, termasuk parameter dan sifat yang wajib diuji, ada di [docs/06_BUSINESS_PROCESS.md](docs/06_BUSINESS_PROCESS.md) §P5. Nilai parameternya disimpan di `config/toe_index.php`, bukan di basis data, sehingga setiap perubahan bobot tercatat di riwayat git.

> **Status:** spesifikasi sudah final; implementasi dijadwalkan di Fase 3.

```math
I(S) = G \cdot U \cdot \bigl(\alpha R + (1-\alpha) P\bigr), \qquad 0 \le I \le 1
```

| Komponen | Definisi ringkas |
|---|---|
| $G$ (gerbang) | 0 bila ada anggota $S$ berstatus `refuted`; selain itu 1 |
| $U$ (kesatuan) | $U = k^{-\beta}$, dengan $k$ jumlah kerangka mandiri di $S$ yang tidak terjangkau dari anggota lain lewat rantai `limit_of` |
| $R$ (reproduksi) | Rerata berbobot keterjangkauan teori mapan oleh $S$ lewat rantai `limit_of`, dikalikan bobot bukti terkecil di rantai |
| $P$ (penyelesaian) | Rerata berbobot capaian bersumber pada syarat ToE (S01–S13) menurut profil yang dipilih |

```math
R = \frac{\sum_{t \in T} w_t\, e_t}{\sum_{t \in T} w_t}, \qquad
P = \frac{\sum_i w_i\, c_i}{\sum_i w_i}
```

Parameter bawaan: $\alpha = 0{,}5$ dan $\beta = 0{,}5$. Angka indeks selalu ditampilkan bersama nama profil, tanggal hitung, keempat komponen, dan daftar kerangka mandiri. Garis dasar yang berada di bawah ambang kelengkapan kurasi diberi tanda "kurasi belum cukup".

---

## Isi awal

Isi awal ada di [`database/seed/peta-awal.json`](database/seed/peta-awal.json), dengan format `unifisika.import.v1`.

| Entitas | Jumlah |
|---|---|
| Teori | 62 |
| Eksperimen | 23 |
| Masalah terbuka | 2 |
| Variabel | 80 |
| Relasi teori → teori | 99 |
| Tepi eksperimen → teori | 31 |
| Tepi masalah → teori | 4 |
| Persamaan | 56 |
| Rumpun fisika | 13 |

Semua isi awal tercatat dengan klaim `origin=ai` dan `review_status=unverified`, dan teks bahasa Inggrisnya masih kosong. Isi ini **bukan rujukan terverifikasi** sampai ditinjau kurator. Target metrik Fase 1 adalah 100% klaim isi awal berstatus `verified` dan bersumber untuk locale `id`.

---

## Arsitektur dan teknologi

UNIFISIKA adalah satu aplikasi web *monolith* (Laravel + Inertia). Rincian keputusan arsitektur ada di [docs/08_ARCHITECTURE.md](docs/08_ARCHITECTURE.md).

```
Peramban: Vue 3 (halaman Inertia) ── store graf Pinia (satu salinan /graf.json) ── view: Cytoscape / D3 / 3d-force-graph
Server:   Controller tipis → Service (GraphService, AnalysisService, ToeIndexService, ReviewService, IntakeService)
          → Model Eloquent → MySQL 8         Cache graf:{locale}, dibuang setiap tulis entitas graf
Mesin:    /api/v1 (hanya baca) ← server MCP (paket mcp/, berjalan di mesin pemakai)
```

| Lapisan | Teknologi |
|---|---|
| Bahasa dan framework | PHP ≥ 8.3, Laravel 13 |
| Basis data | MySQL 8 (tanpa basis data graf; penelusuran graf dilakukan di PHP atas graf ter-cache) |
| Antarmuka | Vue 3 (Composition API) melalui Inertia.js, Pinia, vue-i18n |
| Visualisasi | Cytoscape.js (graf 2D), D3 (garis waktu, rezim, pohon), 3d-force-graph (graf 3D) |
| Rumus | KaTeX |
| Auth sosial | Laravel Socialite (Google) |
| Antrean | Driver `database` |
| Tes dan mutu | Pest, Laravel Pint, ESLint, Prettier |

Beberapa pilihan **sengaja tidak dipakai**: jQuery, Tailwind CSS, pustaka komponen UI, basis data graf, SPA terpisah, API tulis publik, dan tabel terjemahan. Alasannya tercatat di [docs/09_STACK.md](docs/09_STACK.md).

---

## Memulai

### Prasyarat

- PHP ≥ 8.3 dengan ekstensi `pdo_mysql`, `mbstring`, `intl`, `gd`, `zip`
- Composer
- Node.js ≥ 20
- MySQL 8

### Instalasi

```bash
git clone https://github.com/Syamsuddin/unifisika.git
cd unifisika

composer install
npm install

cp .env.example .env
php artisan key:generate
```

Isi variabel `.env` yang dibutuhkan, minimal `DB_*`, `APP_URL`, `MAIL_*`, `UNIFISIKA_ADMIN_EMAIL`, dan `UNIFISIKA_ADMIN_PASSWORD`. Daftar lengkapnya ada di [docs/10_DEV_ENV.md](docs/10_DEV_ENV.md). Jangan pernah meng-*commit* berkas `.env`.

### Setup awal

Buat basis data kosong dengan *charset* `utf8mb4`, lalu jalankan perintah berikut secara berurutan:

```bash
php artisan migrate
php artisan db:seed                                              # rumpun + admin pertama
php artisan unifisika:seed-import database/seed/peta-awal.json   # isi awal (hanya pada graf kosong)
php artisan storage:link
```

> `unifisika:seed-import` hanya untuk isi awal pada basis data yang masih kosong, dan akan menolak berjalan bila graf sudah berisi. Impor berikutnya wajib melalui antrean tinjauan (F-16).

### Menjalankan secara lokal

```bash
php artisan serve        # terminal 1
npm run dev              # terminal 2
php artisan queue:work --tries=1   # terminal 3, bila memakai antrean
```

### Perintah lain

| Tujuan | Perintah |
|---|---|
| Buang cache graf | `php artisan unifisika:graph-flush` |
| Build aset produksi | `npm run build` |
| Rollback migrasi ⚠️ | `php artisan migrate:rollback --step=1` |
| Validasi blueprint | `bash scripts/validate.sh` |

Daftar lengkap ada di [docs/11_COMMANDS.md](docs/11_COMMANDS.md).

---

## Pengujian dan mutu kode

```bash
php artisan test                          # seluruh suite (Pest, MySQL)
php artisan test --filter=GraphTest       # satu kelompok tes
vendor/bin/pint                           # format PHP
npm run lint                              # ESLint + Prettier
```

Tes memakai basis data MySQL terpisah (lihat `phpunit.xml`). Strategi dan cakupan wajib tes ada di [docs/13_TESTING.md](docs/13_TESTING.md). Menghijaukan tes dengan menghapus atau melonggarkan asersi dilarang.

---

## Struktur repositori

```
app/
  Http/Controllers/     # controller tipis (publik, Auth, Account, Admin, Api/V1)
  Services/             # logika domain: GraphService, IntakeService, ...
  Models/               # satu model per tabel entitas
  Observers/            # GraphCacheObserver membuang cache graf
  Support/              # ImportValidator, cast Translatable
  Console/Commands/     # unifisika:seed-import, unifisika:graph-flush
database/
  migrations/ · seeders/ · seed/peta-awal.json
resources/
  js/Pages/             # satu berkas per halaman
  js/Components/        # inventaris komponen (TheoryCard, Modal, Formula, ...)
  js/stores/graph.js    # satu-satunya penyimpan graf di klien
  js/i18n/{id,en}.json  # teks antarmuka
  css/tokens.css        # token desain (satu-satunya rumah nilai visual)
routes/web.php          # rute situs
tests/{Feature,Unit}/
docs/                   # blueprint 00–26
```

---

## Dokumentasi

Proyek ini dibangun dari **blueprint bernomor** di [`docs/`](docs/). Peta pemuatan konteks ada di [INDEX.md](INDEX.md), dan aturan inti untuk agen pengembang ada di [CLAUDE.md](CLAUDE.md).

| Klaster | Dokumen |
|---|---|
| Strategis | [00 Ringkasan](docs/00_EXECUTIVE_SUMMARY.md) · [01 PRD](docs/01_PRD.md) · [02 Lingkup](docs/02_SCOPE.md) · [03 Roadmap](docs/03_ROADMAP.md) |
| Domain | [04 Model domain](docs/04_DOMAIN_MODEL.md) · [05 Peran](docs/05_USER_ROLE.md) · [06 Proses bisnis](docs/06_BUSINESS_PROCESS.md) · [07 Model data](docs/07_DATA_MODEL.md) |
| Fondasi teknis | [08 Arsitektur](docs/08_ARCHITECTURE.md) · [09 Stack](docs/09_STACK.md) · [10 Lingkungan dev](docs/10_DEV_ENV.md) · [11 Perintah](docs/11_COMMANDS.md) · [12 Struktur](docs/12_PROJECT_STRUCTURE.md) |
| Mutu dan operasi | [13 Pengujian](docs/13_TESTING.md) · [14 Penanganan galat](docs/14_ERROR_HANDLING.md) · [15 Observabilitas](docs/15_OBSERVABILITY.md) · [16 Panduan debug](docs/16_DEBUGGING_GUIDE.md) |
| Perilaku agen | [18 Aturan perbaikan](docs/18_REPAIR_RULES.md) · [20 Guardrail](docs/20_GUARDRAILS.md) · [21 Keamanan](docs/21_SECURITY_RULES.md) · [22 Kebijakan perubahan](docs/22_CHANGE_POLICY.md) |
| Gerbang selesai | [23 Kriteria terima](docs/23_ACCEPTANCE_CRITERIA.md) · [24 Definisi selesai](docs/24_DEFINITION_OF_DONE.md) · [25 Daftar periksa rilis](docs/25_RELEASE_CHECKLIST.md) |
| Antarmuka | [26 Konvensi UI](docs/26_UI_CONVENTIONS.md) |

---

## Berkontribusi

Kontribusi kode dan koreksi isi sangat diterima.

### Kode

1. *Fork* repositori, lalu buat *branch* fitur dari `main` (mis. `feat/F-02-peta-relasi`). Jangan meng-*commit* langsung ke `main`.
2. Patuhi lingkup di [docs/02_SCOPE.md](docs/02_SCOPE.md). Menu, halaman, rute, atau tabel baru di luar Peta Rancangan perlu persetujuan pemilik proyek lebih dulu.
3. Letakkan logika di `app/Services/`. Setiap tulis entitas graf wajib lewat Service yang mencatat `claims` dan `revisions`.
4. Antarmuka hanya boleh memakai nilai dari `resources/css/tokens.css`. Setiap halaman berdata wajib punya empat state (kosong, memuat, gagal, sukses), dan setiap teks wajib tersedia dalam dua bahasa.
5. Pastikan `php artisan test`, `vendor/bin/pint --test`, dan `npm run lint` lulus sebelum membuka *pull request*.
6. Tulis pesan *commit* yang menyebut kode fitur, mis. `feat(F-02): ...`. Dependensi baru memerlukan persetujuan ([docs/22_CHANGE_POLICY.md](docs/22_CHANGE_POLICY.md)).

### Isi fisika

Setiap koreksi atau tambahan isi **wajib menyertakan sumber** (makalah, buku, atau rujukan web yang dapat diperiksa). Sebelum jalur usulan di aplikasi (F-17) tersedia, ajukan koreksi lewat [GitHub Issues](https://github.com/Syamsuddin/unifisika/issues) dengan menyebut slug entitas, isian yang dikoreksi, dan rujukannya. Isi tanpa sumber paling tinggi berstatus `unverified`.

---

## Keamanan

Jangan melaporkan kerentanan lewat *issue* publik. Gunakan [pelaporan kerentanan privat GitHub](https://github.com/Syamsuddin/unifisika/security/advisories/new) (fitur *Private vulnerability reporting* harus diaktifkan di pengaturan repositori). Aturan keamanan proyek ada di [docs/21_SECURITY_RULES.md](docs/21_SECURITY_RULES.md).

---

## Lisensi

| Bagian | Lisensi |
|---|---|
| **Kode sumber** | [GNU General Public License v3.0 only](LICENSE) (`GPL-3.0-only`) |
| **Isi basis data** (teori, relasi, variabel, klaim) | **Belum ditetapkan.** Keputusan ini wajib diambil sebelum API publik dirilis. Sampai diumumkan, jangan menganggap isi data berlisensi terbuka. |
| **Media** (foto tokoh) | Mengikuti lisensi masing-masing berkas; setiap foto wajib menyertakan lisensi, atribusi, dan URL sumber |

---

## Cara mengutip

Bila UNIFISIKA membantu riset, pengajaran, atau tulisan Anda, kutip perangkat lunaknya sebagai berikut. Metadata kutipan juga tersedia di [CITATION.cff](CITATION.cff); GitHub menampilkannya lewat tombol **Cite this repository** di sisi kanan halaman repositori.

```bibtex
@software{syamsuddin_unifisika,
  author  = {Syamsuddin},
  title   = {{UNIFISIKA}: Atlas teori fisika dan ukuran jaraknya menuju Theory of Everything},
  year    = {2026},
  version = {0.2.0},
  url     = {https://github.com/Syamsuddin/unifisika},
  license = {GPL-3.0-only}
}
```

Format teks: Syamsuddin. (2026). *UNIFISIKA: Atlas teori fisika dan ukuran jaraknya menuju Theory of Everything* (Versi 0.1.0) [Perangkat lunak]. https://github.com/Syamsuddin/unifisika

Bila mengutip **isi** tertentu dari UNIFISIKA (mis. relasi antarteori atau nilai variabel), sebutkan pula slug entitas, tanggal akses, dan status tinjauannya. Isi berstatus `unverified` sebaiknya tidak dikutip sebagai fakta; rujuklah sumber primernya.

---

<div align="center">
<sub>UNIFISIKA · dikembangkan per <em>vertical slice</em> dari blueprint bernomor · GPL-3.0-only</sub>
</div>
