# 26 — UI_CONVENTIONS

**Identitas.** Nama aplikasi ditulis `UNIFISIKA`; kalimat pendamping tetap di bawah nama pada beranda dan halaman masuk: "Atlas teori fisika dan ukuran jaraknya menuju Theory of Everything." (en: "An atlas of physics theories and their distance to a Theory of Everything."). Logo "Simpul Bertemu" (keputusan pemilik 2026-12-16) mendampingi nama di topbar dan menjadi favicon; aturannya di §Logo. Nama diset dengan `--font-title`.

**Jangkar desain.** Gaya Jenkins (rujukan: awesome-design-md `jenkins/DESIGN.md`; keputusan pemilik 2026-12-13, menggantikan gaya "jurnal riset" 2026-12-09): halaman putih yang mendahulukan dokumen, diapit topbar arang di atas dan footer biru di bawah; Georgia hanya untuk nama, selebihnya huruf sistem; tombol berisi warna lembut; tautan biru. Yang dipertahankan dari "Peta Fisika Modern": warna per kategori simpul, kisi di belakang visual, garis sebagai pemisah, mode terang dan gelap. Aturannya di §Gaya Jenkins.

## Tabel token (BEKU) — rumah nilai: `resources/css/tokens.css`
Nilai di luar tabel ini TERLARANG. Mode gelap mengikuti `prefers-color-scheme` dan atribut `data-theme` pada akar.

| Kelompok | Token | Terang | Gelap |
|---|---|---|---|
| Warna | --bg | #ffffff | #121417 |
| Warna | --ink | #000c1a | #e9edf2 |
| Warna | --mut | #476485 | #9fb0c4 |
| Warna | --line | #e5e6e8 | #2a2f36 |
| Warna | --card | #f9f9fa | #1a1d21 |
| Warna | --grid | #eceff3 | #1e2227 |
| Warna | --acc | #005fd9 | #5291ea |
| Warna | --on-acc | #ffffff | #000c1a |
| Warna | --acc-tint | --acc 12 % di atas --bg (color-mix) | sama |
| Warna | --sec-tint | #eceff3 | #262b31 |
| Warna | --danger-tint | --danger 10 % di atas --bg (color-mix) | sama |
| Bingkai | --nav-bg | #212529 | #0b0d0f |
| Bingkai | --nav-ink / --nav-ink-strong | #9a9c9e / #ffffff | sama |
| Bingkai | --nav-active | #0070eb | sama |
| Bingkai | --footer-bg | #1077ad | #0b5a85 |
| Bingkai | --footer-ink | #ffffff | sama |
| Merek | --brand-core-gr / --brand-core-qm / --brand-classical | #7f8cff / #ff8fbf / #a99bff | sama |
| Merek | --brand-math / --brand-extension / --brand-experiment | #5fd0c1 / #79b0ff / #ff9a6b | sama |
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
| Huruf | --font-title | Georgia, "Times New Roman", serif — hanya untuk nama (kelas `.name-serif`, §Gaya Jenkins) |
| Huruf | --font-body | system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif; weight 400 / 450 / 600 / 700 |
| Huruf | --fw-title / --fw-regular / --fw-medium / --fw-semibold / --fw-prose | 700 / 400 / 450 / 600 / 400 |
| Huruf | --font-math | "Cambria Math", "STIX Two Math", Georgia, serif (di luar KaTeX) |
| Ukuran huruf | --fs-1 … --fs-6 | 13 · 14 · 16 · 20 · 28 · 32 px |
| Ukuran huruf | --fs-display | 48 px — judul tampilan beranda (Georgia), satu per halaman |
| Tinggi baris | --lh-title / --lh-body | 1.2 / 1.66 |
| Jarak | --sp-1 … --sp-6 | 4 · 8 · 12 · 16 · 24 · 32 px |
| Radius | --r-control / --r-card / --r-pill | 10 / 10 / 999 px; butir aktif topbar bersudut siku (0) |
| Garis | --bw | 1 px solid var(--line) |
| Garis | --line-strong | 2 px; warnanya `--acc` (penanda aktif di daftar, sidebar, tab) |
| Tautan | --link-offset | 0.2em (jarak garis bawah tautan) |
| Bayangan | — | tidak ada; pemisah memakai garis |
| Target sentuh | --hit | 44 px minimum |
| Lebar isi | --content-max | 1240 px |
| Bingkai | --bar-h | 59 px (tinggi minimum topbar) |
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

## Gaya Jenkins (keputusan pemilik 2026-12-13)
- **Bingkai tetap.** Setiap halaman diapit topbar `--nav-bg` (arang) di atas dan footer `--footer-bg` (biru) di bawah; di antaranya `--bg` putih. Footer berisi nama aplikasi dan kalimat pendamping (`app.name`, `app.tagline`), tanpa menu baru.
- **Topbar.** Tautan `--nav-ink`, sorot `--nav-ink-strong`; butir aktif (dan ringkasan menu yang anaknya aktif) = blok `--nav-active` bersudut siku dengan teks `--nav-ink-strong`. Nama aplikasi Georgia `--nav-ink-strong`. Cincin fokus di atas bar memakai `--nav-ink-strong`. Daftar tarik-turun terang (`--bg`, garis `--line`): tautan `--acc`, butir aktif garis kiri `--line-strong` `--acc` + isian `--card` + tinta 600. Pengalih bahasa: teks `--nav-ink`, bahasa aktif `--nav-ink-strong` bergaris bawah `--line-strong`.
- **Tombol berisi warna lembut, tidak pernah pekat.** Primary: teks `--acc` di atas `--acc-tint`; secondary: teks `--ink` di atas `--sec-tint`; danger: teks `--danger` di atas `--danger-tint`. Tanpa garis tepi saat diam; sorot → garis 1 px sewarna teks. Satu primary per halaman atau modal. Rumah gayanya: `Button` untuk `<button>` dan kelas global `.admin-action` (+ `--primary`, `--danger`) di `resources/css/app.css`; jangan menulis ulang per halaman.
- **Chip dan sakelar aktif** (FilterBar, Graf 3D, antrean tinjauan, sumbu peta rezim, profil kandidat): isian `--acc-tint`, garis dan teks `--acc`, tebal 600.
- **Penanda aktif lain.** Sidebar admin dan daftar simpul terpilih: garis kiri `--line-strong` `--acc` + isian `--card` + tinta 600; tab terpilih: garis atas `--line-strong` `--acc` + isian `--card`.
- **Serif hanya untuk nama.** Georgia (`--font-title`, kelas `.name-serif`) dipakai untuk nama aplikasi, judul tampilan beranda (`--fs-display`), nama teori (judul kartu, daftar konflik dan kandidat, panel Graf 3D), nama tokoh, dan inisial avatar. Judul halaman dan bagian memakai huruf sistem 700; prosa bacaan (kelas `.prose-read`) dan seluruh antarmuka memakai huruf sistem dengan tinggi baris 1.66. Persamaan tetap `Formula`/KaTeX. Hierarki dari ukuran dan tebal saja; tanpa huruf kapital semua.
- **Kalimat pembuka.** Judul pernyataan dipecah dua kunci i18n (`*_lead` tebal 700, `*_rest` reguler 400) pada ukuran yang sama (beranda dan Head to head).
- **Pita pembuka beranda.** Rata tengah di atas `--bg`: ringkasan isi graf (`--fs-1` `--mut`), nama aplikasi Georgia `--fs-display` (turun ke `--fs-6` di bawah 600 px), kalimat pembuka `--fs-4`, kalimat pendamping `--mut`, lalu dua tombol (primary "Jelajahi graf 3D", secondary "Head to head").
- **Tautan.** Tautan teks berwarna `--acc` dengan garis bawah 1 px `--acc-tint` (jarak `--link-offset`) yang menjadi `--acc` saat sorot/fokus; garis bawah menjaga pembeda non-warna di mode gelap. `<button>` yang berperan sebagai tautan memakai kelas `.u-link`. Pengecualian tanpa garis bawah: item nav, tombol, chip, dan kartu yang seluruhnya bisa diklik.
- **Warna data tetap milik data.** Warna kategori, relasi, status, dan semantik tidak dipakai untuk chrome; chrome hanya memakai token bingkai, `--acc`, dan nada netral, agar UI tidak tampak memihak satu teori atau pilar (RU vs MK). Satu pengecualian: logo (§Logo) memakai enam warna kategori sekaligus dengan bobot setara, sehingga tetap tidak memihak.
- **Kedalaman dari nada, bukan bayangan.** Tingkat 0 datar di `--bg`; tingkat 1 isian `--card`; tingkat 2 kontrol bergaris 1 px `--line`.
- **Daftar bergaris atas tanpa kotak.** Item daftar (relasi, bukti, sumber, tokoh, antrean tinjauan, usulan) dipisah garis atas 1 px `--line`, tanpa border keliling dan tanpa isian `--card`.
- **Metadata.** Rumpun, tahun, status, tanggal, penulis: `--mut` 13 px, sentence case.
- **Latar kisi hanya untuk visual.** `--grid` (kelas `.paper-grid`) dipakai di belakang graf 2D/3D, garis waktu, dan pohon penyatuan; halaman, teks bacaan, rumus, tabel, dan form selalu di atas `--bg` atau `--card` polos. Peta rezim tidak memakai kisi karena `--grid` di sana bermakna "gap".
- **Angka skor.** Indeks ToE dan skor komponen memakai huruf sistem dengan `font-variant-numeric: tabular-nums`.
- **Status epistemik selalu eksplisit.** Setiap lencana status memakai teks + ikon Lucide per nada; nada warn (unverified, speculative, author_claim, kurasi belum cukup) bergaris tepi putus-putus, sejalan dengan tepi graf putus-putus. `unverified` tidak boleh disembunyikan, dipudarkan sampai tak terbaca, atau dibedakan hanya dengan warna.
- **Fokus.** Cincin 2 px `--acc` dengan jarak 4 px (`--sp-1`); di atas topbar arang memakai `--nav-ink-strong`.

## Logo (keputusan pemilik 2026-12-16)
- **Bentuk "Simpul Bertemu".** Enam simpul berwarna kategori (RU, MK, klasik, matematika, perluasan, eksperimen) bergaris ke satu pusat: graf pengetahuan yang bertemu di satu titik.
- **Topbar.** `BrandMark` selebar `--sp-6` di kiri nama aplikasi, jarak `--sp-2`. Jari-jari dan pusat memakai `currentColor` (`--nav-ink-strong`), simpul memakai token `--brand-*` (palet terang, karena topbar selalu arang). Logo dekoratif (`aria-hidden`); nama aplikasi tetap teks tautan ke beranda.
- **Favicon.** `public/favicon.svg` memakai `--ink` + `--cat-*` nilai terang dan berganti ke nilai gelap saat peramban bermode gelap; `public/favicon.ico` (16, 32, 48 px) memakai palet terang. Kedua berkas menyalin nilai tabel token: mengubah token kategori berarti memperbarui keduanya.
- **Larangan.** Logo tidak diputar, diwarnai ulang, diberi bayangan, atau dipakai sebagai ikon tombol.

## Inventaris komponen
| Komponen | Varian / catatan | Rumah |
|---|---|---|
| AppShell | topbar arang publik; footer biru; sidebar di area Admin | Components/AppShell.vue |
| BrandMark | logo "Simpul Bertemu" di topbar (§Logo) | Components/BrandMark.vue |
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
| TheoryFigure | gambar teori + atribusi, lisensi, tautan sumber (tidak tampil bila teori tanpa gambar) | Components/TheoryFigure.vue |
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
| Publik | Beranda |  | F-25 |
| Publik | Jelajah | Peta relasi | F-02 |
| Publik | Jelajah | Graf 3D | F-25 |
| Publik | Jelajah | Garis waktu | F-03 |
| Publik | Jelajah | Pohon penyatuan | F-09 |
| Publik | Jelajah | Tokoh | F-04 |
| Publik | Variabel | Matriks variabel | F-07 |
| Publik | Variabel | Kubus konstanta | F-08 |
| Publik | Analisis | Head to head | F-06 |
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
| Beranda | dasbor | Beranda | F-25 |
| Head to head | dasbor | Analisis | F-06 |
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

### Beranda — bola graf (F-25, Mode Pembaruan 2026-12-16)
Logika posisi dan isi sorotan: docs/06_BUSINESS_PROCESS.md. Kanvas 2D (tanpa WebGL, tanpa pustaka 3D); warna dibaca dari token seperti Graf 3D.
| Unsur | Aturan |
|---|---|
| Tata letak | tiga lajur di atas 980 px: dua kartu kiri (teori, masalah terbuka) · bola · dua kartu kanan (tokoh, eksperimen); pada 980 px ke bawah bola di atas, kartu dua kolom di bawahnya, garis penghubung tidak digambar; 360 px satu kolom |
| Simpul | lingkaran warna token kategori (`nodeColor`), ukuran = 1 + akar jumlah relasi, makin jauh makin pudar; simpul sorotan diperbesar dan bercincin warna kartunya |
| Tepi | `--mut` tipis memudar menurut kedalaman; tepi simpul sorotan `--acc` |
| Garis penghubung | kurva putus-putus 1.5 px warna kategori simpul, dari tepi kartu ke simpul; mengalir pelan |
| Kartu sorotan | `--card`, garis `--line`, `--r-card`, tanpa bayangan; label jenis + nomor urut, nama Georgia `--fs-4`, lencana status bukti/keparahan + status tinjauan (unverified tidak pernah disembunyikan), ringkasan ≤ 4 baris, tautan ke kartu/halaman detail |
| Gerak | bola berputar pelan, garis penghubung mengalir, kartu berganti tiap 3,2 s satu per satu (pengecualian Larangan UI atas keputusan pemilik 2026-12-16); tombol Jeda/Putar dan ‹ › selalu ada; semuanya diam saat `prefers-reduced-motion` |
| Interaksi | seret untuk memutar; arahkan ke simpul → label nama; klik simpul teori → kartu teori |
| Pita statistik | di atas isian `--card`: angka teori, eksperimen, masalah terbuka, relasi, variabel, persamaan, tokoh, sumber, klaim; batang status tinjauan simpul dan status bukti teori; teori per rumpun; kandidat ToE + Indeks ToE inti; relasi per tipe; tautan masuk ke semua view |
| Padanan aksesibel | kartu sorotan dan pita statistik berupa teks dan tautan biasa; kanvas ber-`role="img"` dengan label jumlah simpul dan relasi |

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
Nilai di luar token · pustaka UI baru · gradien, glassmorphism, bayangan · emoji di antarmuka · teks placeholder tersisa · ikon dari lebih dari satu set (pakai satu: Lucide, garis 1.5 px) · animasi dekoratif (hanya transisi sorot ≤ 200 ms, gerak kamera graf 3D ≤ 1000 ms, dan gerak bola graf beranda; mati saat `prefers-reduced-motion`) · menyembunyikan status `unverified` · foto tanpa atribusi.

Aksi destruktif (hapus, tolak, kembalikan revisi, ubah peran ke admin, konfirmasi impor) selalu lewat `ConfirmDialog` (docs/22_CHANGE_POLICY.md). Verifikasi UI: docs/23_ACCEPTANCE_CRITERIA.md.
