# 01 — PRD

## Fitur

| Kode | Fitur | Deskripsi | Prioritas | Fase |
|---|---|---|---|---|
| F-01 | Data graf inti dan kartu teori | Tabel inti graf, endpoint `/graf.json`, kartu teori (modal + halaman penuh) | MVP | 1 |
| F-02 | Peta relasi | Graf teori dengan relasi bertipe, sorot simpul/tepi, saring | MVP | 1 |
| F-03 | Garis waktu | Simpul pada sumbu waktu (`year_sort`) | MVP | 1 |
| F-04 | Jelajah tokoh dan foto | Daftar dan profil tokoh, foto berlisensi | MVP | 1 |
| F-05 | Panel admin | CRUD entitas, dasbor, kelola peran | MVP | 1 |
| F-06 | Head to head | Analisis › Head to head (beranda sampai 2026-12-16): RU vs MK per aspek, akar bersama, jembatan, zona tabrakan, kandidat | MVP | 2 |
| F-07 | Variabel dan matriks | Variabel + satuan + peran per teori; matriks variabel × teori; mode sorot variabel | MVP | 2 |
| F-08 | Kubus konstanta | Teori dikelompokkan menurut pemakaian c, G, ħ | MVP | 2 |
| F-09 | Pohon penyatuan | Pohon dari relasi `unifies` | MVP | 2 |
| F-10 | Peta rezim | Rentang berlaku per sumbu skala; wilayah kosong | MVP | 3 |
| F-11 | Papan frontier | Daftar masalah terbuka dan teori terkait | MVP | 3 |
| F-12 | Pemeriksa konflik | Daftar relasi `conflicts_with` + variabel penyebab | MVP | 3 |
| F-13 | Kartu skor kandidat | Skor kandidat ToE pada kriteria yang sama | MVP | 3 |
| F-14 | Pelacak jalur | Jalur terpendek antar dua teori; jalur satu variabel | MVP | 3 |
| F-15 | Pengisian AI lewat API | Batch draf via `LlmClient` masuk antrean tinjauan | MVP | 4 |
| F-16 | Impor dan ekspor JSON | Impor berkas `unifisika.import.v1` (pratinjau, konfirmasi); ekspor | MVP | 4 |
| F-17 | Usulan pengguna dan tinjauan | Usulan pengguna; antrean banding-sahkan-tolak | MVP | 4 |
| F-18 | Tanya graf | Pertanyaan bahasa biasa → intent kueri terdaftar → hasil tersorot | MVP | 4 |
| F-19 | Akun dan login | Email + sandi (verifikasi email), Google OAuth, profil | MVP | 1 |
| F-20 | Dwibahasa | Antarmuka dan isi `id`/`en`, pengalih bahasa | MVP | 1 |
| F-21 | Asal-usul, sumber, riwayat | `claims` per isian, `sources`, `revisions`, kembalikan revisi | MVP | 1 |
| F-22 | Indeks ToE | Skor 0–1 capaian menuju ToE untuk satu teori, himpunan pilihan, atau fisika mapan (garis dasar); profil syarat; indikator kelengkapan kurasi | MVP | 3 |
| F-23 | API baca publik v1 | Delapan titik `GET /api/v1/*` hanya baca, tanpa kunci; setiap respons membawa status tinjauan dan sumber | MVP | 3 |
| F-24 | Server MCP (alat untuk asisten AI) | Paket `mcp/`: delapan alat baca yang memetakan 1:1 ke API v1; stdio di sisi pemakai dan Streamable HTTP di `/mcp` untuk claude.ai (Mode Pembaruan 2026-12-12) | MVP | 3 |
| F-25 | Graf 3D | Graf gaya-pegas tiga dimensi yang bisa diputar; sumbu tegak bermakna: Indeks ToE (bawaan), tahun, atau bebas; klik simpul membuka kartu. Beranda (Mode Pembaruan 2026-12-16): bola graf seluruh isi yang berputar, kartu sorotan kiri–kanan bergaris ke simpulnya, dan pita statistik | MVP | 3 |

## User story

| Kode | Sebagai | Saya ingin | Agar |
|---|---|---|---|
| F-01 | pengunjung | mengklik teori di view mana pun dan melihat kartu lengkap | saya memahami teori tanpa pindah halaman |
| F-02 | pengunjung | melihat teori dan relasinya sebagai graf | saya tahu asal-usul dan turunan sebuah teori |
| F-03 | pengunjung | melihat teori pada garis waktu | saya memahami urutan sejarahnya |
| F-04 | pengunjung | membuka profil tokoh dengan foto | saya mengenal perumus teori |
| F-05 | admin | mengelola semua entitas | data tetap benar |
| F-06 | pengunjung | membandingkan RU dan MK berdampingan | saya melihat di mana keduanya cocok dan bertabrakan |
| F-07 | pengunjung | mengklik variabel dan melihat semua teori pemakainya | saya melihat keterkaitan lewat variabel |
| F-08 | pengunjung | melihat teori menurut konstanta c, G, ħ | saya tahu sudut mana yang belum terisi |
| F-09 | pengunjung | melihat pohon penyatuan | saya tahu apa yang sudah dan belum menyatu |
| F-10 | pengunjung | melihat wilayah berlaku teori | saya menemukan rezim tanpa teori teruji |
| F-11 | pengunjung | melihat masalah terbuka | saya tahu batas pengetahuan saat ini |
| F-12 | pengunjung | melihat daftar konflik antarteori mapan | saya tahu apa yang harus diselesaikan ToE |
| F-13 | pengunjung | membandingkan kandidat ToE pada kriteria sama | saya menilai kandidat secara adil |
| F-14 | pengunjung | melacak jalur antara dua teori | saya melihat rantai pewarisan dan titik putusnya |
| F-15 | admin | menjalankan batch draf AI | isi bertambah tanpa mengetik manual |
| F-16 | admin | mengimpor dan mengekspor JSON | data bisa disiapkan di luar dan dicadangkan |
| F-17 | pengguna | mengusulkan koreksi atau teori | basis data membaik lewat tinjauan |
| F-18 | pengunjung | bertanya dengan bahasa biasa | saya mendapat jawaban dari graf, bukan karangan |
| F-19 | pengguna | mendaftar dengan email atau Google | saya bisa mengusulkan |
| F-20 | pengunjung | mengganti bahasa id/en | saya membaca dalam bahasa pilihan |
| F-21 | pengunjung | melihat asal dan status tiap isian | saya tahu mana yang sudah diverifikasi |
| F-22 | pengunjung | melihat Indeks ToE sebuah teori, himpunan, dan fisika mapan berikut komponennya | saya tahu seberapa jauh capaian menuju ToE dan apa yang masih kurang |
| F-23 | pengembang atau peneliti | mengambil data teori lewat API | saya memakainya di alat dan penelitian saya |
| F-24 | peneliti yang memakai asisten AI | asisten saya mengambil info teori dari UNIFISIKA sebagai alat | jawabannya bersumber dan menyebut status verifikasi |
| F-25 | pengunjung | memutar graf teori 3D dengan ketinggian = Indeks ToE | saya melihat seberapa tinggi tiap teori memanjat menuju ToE dan gugus mana yang belum terhubung |

## Kebutuhan non-fungsional
- `/graf.json` dimuat sekali per sesi halaman, di-cache server; target ≤ 500 KB terkompresi untuk 1.000 simpul.
- Semua teks isi tersedia `id`; `en` boleh kosong dan jatuh ke `id` dengan lencana "belum diterjemahkan".
- Setiap isian menampilkan `review_status`; `unverified` tidak pernah disembunyikan.
- Antarmuka: docs/26_UI_CONVENTIONS.md. Keamanan: docs/21_SECURITY_RULES.md.
