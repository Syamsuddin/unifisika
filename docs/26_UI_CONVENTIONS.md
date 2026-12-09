# 26 — UI_CONVENTIONS

**Identitas.** Nama aplikasi ditulis `UNIFISIKA`; kalimat pendamping tetap di bawah nama pada beranda dan halaman masuk: "Atlas teori fisika dan ukuran jaraknya menuju Theory of Everything." (en: "An atlas of physics theories and their distance to a Theory of Everything."). Tanpa logo gambar di MVP; nama diset dengan `--font-title`.

**Jangkar desain.** Meneruskan artefak "Peta Fisika Modern" (peta gabungan RU–MK yang sudah dibuat): kertas terang/gelap, kisi di belakang visual, judul Newsreader, isi Inter, warna per kategori simpul, garis sebagai pemisah, mode terang dan gelap. Dipertajam dengan gaya "jurnal riset tercetak" (rujukan: awesome-design-md `anthropic/DESIGN.md`; keputusan pemilik 2026-12-09) — aturannya di §Gaya jurnal riset.

## Tabel token (BEKU) — rumah nilai: `resources/css/tokens.css`
Nilai di luar tabel ini TERLARANG. Mode gelap mengikuti `prefers-color-scheme` dan atribut `data-theme` pada akar.

| Kelompok | Token | Terang | Gelap |
|---|---|---|---|
| Warna | --bg | #fbfbf9 | #0e1220 |
| Warna | --ink | #16181d | #e6e8ef |
| Warna | --mut | #5d6270 | #9aa1b4 |
| Warna | --line | #e4e4df | #222a3d |
| Warna | --card | #ffffff | #151b2d |
| Warna | --grid | #efefea | #161d30 |
| Warna | --acc | var(--ink) | var(--ink) |
| Warna | --data-emph | var(--ink) | var(--ink) |
| Kategori | --cat-math | #0f766e | #5fd0c1 |
| Kategori | --cat-classical | #5b47c9 | #a99bff |
| Kategori | --cat-old-quantum | #9a3fa6 | #e39af0 |
| Kategori | --cat-core-gr | #2b2f8f | #7f8cff |
| Kategori | --cat-core-qm | #8b1e4f | #ff8fbf |
| Kategori | --cat-extension | #1d5fbf | #79b0ff |
| Kategori | --cat-experiment | #c2410c | #ff9a6b |
| Kategori | --cat-problem | #6b6f7a | #a3a8b5 |
| Pita | --band-gr | #f3f2fb | #161a33 |
| Pita | --band-shared | #f6f4ec | #1b1d24 |
| Pita | --band-qm | #f8f0f3 | #211622 |
| Semantik | --ok | #1a7f4b | #5fd39a |
| Semantik | --warn | #a15c00 | #f2b866 |
| Semantik | --danger | #b3261e | #ff8a80 |
| Semantik | --info | #0e5f7a | #6ccbea |

| Kelompok | Token | Nilai |
|---|---|---|
| Huruf | --font-title | Newsreader, Georgia, serif; weight 500 (judul) |
| Huruf | --fw-prose | 400 — Newsreader untuk prosa bacaan (§Gaya jurnal riset) |
| Huruf | --font-body | Inter, system-ui, sans-serif; weight 400 / 500 / 600 |
| Huruf | --font-math | "Cambria Math", "STIX Two Math", Georgia, serif (di luar KaTeX) |
| Ukuran huruf | --fs-1 … --fs-6 | 13 · 15 · 16 · 20 · 30 · 40 px |
| Tinggi baris | --lh-title / --lh-body | 1.1 / 1.55 |
| Jarak | --sp-1 … --sp-6 | 4 · 8 · 12 · 16 · 24 · 32 px |
| Radius | --r-control / --r-card / --r-pill | 10 / 14 / 999 px |
| Garis | --bw | 1 px solid var(--line) |
| Garis | --line-strong | 2 px; warnanya selalu `--ink` (penanda aktif) |
| Tautan | --link-offset | 0.2em (jarak garis bawah tautan) |
| Bayangan | — | tidak ada; pemisah memakai garis |
| Target sentuh | --hit | 44 px minimum |
| Lebar isi | --content-max | 1240 px |
| Simpul graf | lebar × tinggi | 190 × 54 px, radius 9 px |

Pemetaan makna → token:
| Makna | Token |
|---|---|
| Kategori teori math / classical / old_quantum / extension | `--cat-*` senama |
| Kategori `core` | pilar gr → `--cat-core-gr`; qm → `--cat-core-qm`; simpul core diisi penuh, lainnya hanya garis tepi |
| Eksperimen / masalah terbuka | `--cat-experiment` / `--cat-problem` |
| Status bukti established / partial / speculative / refuted | `--ok` / `--info` / `--warn` / `--danger` |
| Status tinjauan verified / sourced / unverified | `--ok` / `--info` / `--warn` |
| Tingkat bukti experimental / independent / author_claim | `--ok` / `--info` / `--warn` |
| Tanda "kurasi belum cukup" dan "belum dikurasi" | `--warn` |
| Batang komponen Indeks ToE | `--data-emph` di atas `--line` |
| Tepi inherits | garis penuh `--mut` |
| Tepi math_prerequisite | putus 6-4 `--cat-math` |
| Tepi challenges, tests, refutes, motivates | putus 3-3 `--cat-experiment` |
| Tepi limit_of | titik 1-4 `--cat-classical` |
| Tepi unifies | garis penuh 2.5 px `--data-emph` |
| Tepi conflicts_with | putus 8-3 `--danger` |
| Tepi problem involves, addresses | putus 3-3 `--cat-problem` (keputusan pemilik 2026-12-05) |
| Tepi enabled_by | putus 3-3 `--cat-experiment` (keputusan pemilik 2026-12-05) |
| Pita rezim teruji / ekstrapolasi (F-10) | isi penuh warna kategori teori / garis tepi putus 6-4 warna kategori tanpa isi (keputusan pemilik 2026-12-08) |
| Batas rezim kabur / tegas (F-10) | ujung pita bergaris titik 1-4 `--ink` / garis penuh `--ink` (keputusan pemilik 2026-12-08) |
| Gap peta rezim (F-10) | latar `--grid` berlabel "Gap" |
| Simpul terpilih (peta relasi) | garis tepi `--data-emph` |

Warna tidak pernah menjadi satu-satunya pembeda: status selalu disertai teks, tepi disertai pola garis.

## Gaya jurnal riset (keputusan pemilik 2026-12-09)
- **Chrome netral, warna milik data.** Antarmuka (tombol, nav, fokus, tautan, chip) hanya memakai `--ink`, `--mut`, `--line`, `--card`, `--bg`; `--acc` = `--ink`. Warna hanya untuk kategori, relasi, status bukti/tinjauan, dan semantik (ok/warn/danger/info).
- **Netralitas visual.** Tidak ada elemen chrome yang memakai warna kategori, agar UI tidak tampak memihak satu teori atau pilar (RU vs MK).
- **Satu primary per view.** Setiap halaman atau modal punya paling banyak satu tombol primary; aksi lain secondary. Primary: isian `--ink`, teks `--bg`; sorot → isian `--mut`. Rumah gayanya: `Button` untuk `<button>`, dan kelas global `.admin-action` (+ `--primary`, `--danger`) di `resources/css/app.css` untuk tautan aksi daftar admin; jangan menulis ulang per halaman.
- **Daftar bergaris atas tanpa kotak.** Item daftar (relasi, bukti, sumber, tokoh, antrean tinjauan, usulan) dipisah garis atas 1 px `--line`, tanpa border keliling dan tanpa isian `--card`.
- **Kedalaman dari nada, bukan bayangan.** Tingkat 0 datar di `--bg`; tingkat 1 isian `--card`; tingkat 2 kontrol bergaris 1 px `--line`.
- **Serif untuk makna, sans untuk mekanik.** Prosa bacaan (kartu teori: ringkasan 20 px, ide inti dan postulat 16 px; kalimat pembuka halaman) memakai Newsreader `--fw-prose` (kelas `.prose-serif`); antarmuka, label, metadata, tabel, form, dan admin memakai Inter. Persamaan tetap `Formula`/KaTeX.
- **Kalimat pembuka.** Judul pernyataan halaman boleh dibuka 2–5 kata Inter 600, lalu berlanjut Newsreader `--fw-prose` di ukuran yang sama; teksnya dipecah menjadi dua kunci i18n (`*_lead`, `*_rest`). Diterapkan di judul Head to head beranda.
- **Metadata.** Rumpun, tahun, status, tanggal, penulis: `--mut` 13 px, sentence case, tanpa huruf kapital semua.
- **Tautan.** Tautan teks selalu bergaris bawah: warna `--ink`, garis 1 px `--mut` dengan jarak `--link-offset`, menjadi `--ink` saat sorot/fokus. `<button>` yang berperan sebagai tautan memakai kelas `.u-link`. Pengecualian tanpa garis bawah: item nav, tombol, chip, dan kartu yang seluruhnya bisa diklik (sorot → garis tepi `--ink`).
- **Penanda aktif.** Nav topbar dan tab: garis bawah `--line-strong` `--ink` + tebal 600, butir tidak aktif `--mut`; butir daftar tarik-turun, sidebar admin, dan daftar simpul terpilih: garis kiri `--line-strong` `--ink` (+ isian `--card`); bahasa aktif: garis bawah teks `--line-strong`. Chip/sakelar aktif (FilterBar, sumbu peta rezim, profil kandidat): diisi `--ink`, teks `--bg`.
- **Latar kisi hanya untuk visual.** `--grid` (kelas `.paper-grid`) dipakai di belakang graf 2D/3D, garis waktu, dan pohon penyatuan; halaman, teks bacaan, rumus, tabel, dan form selalu di atas `--bg` atau `--card` polos. Peta rezim tidak memakai kisi karena `--grid` di sana bermakna "gap".
- **Angka skor.** Indeks ToE dan skor komponen memakai Inter dengan `font-variant-numeric: tabular-nums`.
- **Status epistemik selalu eksplisit.** Setiap lencana status memakai teks + ikon Lucide per nada; nada warn (unverified, speculative, author_claim, kurasi belum cukup) bergaris tepi putus-putus, sejalan dengan tepi graf putus-putus. `unverified` tidak boleh disembunyikan, dipudarkan sampai tak terbaca, atau dibedakan hanya dengan warna.
- **Fokus.** Cincin 2 px `--ink` dengan jarak 4 px (`--sp-1`) agar tetap terlihat di atas tombol primary yang juga berisi `--ink`.

## Inventaris komponen
| Komponen | Varian / catatan | Rumah |
|---|---|---|
| AppShell | topbar publik; sidebar di area Admin | Components/AppShell.vue |
| LocaleSwitch | ID / EN | Components/LocaleSwitch.vue |
| TheoryCard | modal dan halaman penuh; tujuh bagian | Components/TheoryCard.vue |
| GraphCanvas | peta relasi, pelacak jalur | Components/GraphCanvas.vue |
| Timeline | garis waktu | Components/Timeline.vue |
| TreeView | pohon penyatuan | Components/TreeView.vue |
| RegimeChart | peta rezim | Components/RegimeChart.vue |
| DataTable | daftar dengan cari, saring, halaman | Components/DataTable.vue |
| FilterBar | chip rumpun, status, pilar, tahun | Components/FilterBar.vue |
| Badge | status bukti; status tinjauan; kategori — ikon Lucide per nada (ok `CircleCheck`, info `Info`, warn `CircleDashed`, danger `CircleX`); nada warn bergaris tepi putus-putus | Components/Badge.vue |
| VarSymbol | simbol variabel yang bisa diklik | Components/VarSymbol.vue |
| Formula | render KaTeX | Components/Formula.vue |
| PersonAvatar | foto + atribusi, atau inisial | Components/PersonAvatar.vue |
| FormField | input, textarea, select; varian dwibahasa (dua kolom id/en) | Components/FormField.vue |
| Button | primary, secondary, danger | Components/Button.vue |
| Modal / ConfirmDialog | — | Components/Modal.vue, ConfirmDialog.vue |
| Toast | sukses, gagal | Components/Toast.vue |
| StateBlock | kosong, memuat, gagal | Components/StateBlock.vue |
| DiffView | banding before/after usulan | Components/DiffView.vue |
| IndexBar | angka Indeks ToE + empat batang komponen + nama profil + daftar kerangka mandiri; varian ringkas untuk kartu | Components/IndexBar.vue |
| Graph3D | kanvas WebGL graf 3D + kontrol mode sumbu, sakelar jenis simpul, cari, putar otomatis | Components/Graph3D.vue |

## Navigasi
| Peran | Menu | Submenu | Asal |
|---|---|---|---|
| Publik | Beranda (Head to head) |  | F-06 |
| Publik | Jelajah | Peta relasi | F-02 |
| Publik | Jelajah | Graf 3D | F-25 |
| Publik | Jelajah | Garis waktu | F-03 |
| Publik | Jelajah | Pohon penyatuan | F-09 |
| Publik | Jelajah | Tokoh | F-04 |
| Publik | Variabel | Matriks variabel | F-07 |
| Publik | Variabel | Kubus konstanta | F-08 |
| Publik | Analisis | Peta rezim | F-10 |
| Publik | Analisis | Frontier | F-11 |
| Publik | Analisis | Konflik | F-12 |
| Publik | Analisis | Kandidat ToE | F-13 |
| Publik | Analisis | Pelacak jalur | F-14 |
| Publik | Analisis | Tanya graf | F-18 |
| Publik | Pengalih bahasa ID / EN |  | F-20 |
| Publik | Masuk / Daftar |  | F-19 |
| Pengguna | Akun | Usulan saya | F-17 |
| Pengguna | Akun | Profil | F-19 |
| Kurator | Kurasi | Tinjauan | F-17 |
| Admin | Admin | Dasbor | F-05 |
| Admin | Admin | Teori | F-05 |
| Admin | Admin | Tokoh | F-05 |
| Admin | Admin | Variabel | F-05 |
| Admin | Admin | Eksperimen | F-05 |
| Admin | Admin | Masalah terbuka | F-11 |
| Admin | Admin | Kandidat | F-13 |
| Admin | Admin | Sumber | F-21 |
| Admin | Admin | Media | F-04 |
| Admin | Admin | Pengisian AI | F-15 |
| Admin | Admin | Impor / Ekspor | F-16 |
| Admin | Admin | Pengguna | F-05 |
| Admin | Admin | Riwayat | F-21 |

## Peta halaman → pola
| Halaman | Pola | Menu induk | Asal |
|---|---|---|---|
| Head to head | dasbor | Beranda | F-06 |
| Peta relasi | dasbor | Jelajah | F-02 |
| Graf 3D | dasbor | Jelajah | F-25 |
| Garis waktu | dasbor | Jelajah | F-03 |
| Pohon penyatuan | dasbor | Jelajah | F-09 |
| Tokoh: daftar | daftar | Jelajah | F-04 |
| Tokoh: detail | detail | Jelajah | F-04 |
| Teori: detail (kartu penuh; juga tampil sebagai modal) | detail | semua view | F-01 |
| Matriks variabel | dasbor | Variabel | F-07 |
| Variabel: detail | detail | Variabel | F-07 |
| Kubus konstanta | dasbor | Variabel | F-08 |
| Peta rezim | dasbor | Analisis | F-10 |
| Frontier: daftar | daftar | Analisis | F-11 |
| Masalah terbuka: detail | detail | Analisis | F-11 |
| Konflik | daftar | Analisis | F-12 |
| Kandidat: perbandingan | daftar | Analisis | F-13 |
| Kandidat: detail skor | detail | Analisis | F-13 |
| Pelacak jalur | dasbor | Analisis | F-14 |
| Tanya graf | formulir | Analisis | F-18 |
| Masuk | autentikasi | Masuk / Daftar | F-19 |
| Daftar | autentikasi | Masuk / Daftar | F-19 |
| Lupa dan reset sandi | autentikasi | Masuk / Daftar | F-19 |
| Verifikasi email | autentikasi | Masuk / Daftar | F-19 |
| Usulan saya | daftar | Akun | F-17 |
| Form usulan | formulir | Akun | F-17 |
| Profil | formulir | Akun | F-19 |
| Tinjauan: antrean | daftar | Kurasi | F-17 |
| Tinjauan: detail (banding, sahkan, tolak) | detail | Kurasi | F-17 |
| Admin: dasbor | dasbor | Admin | F-05 |
| Admin teori: daftar | daftar | Admin | F-05 |
| Admin teori: form (tab relasi, variabel, persamaan, rezim, tokoh) | formulir | Admin | F-05 |
| Admin tokoh: daftar | daftar | Admin | F-05 |
| Admin tokoh: form | formulir | Admin | F-05 |
| Admin variabel: daftar | daftar | Admin | F-05 |
| Admin variabel: form | formulir | Admin | F-05 |
| Admin eksperimen: daftar | daftar | Admin | F-05 |
| Admin eksperimen: form | formulir | Admin | F-05 |
| Admin masalah terbuka: daftar | daftar | Admin | F-11 |
| Admin masalah terbuka: form | formulir | Admin | F-11 |
| Admin kandidat: daftar | daftar | Admin | F-13 |
| Admin kandidat: form skor | formulir | Admin | F-13 |
| Admin sumber (daftar + dialog) | daftar | Admin | F-21 |
| Admin media (unggah, lisensi) | daftar | Admin | F-04 |
| Pengisian AI (jalankan, riwayat batch) | daftar | Admin | F-15 |
| Impor / Ekspor (pratinjau, konfirmasi) | formulir | Admin | F-16 |
| Admin pengguna (ubah peran) | daftar | Admin | F-05 |
| Riwayat perubahan | daftar | Admin | F-21 |

Berkas halaman: `resources/js/Pages/<Menu>/<Nama>.vue` (docs/12_PROJECT_STRUCTURE.md).

## Kartu teori — tujuh bagian (urutan tetap)
1. Kepala: nama, rumpun, tahun, lencana status bukti, lencana konstanta. 2. Tokoh. 3. Isi: ringkasan, masalah, ide inti, postulat, persamaan. 4. Variabel. 5. Relasi: prasyarat, dipakai oleh, limit, konflik, terhubung lewat variabel. 6. Bukti: eksperimen, wilayah berlaku. 7. Batas dan sumber: lubang, masalah terbuka, sumber, status tinjauan per isian. Aksi: "Jalur belajar", "Usulkan koreksi".

## Graf 3D (F-25)
Logika posisi: docs/06_BUSINESS_PROCESS.md. Semua warna dibaca dari token saat halaman dimuat (dan saat tema berganti); tidak ada warna literal di kode 3D.
| Unsur | Aturan |
|---|---|
| Simpul | bola; warna = token kategori; ukuran = 1 + jumlah relasi; simpul `core` tidak dibedakan isiannya (bola selalu terisi), pembeda pilar = token `--cat-core-gr` / `--cat-core-qm` |
| Garis | warna = token tipe relasi pada tabel pemetaan; tipe juga disebut sebagai teks saat disorot dan di legenda |
| Latar | `--bg`; penanda puncak dan lapisan "tanpa tahun" memakai `--line` dan teks `--mut` |
| Label | hanya untuk simpul tersorot, terpilih, dan hasil cari; huruf `--font-body` |
| Kamera | gerak ke simpul hasil cari ≤ 1000 ms; 0 ms saat `prefers-reduced-motion` |
| Putar otomatis | mati secara bawaan; sakelar; tidak tersedia saat `prefers-reduced-motion` |
| Kontrol | mode sumbu (Indeks ToE / Tahun / Bebas), sakelar eksperimen dan masalah terbuka, cari, tombol "Lihat di peta 2D" |
| Tanpa WebGL | `StateBlock` gagal dengan tautan ke `/peta` |
| Layar < 600 px | tetap berfungsi dengan sentuhan; tampil catatan satu baris bahwa peta 2D lebih nyaman |
Padanan aksesibel: kotak cari + daftar hasil yang membuka kartu teori dengan keyboard; kanvas 3D sendiri tidak wajib bisa dinavigasi keyboard.

## Perangkat dan breakpoint
Desktop-first. Breakpoint: 980 px (panel samping pindah ke bawah) dan 600 px (tabel menjadi kartu bertumpuk). Wajib layak di 768 px; tidak ada gulir samping halaman di 360 px (kanvas graf bergulir di dalam wadahnya).

## Empat state (wajib tiap halaman ber-data)
| State | Wujud |
|---|---|
| Kosong | `StateBlock` + kalimat spesifik (mis. "Belum ada konflik tercatat") + aksi bila relevan |
| Memuat | kerangka abu `--line`; tanpa spinner layar penuh |
| Gagal | `StateBlock` + pesan + tombol "Coba lagi" |
| Sukses | isi; aksi tulis memberi `Toast` |

## Bahasa dan mikroteks
- Dua bahasa penuh; kunci i18n bahasa Inggris (`theory.card.summary`). Tidak ada teks literal di `.vue`.
- Nada netral, kalimat pendek. Kata kerja tombol tetap: Simpan / Save, Batal / Cancel, Hapus / Delete, Sahkan / Approve, Tolak / Reject, Usulkan / Propose, Coba lagi / Retry.
- Tahun tampil dari `year_label`. Angka memakai format locale. Rumus selalu lewat `Formula`.

## Aksesibilitas dasar
Kontras teks terhadap latar ≥ 4.5:1 pada kedua mode; setiap input berlabel; fokus keyboard terlihat (outline 2 px `--acc`); simpul graf bisa difokus dan dibuka dengan Enter; setiap view graf punya padanan tabel/daftar (kartu dan daftar relasi). [TERBUKA] audit lanjutan pasca-MVP.

## Larangan UI
Nilai di luar token · pustaka UI baru · gradien, glassmorphism, bayangan · emoji di antarmuka · teks placeholder tersisa · ikon dari lebih dari satu set (pakai satu: Lucide, garis 1.5 px) · animasi dekoratif (hanya transisi sorot ≤ 200 ms dan gerak kamera graf 3D ≤ 1000 ms; mati saat `prefers-reduced-motion`) · menyembunyikan status `unverified` · foto tanpa atribusi.

Aksi destruktif (hapus, tolak, kembalikan revisi, ubah peran ke admin, konfirmasi impor) selalu lewat `ConfirmDialog` (docs/22_CHANGE_POLICY.md). Verifikasi UI: docs/23_ACCEPTANCE_CRITERIA.md.
