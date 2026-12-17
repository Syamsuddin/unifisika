<div align="center">

<a href="https://unifisika.hsskab.id"><img src=".github/readme/beranda-graf-3d.png" width="100%" alt="Beranda UNIFISIKA: bola graf seluruh atlas berputar, dengan kartu sorotan Relativitas umum, Gravitasi kuantum, Abdus Salam, dan Michelson–Morley yang bergaris ke simpulnya"></a>

# UNIFISIKA

**Atlas teori fisika dan ukuran jaraknya menuju Theory of Everything.**<br>
*One sourced knowledge graph of physics, from Euclidean geometry to the candidates for a Theory of Everything.*

[![Atlas daring](https://img.shields.io/website?url=https%3A%2F%2Funifisika.hsskab.id&label=atlas%20daring&up_message=unifisika.hsskab.id&down_message=offline&style=for-the-badge)](https://unifisika.hsskab.id)
[![Teori](https://img.shields.io/badge/dynamic/json?url=https%3A%2F%2Funifisika.hsskab.id%2Fapi%2Fv1%2Fteori%3Fper_halaman%3D1&query=%24.meta.total&label=teori&style=for-the-badge&color=257de0)](https://unifisika.hsskab.id/peta)
[![Rumpun](https://img.shields.io/badge/dynamic/json?url=https%3A%2F%2Funifisika.hsskab.id%2Fapi%2Fv1%2Frumpun%3Fper_halaman%3D1&query=%24.meta.total&label=rumpun&style=for-the-badge&color=6a4ce2)](https://unifisika.hsskab.id/api/v1/rumpun)
[![Masalah terbuka](https://img.shields.io/badge/dynamic/json?url=https%3A%2F%2Funifisika.hsskab.id%2Fapi%2Fv1%2Fmasalah%3Fper_halaman%3D1&query=%24.meta.total&label=masalah%20terbuka&style=for-the-badge&color=f47230)](https://unifisika.hsskab.id/frontier)

[![Indeks ToE](https://img.shields.io/badge/Indeks_ToE-I(S)%3DG%C2%B7U%C2%B7(%CE%B1R%2B(1%E2%88%92%CE%B1)P)-0e3d7e)](#indeks-toe-jarak-yang-bisa-diaudit)
[![API v1](https://img.shields.io/badge/API_v1-hanya_baca%2C_tanpa_kunci-00b894)](#akses-mesin-api-v1-dan-mcp)
[![MCP](https://img.shields.io/badge/MCP-Claude_%C2%B7_ChatGPT-191919?logo=anthropic&logoColor=white)](mcp/README.md)
[![Status tinjauan](https://img.shields.io/badge/status_tinjauan-selalu_tampil-a15c00)](#asal-usul-setiap-pernyataan)
[![Dwibahasa](https://img.shields.io/badge/bahasa-id_%C2%B7_en-0e5f7a)](#asal-usul-setiap-pernyataan)

[![Laravel](https://img.shields.io/badge/Laravel-13-ff2d20?logo=laravel&logoColor=white)](https://laravel.com/)
[![PHP](https://img.shields.io/badge/PHP-%E2%89%A5%208.4.1-777bb4?logo=php&logoColor=white)](https://www.php.net/)
[![Vue](https://img.shields.io/badge/Vue-3-42b883?logo=vuedotjs&logoColor=white)](https://vuejs.org/)
[![MySQL](https://img.shields.io/badge/MySQL-8-4479a1?logo=mysql&logoColor=white)](https://www.mysql.com/)
[![three.js](https://img.shields.io/badge/three.js-graf_3D-000000?logo=threedotjs&logoColor=white)](https://threejs.org/)
[![KaTeX](https://img.shields.io/badge/KaTeX-rumus-329894?logo=katex&logoColor=white)](https://katex.org/)
[![Pest](https://img.shields.io/badge/tes-Pest_%C2%B7_node%3Atest-f28d1a)](#pengujian-dan-mutu-kode)

[![Lisensi](https://img.shields.io/badge/lisensi-MIT_(kode_%2B_data)-blue)](LICENSE)
[![Kutip](https://img.shields.io/badge/kutip-CITATION.cff-555?logo=googlescholar&logoColor=white)](CITATION.cff)
[![Commit terakhir](https://img.shields.io/github/last-commit/Syamsuddin/unifisika?label=commit%20terakhir)](https://github.com/Syamsuddin/unifisika/commits/main)
[![Tag](https://img.shields.io/github/v/tag/Syamsuddin/unifisika?label=tag)](CHANGELOG.md)

[**Buka atlas**](https://unifisika.hsskab.id) · [Peta relasi](https://unifisika.hsskab.id/peta) · [Head to head RU vs MK](https://unifisika.hsskab.id/head-to-head) · [Kandidat ToE](https://unifisika.hsskab.id/kandidat) · [API](#akses-mesin-api-v1-dan-mcp)

</div>

---

## Abstract (English)

UNIFISIKA stores physics as **one sourced knowledge graph**: theories, experiments, open problems, and physical variables (SI units and dimensions), joined by typed edges such as `limit_of`, `unifies`, `conflicts_with`, `math_prerequisite`, and `tests`. Every `limit_of` edge carries its **evidence basis** (`author_claim`, `independent`, or `experimental`), and every field carries a provenance record: origin, review status (`unverified` → `sourced` → `verified`), source, and full revision history. Nothing becomes `verified` without a source, and `unverified` is never hidden.

The same graph drives ten views (3D graph, relation map, timeline, unification tree, regime map on log₁₀ scale axes, a c–G–ħ constant cube, a GR-vs-QM head-to-head, and more), five analysis tools, and an auditable **ToE Index**, $I(S) = G\cdot U\cdot(\alpha R + (1-\alpha)P)$. The index scores a theory, a chosen set of theories, or the whole of established physics against thirteen explicit requirements (singularities, black-hole entropy, Planck-scale spacetime, the cosmological constant, …). It is a measure of what has been curated and sourced. It is not a verdict on any theory.

The atlas is live at **[unifisika.hsskab.id](https://unifisika.hsskab.id)**, with a keyless read-only JSON API and an MCP server, so Claude and ChatGPT can query the graph as a tool. Interface and content are bilingual (Indonesian/English). Code and data are MIT. The rest of this README is in Indonesian. The diagrams and charts are drawn from production data as of 2026-12-16.

---

## Daftar isi

- [Mengapa atlas ini](#mengapa-atlas-ini)
- [Atlas dalam angka](#atlas-dalam-angka)
- [Graf sebagai objek fisika](#graf-sebagai-objek-fisika)
- [Indeks ToE: jarak yang bisa diaudit](#indeks-toe-jarak-yang-bisa-diaudit)
- [Sepuluh view, lima alat analisis](#sepuluh-view-lima-alat-analisis)
- [Masalah terbuka](#masalah-terbuka)
- [Asal-usul setiap pernyataan](#asal-usul-setiap-pernyataan)
- [Akses mesin: API v1 dan MCP](#akses-mesin-api-v1-dan-mcp)
- [Untuk fisikawan: cara ikut mengkurasi](#untuk-fisikawan-cara-ikut-mengkurasi)
- [Arsitektur dan teknologi](#arsitektur-dan-teknologi)
- [Memulai](#memulai) · [Pengujian](#pengujian-dan-mutu-kode) · [Dokumentasi](#dokumentasi) · [Lisensi](#lisensi) · [Cara mengutip](#cara-mengutip)

---

## Mengapa atlas ini

Relativitas umum dan mekanika kuantum masing-masing teruji di wilayahnya, tetapi belum menyatu. Yang jarang terlihat dalam satu tempat adalah **struktur** di antara keduanya:

- teori mana yang menjadi limit dari teori mana, dan atas dasar bukti apa;
- variabel dan konstanta apa yang dipakai bersama;
- di rentang panjang, energi, kecepatan, dan potensial gravitasi mana tiap teori berlaku;
- di titik mana dua teori bertentangan;
- syarat apa yang harus dipenuhi kandidat penyatuan, dan syarat mana yang sudah dicatat dengan sumber.

UNIFISIKA menyimpan semua itu sebagai satu graf bertipe. Setiap view adalah proyeksi dari graf yang sama, jadi tidak ada fakta yang disimpan dua kali. Setiap angka di atlas bisa ditelusuri balik ke klaim, sumber, dan revisinya.

> **Batas jujur.** UNIFISIKA memetakan syarat dan gap menuju ToE. Atlas ini tidak menemukan ToE dan tidak menilai benar-salahnya teori kandidat. Skor kandidat hanya mencatat capaian bersumber pada kriteria yang sama untuk semua kandidat.

---

## Atlas dalam angka

Angka di bawah diambil dari `/graf.json` dan beranda produksi pada 2026-12-16. Angka terkini ada di [beranda atlas](https://unifisika.hsskab.id) dan di badge di atas.

| Simpul | Jumlah | | Isi pendukung | Jumlah |
|---|---:|---|---|---:|
| Teori | 503 | | Variabel dan konstanta | 94 |
| Eksperimen | 50 | | Persamaan (LaTeX) | 84 |
| Masalah terbuka | 22 | | Tokoh | 438 |
| **Tepi bertipe** | **995** | | Sumber | 495 |
| Rumpun fisika | 13 | | Klaim | 2.094 |

<picture>
  <source media="(prefers-color-scheme: dark)" srcset=".github/readme/teori-per-rumpun-dark.svg">
  <img src=".github/readme/teori-per-rumpun-light.svg" width="100%" alt="Grafik batang bertumpuk: jumlah teori per rumpun menurut status bukti (mapan, spekulatif, terbantah). Kandidat penyatuan 96 (semua spekulatif); Medan kuantum model standar 83; Relativitas umum 60; Kosmologi astrofisika 47; Mekanika kuantum 42; Teori terbantah 41; Mekanika klasik 36; Termodinamika statistik 33; Zat mampat 26; Matematika penopang 14; Relativitas khusus 10; Elektromagnetik optik 8; Atom nuklir partikel 7.">
</picture>

Rumpun *Teori terbantah* sengaja ada. Eter, alam semesta statis, geosentrisme, teori kalorik, dan cahaya lelah tetap tercatat dengan status bukti `refuted`, dan beberapa di antaranya terhubung lewat `conflicts_with` ke teori penggantinya (geosentrisme ke heliosentrisme, teori kalorik ke termodinamika, cahaya lelah ke Ledakan Besar). Sejarah penolakan adalah bagian dari struktur fisika. Anggota `refuted` juga membuat gerbang $G$ Indeks ToE bernilai nol.

<picture>
  <source media="(prefers-color-scheme: dark)" srcset=".github/readme/teori-per-periode-dark.svg">
  <img src=".github/readme/teori-per-periode-light.svg" width="100%" alt="Histogram 110 teori bertahun numerik per periode 25 tahun; puncak 24 teori pada periode 1900–1924, disusul 19 pada 1925–1949.">
</picture>

<picture>
  <source media="(prefers-color-scheme: dark)" srcset=".github/readme/tepi-per-tipe-dark.svg">
  <img src=".github/readme/tepi-per-tipe-light.svg" width="100%" alt="Grafik batang tepi graf per tipe: mewarisi 636, limit 124, menguji 46, prasyarat matematika 43, mengklaim menjawab 41, bertentangan 38, terlibat 31, menyatukan 22, memicu 11, menantang 2, membantah 1.">
</picture>

---

## Graf sebagai objek fisika

### Tepi bertipe dengan dasar bukti

| Tipe | Makna (arah: asal → tujuan) |
|---|---|
| `limit_of` | Tujuan adalah limit dari asal. Membawa `basis`: `author_claim`, `independent`, atau `experimental` |
| `unifies` | Asal disatukan ke dalam tujuan |
| `inherits` | Tujuan mewarisi konsep dari asal |
| `math_prerequisite` | Asal adalah prasyarat matematis tujuan |
| `conflicts_with` | Kedua teori bertentangan; variabel penyebabnya ditampilkan di [Konflik](https://unifisika.hsskab.id/konflik) |
| `challenges` | Asal menantang tujuan |
| eksperimen → teori | `tests`, `refutes`, `motivates`, `enabled_by` |
| masalah terbuka ↔ teori | `involves`, `addresses` |

`basis` bukan hiasan. `independent` dan `experimental` hanya boleh diisi bila relasi itu punya klaim `verified` dengan sumber, dan basis itu menentukan bobot rantai di komponen *R* Indeks ToE: `author_claim` bernilai 0,25, `independent` dan `experimental` bernilai 1.

### Contoh: jalur nyata di graf

Diagram ini memuat empat jalur terpendek yang dikembalikan `GET /api/v1/jalur` di produksi, apa adanya, termasuk label relasinya. Status tinjauan tiap simpul tertulis di bawah namanya.

```mermaid
flowchart TB
    euclid["Geometri Euclid<br/><i>unverified</i>"] -->|prasyarat matematika:<br/>geometri jarak dan koordinat| gauss["Kelengkungan Gauss<br/><i>unverified</i>"]
    gauss -->|prasyarat matematika:<br/>kelengkungan intrinsik diperumum ke n dimensi| riemann["Geometri Riemann<br/><i>unverified</i>"]
    riemann -->|prasyarat matematika:<br/>kerangka geometri relativitas umum| gr["Relativitas umum<br/><i>sourced</i>"]
    gr -->|limit: limit Newton<br/>medan lemah, gerak lambat| newton["Gravitasi Newton<br/><i>unverified</i>"]
    efe["Persamaan medan Einstein<br/><i>unverified</i>"] -->|limit: medan lemah<br/>dan kecepatan rendah| newton
    string["Teori dawai<br/><i>verified</i>"] -->|limit: persamaan gerak dawai<br/>memperumum persamaan Einstein| efe
    gr -->|mewarisi: langsung berdasar<br/>rumusan geometris Einstein| lqg["Gravitasi kuantum simpal<br/><i>verified</i>"]
    maxwell["Elektromagnetik Maxwell<br/><i>unverified</i>"] -->|menyatukan: upaya Einstein menyatukan<br/>elektromagnetisme dengan RU| uft["Teori medan terpadu<br/><i>sourced</i>"]
    uft -->|mewarisi: penyatuan gaya-gaya<br/>fundamental dalam satu teori| toe["Teori segala sesuatu<br/><i>sourced</i>"]
    toe -->|mewarisi: kandidat<br/>teori segala sesuatu| string

    classDef verified stroke:#00a888,stroke-width:3px
    classDef sourced stroke:#338ced,stroke-width:2px
    classDef unverified stroke:#e76624,stroke-width:1px,stroke-dasharray:4 3
    class string,lqg verified
    class gr,uft,toe sourced
    class euclid,gauss,riemann,newton,efe,maxwell unverified
```

Coba sendiri: `curl 'https://unifisika.hsskab.id/api/v1/jalur?dari=newtongrav&ke=string-theory'`.

### Variabel, rezim, dan konstanta

| Aspek | Konvensi di atlas |
|---|---|
| Variabel | Simbol, satuan SI, dimensi (mis. `L T⁻¹` untuk *c*), nilai, jenis (`constant`, besaran, operator, …), dan peran per teori. Simbol peka huruf besar-kecil: `G` ≠ `g`, dan *h* untuk konstanta Planck dibedakan dari *h* regangan gelombang gravitasi |
| Rezim | Wilayah berlaku per teori dalam log₁₀ pada empat sumbu: panjang (m), energi (eV), kecepatan (dalam *c*), potensial gravitasi (*φ*). Wilayah teruji dibedakan dari ekstrapolasi; batas kabur ditandai. Setiap rezim punya klaim dan status tinjauannya sendiri |
| Kubus konstanta | Teori dikelompokkan menurut konstanta yang dipakainya, *c*, *G*, dan *ħ*, menjadi delapan sudut kubus ([lihat](https://unifisika.hsskab.id/konstanta)) |
| Rumus | LaTeX, dirender KaTeX. Rumus yang gagal diurai ditampilkan apa adanya, tidak dibuang |

---

## Indeks ToE: jarak yang bisa diaudit

Indeks ToE mengukur seberapa jauh himpunan teori $S$ dari sebuah Theory of Everything, pada skala 0–1:

```math
I(S) \;=\; G \cdot U \cdot \bigl(\alpha R + (1-\alpha) P\bigr), \qquad 0 \le I(S) \le 1
```

Anggota berkategori matematika dibuang dari $S$ lebih dulu. $T$ adalah himpunan semua teori mapan nonmatematika di rumpun berbobot positif.

| Komponen | Definisi |
|---|---|
| $G$ gerbang | $0$ bila ada anggota $S$ berstatus bukti `refuted`; selain itu $1$ |
| $U$ kesatuan | $U = k^{-\beta}$, dengan $k$ jumlah **kerangka mandiri**: anggota $S$ yang tidak terjangkau dari anggota lain lewat rantai `limit_of`. Satu teori: $k = 1$ |
| $R$ reproduksi | $R = \sum_{t\in T} w_t e_t \big/ \sum_{t\in T} w_t$. $e_t = 1$ bila $t \in S$; bila $t$ terjangkau dari $S$ lewat rantai `limit_of`, $e_t$ adalah bobot bukti terkecil di rantai terbaik; selain itu $0$. $w_t$ = bobot rumpun ÷ jumlah teori $T$ di rumpun itu |
| $P$ penyelesaian | $P = \sum_i w_i c_i \big/ \sum_i w_i$ atas syarat ToE berbobot. $c_i$ = capaian bersumber terbaik di antara anggota $S$, dikali bobot bukti |

Parameter bawaan $\alpha = \beta = 0{,}5$ tersimpan di [`config/toe_index.php`](config/toe_index.php), bukan di basis data, sehingga setiap perubahan bobot tercatat di riwayat git. Sifat berikut diuji otomatis: $I = 1$ hanya bila $G = U = R = P = 1$; syarat berbobot 0 tidak mengubah skor; bobot berlaku sama untuk semua kandidat; dan anggota baru yang tidak menyerap anggota lain tidak menaikkan $U$.

```mermaid
flowchart LR
    S["Himpunan S<br/>(satu teori, pilihan ≤ 12,<br/>atau garis dasar T)"] --> M["buang anggota<br/>kategori math"]
    M --> G{"ada anggota<br/>refuted?"}
    G -->|ya| Z["G = 0 → I = 0"]
    G -->|tidak| U["U = k^(−β)<br/>k = kerangka mandiri<br/>lewat rantai limit_of"]
    M --> R["R: reproduksi teori mapan T<br/>lewat limit_of × bobot basis"]
    M --> P["P: capaian bersumber<br/>pada syarat S01–S13<br/>× bobot profil"]
    U --> I["I(S) = G · U · (αR + (1−α)P)"]
    R --> I
    P --> I
    I --> D["tampil bersama profil, tanggal hitung,<br/>empat komponen, dan daftar k kerangka"]
```

### Tiga belas syarat ToE

Komponen $P$ dinilai terhadap tiga belas syarat tetap. Profil `inti` memberi bobot 1 pada S01–S04, dan profil `ketat` menambahkan S08–S12. Bobot tidak pernah diberikan per kandidat.

| Lapis 2: fenomena yang belum terjelaskan | Lapis 3: sifat teori final |
|---|---|
| **S01** singularitas | **S08** tanpa parameter bebas *(pecahan konstanta yang dihitung)* |
| **S02** entropi lubang hitam dan paradoks informasi | **S09** unik |
| **S03** ruang-waktu skala Planck dan masalah waktu | **S10** kondisi awal alam semesta |
| **S04** nilai konstanta kosmologi | **S11** masalah pengukuran |
| **S05** materi gelap | **S12** jumlah dimensi ruang |
| **S06** asimetri materi–antimateri | **S13** gravitasi dikuantisasi *(biner)* |
| **S07** massa neutrino | |

Reproduksi relativitas umum dan Model Standar sengaja tidak menjadi syarat P. Keduanya masuk ke komponen $R$ sebagai rantai `limit_of` ber-`basis` dari kandidat ke teori mapan.

### Garis dasar hari ini, dengan tandanya

<picture>
  <source media="(prefers-color-scheme: dark)" srcset=".github/readme/indeks-toe-garis-dasar-dark.svg">
  <img src=".github/readme/indeks-toe-garis-dasar-light.svg" width="100%" alt="Indeks ToE garis dasar profil inti, dihitung 2026-12-16: I = 0,03, G = 1, U = 0,07 (k = 224 kerangka mandiri), R = 1, P = 0. Kelengkapan kurasi: cakupan rumpun 1 (ambang 0,8), keterhubungan 0,19 (ambang 0,9), porsi terverifikasi 0,02, syarat tercatat 0,31. Bertanda curation_insufficient dan framework_uncurated.">
</picture>

Grafik di atas menunjukkan mengapa indeks ini jujur terhadap dirinya sendiri. Garis dasar seluruh fisika mapan saat ini terpecah menjadi $k = 224$ kerangka mandiri, karena rantai `limit_of` yang menghubungkannya baru sebagian dikurasi. Akibatnya $U$ kecil. Keterhubungan 0,19 masih di bawah ambang 0,9, sehingga garis dasar bertanda **kurasi belum cukup** dan tidak dipakai sebagai pembanding kandidat. Angka ini akan bergerak setiap kali sebuah relasi limit dikurasi dan bersumber. Daftar lengkap 224 kerangka itu ada di [`/api/v1/indeks`](https://unifisika.hsskab.id/api/v1/indeks) dan di [halaman Kandidat](https://unifisika.hsskab.id/kandidat).

---

## Sepuluh view, lima alat analisis

Semua tangkapan layar di bawah diambil dari [unifisika.hsskab.id](https://unifisika.hsskab.id) pada 2026-12-16. Setiap view membaca satu salinan graf yang sama.

<table>
<tr>
<td width="50%"><a href="https://unifisika.hsskab.id/graf-3d"><img src=".github/readme/view-graf3d.png" alt="Graf 3D gaya-pegas"></a><br><b>Graf 3D</b>: graf gaya-pegas tiga dimensi. Sumbu tegaknya bisa Indeks ToE, tahun, atau bebas</td>
<td width="50%"><a href="https://unifisika.hsskab.id/teori/general-relativity"><img src=".github/readme/view-teori.png" alt="Kartu teori Relativitas umum"></a><br><b>Kartu teori</b>: tokoh, isi, persamaan, variabel, relasi, rezim, klaim, dan sumber, masing-masing dengan lencana status</td>
</tr>
<tr>
<td><a href="https://unifisika.hsskab.id/head-to-head"><img src=".github/readme/view-h2h.png" alt="Head to head relativitas umum vs mekanika kuantum"></a><br><b>Head to head RU vs MK</b>: akar bersama, jembatan, zona tabrakan, dan kandidat per aspek</td>
<td><a href="https://unifisika.hsskab.id/rezim"><img src=".github/readme/view-rezim.png" alt="Peta rezim"></a><br><b>Peta rezim</b>: wilayah berlaku pada sumbu log₁₀ (panjang, energi, kecepatan, potensial gravitasi), beserta gap-nya</td>
</tr>
<tr>
<td><a href="https://unifisika.hsskab.id/konstanta"><img src=".github/readme/view-konstanta.png" alt="Kubus konstanta c G ħ"></a><br><b>Kubus konstanta</b>: teori di delapan sudut kubus <i>c</i>–<i>G</i>–<i>ħ</i></td>
<td><a href="https://unifisika.hsskab.id/variabel"><img src=".github/readme/view-variabel.png" alt="Matriks variabel"></a><br><b>Matriks variabel</b>: variabel × teori; konstanta, besaran, tensor, operator</td>
</tr>
<tr>
<td><a href="https://unifisika.hsskab.id/kandidat"><img src=".github/readme/view-kandidat.png" alt="Kandidat ToE"></a><br><b>Kandidat ToE</b>: Indeks ToE per kandidat, lengkap dengan komponen, profil, dan tabel kepekaan</td>
<td><a href="https://unifisika.hsskab.id/konflik"><img src=".github/readme/view-konflik.png" alt="Pemeriksa konflik"></a><br><b>Konflik</b>: pasangan teori yang bertentangan dan variabel penyebabnya</td>
</tr>
<tr>
<td><a href="https://unifisika.hsskab.id/penyatuan"><img src=".github/readme/view-penyatuan.png" alt="Pohon penyatuan"></a><br><b>Pohon penyatuan</b>: pohon dari relasi <code>unifies</code></td>
<td><a href="https://unifisika.hsskab.id/frontier"><img src=".github/readme/view-frontier.png" alt="Frontier masalah terbuka"></a><br><b>Frontier</b>: masalah terbuka menurut keparahan, beserta teori yang terlibat dan yang mengklaim menjawabnya</td>
</tr>
</table>

| Jelajah | Variabel | Analisis |
|---|---|---|
| [Peta relasi](https://unifisika.hsskab.id/peta) · [Graf 3D](https://unifisika.hsskab.id/graf-3d) · [Garis waktu](https://unifisika.hsskab.id/waktu) · [Pohon penyatuan](https://unifisika.hsskab.id/penyatuan) · [Tokoh](https://unifisika.hsskab.id/tokoh) | [Matriks variabel](https://unifisika.hsskab.id/variabel) · [Kubus konstanta](https://unifisika.hsskab.id/konstanta) | [Head to head](https://unifisika.hsskab.id/head-to-head) · [Peta rezim](https://unifisika.hsskab.id/rezim) · [Frontier](https://unifisika.hsskab.id/frontier) · [Konflik](https://unifisika.hsskab.id/konflik) · [Kandidat ToE](https://unifisika.hsskab.id/kandidat) · [Pelacak jalur](https://unifisika.hsskab.id/jalur) · [Tanya graf](https://unifisika.hsskab.id/tanya) |

*Tanya graf* menerjemahkan pertanyaan bahasa biasa menjadi salah satu intent kueri yang terdaftar, lalu menyorot hasilnya di graf. Model bahasa tidak pernah menjawab dengan prosa bebas dan tidak pernah menulis SQL.

---

## Masalah terbuka

Atlas memuat 22 masalah terbuka. Lima berkeparahan tinggi, menurut `GET /api/v1/masalah` pada 2026-12-16:

| Masalah | Teori tertaut | Status tinjauan |
|---|---:|---|
| [Gravitasi kuantum](https://unifisika.hsskab.id/frontier/qg) | 13 | `unverified` |
| [Materi gelap](https://unifisika.hsskab.id/frontier/materi-gelap) | 10 | `unverified` |
| [Masalah pengukuran](https://unifisika.hsskab.id/frontier/open) | 6 | `unverified` |
| [Energi gelap](https://unifisika.hsskab.id/frontier/energi-gelap) | 5 | `unverified` |
| [Asimetri materi–antimateri](https://unifisika.hsskab.id/frontier/asimetri-materi-antimateri) | 2 | `unverified` |

Tautan masalah ↔ teori dibedakan antara `involves` (teori terlibat dalam masalah) dan `addresses` (teori mengklaim menjawab). Klaim menjawab bukan berarti berhasil menjawab.

---

## Asal-usul setiap pernyataan

Sebagai rujukan ilmiah, atlas ini menerapkan disiplin editorial yang ditegakkan oleh kode dan tes, bukan sekadar anjuran.

1. **Setiap isian adalah klaim.** Klaim mencatat asal (`ai`, `web`, `admin`, `user`), tingkat keyakinan, status tinjauan, dan sumbernya.
2. **Tidak ada `verified` tanpa sumber.** Upaya menyimpannya ditolak dengan galat 422, dan status itu tidak bisa diisi lewat *mass assignment*.
3. **`unverified` tidak pernah disembunyikan**, baik di kartu, di view, di API, maupun di MCP.
4. **Riwayat lengkap dan dapat dipulihkan.** Setiap tulis menambah satu revisi (sebelum dan sesudah). Memulihkan revisi juga tercatat sebagai revisi baru.
5. **Satu antrean tinjauan untuk semua jalur.** Pengusul tidak boleh meninjau usulannya sendiri, dan penolakan wajib disertai catatan.
6. **AI tidak menulis fakta.** Draf AI masuk antrean seperti usulan manusia.
7. **Tidak ada isi fisika di kode.** Tahun, nama, angka, dan rumus hanya berasal dari data bersumber, tidak pernah dari kode, seeder, atau tes.

```mermaid
flowchart LR
    U["Usulan pengguna<br/>(dengan rujukan)"] --> V
    J["Impor JSON<br/>unifisika.import.v1"] --> V
    A["Draf AI lewat API"] --> V
    V["Validator yang sama<br/>+ pratinjau"] --> Q["Antrean tinjauan"]
    Q --> K{"Kurator<br/>(bukan pengusul)"}
    K -->|sahkan + sumber| W["Klaim + revisi ditulis<br/>lewat Service"]
    K -->|tolak + catatan| X["Ditolak, tercatat"]
    W --> S1["unverified"] --> S2["sourced"] --> S3["verified<br/>(wajib sumber)"]
```

<picture>
  <source media="(prefers-color-scheme: dark)" srcset=".github/readme/status-tinjauan-dark.svg">
  <img src=".github/readme/status-tinjauan-light.svg" width="100%" alt="Status tinjauan: simpul graf 575 (22 terverifikasi, 403 bersumber, 150 belum diverifikasi); teori 503 (22, 403, 78); relasi teori–teori 865 (49 bersumber, 816 belum diverifikasi).">
</picture>

Grafik ini kami tampilkan apa adanya. Sebagian besar teori sudah **bersumber**, tetapi relasi antarteori masih didominasi `unverified`. Di bagian itulah tinjauan fisikawan paling dibutuhkan. Model datanya lengkap ada di [docs/07](docs/07_DATA_MODEL.md):

<details>
<summary><b>Diagram entitas</b></summary>

```mermaid
erDiagram
    branches ||--o{ theories : "rumpun"
    theories ||--o{ relations : "asal / tujuan"
    theories ||--o{ equations : "memuat"
    theories ||--o{ regimes : "wilayah berlaku"
    theories }o--o{ variables : "theory_variable"
    theories }o--o{ experiments : "experiment_theory"
    theories }o--o{ open_problems : "problem_theory"
    theories }o--o{ people : "theory_person"
    theories ||--o{ candidate_scores : "capaian"
    criteria ||--o{ candidate_scores : "S01–S13"
    claims }o--o| sources : "bersumber"
    claims }o--|| theories : "subjek (morf)"
    revisions }o--|| theories : "subjek (morf)"
    media |o--o{ people : "foto berlisensi"
```

</details>

---

## Akses mesin: API v1 dan MCP

Data yang sama tersedia untuk program dan asisten AI. Aksesnya hanya baca, tanpa kunci, dibatasi 60 permintaan per menit per IP. Setiap respons membawa `review_status`, sumber, dan `meta.license`.

```bash
# daftar teori yang memuat kata "gravit", dalam bahasa Inggris
curl 'https://unifisika.hsskab.id/api/v1/teori?q=gravit&bahasa=en'

# satu teori lengkap: persamaan, variabel, rezim, klaim, sumber, Indeks ToE profil inti
curl 'https://unifisika.hsskab.id/api/v1/teori/general-relativity'

# Indeks ToE untuk himpunan pilihan (maks 12 slug), profil ketat
curl 'https://unifisika.hsskab.id/api/v1/indeks?himpunan=string-theory,general-relativity&profil=ketat'
```

| Endpoint | Isi |
|---|---|
| `/api/v1/rumpun` | 13 rumpun dengan bobot dan jumlah teori |
| `/api/v1/teori` | daftar teori, disaring per rumpun, status bukti, pilar, kategori, atau `q` |
| `/api/v1/teori/{slug}` | satu teori lengkap, beserta klaim dan sumber |
| `/api/v1/teori/{slug}/relasi` | leluhur, keturunan, limit, konflik, dan tetangga lewat variabel (1–3 lompatan) |
| `/api/v1/variabel/{slug}` | simbol, satuan, dimensi, nilai, dan teori pemakai |
| `/api/v1/masalah` | masalah terbuka beserta teori terkait |
| `/api/v1/jalur` | rantai relasi terpendek antara dua teori |
| `/api/v1/indeks` | Indeks ToE beserta komponen, kerangka mandiri, kelengkapan, dan tanda |

**Server MCP** ([`mcp/`](mcp/README.md)) memetakan API itu menjadi sepuluh alat baca: delapan alat `unifisika_*` 1:1 dengan endpoint di atas, ditambah `search` dan `fetch` berskema OpenAI untuk Deep Research di ChatGPT. Hasil alat adalah JSON API apa adanya, tanpa diringkas.

| Klien | Cara pakai |
|---|---|
| claude.ai (web, seluler) | Settings → Connectors → Add custom connector → `https://unifisika.hsskab.id/mcp`, tanpa autentikasi |
| ChatGPT (web) | Tambah server MCP kustom → `https://unifisika.hsskab.id/mcp`, *No authentication* |
| Claude Code | `claude mcp add unifisika -e UNIFISIKA_API_URL=https://unifisika.hsskab.id -- node /path/ke/mcp/src/index.js` |

Contoh pertanyaan untuk asisten yang tersambung: *"Rantai `limit_of` apa yang menghubungkan teori dawai ke gravitasi Newton, dan apa dasar bukti tiap tautannya?"*

---

## Untuk fisikawan: cara ikut mengkurasi

Atlas ini paling berguna bila diperiksa oleh orang yang paham fisikanya. Kontribusi yang paling bernilai saat ini:

- **Mengaudit relasi `limit_of`** beserta dasar buktinya. Satu limit yang terverifikasi dengan sumber `independent` atau `experimental` langsung menaikkan $R$ dan bisa menurunkan $k$ pada garis dasar.
- **Mengoreksi rezim berlaku**, yaitu eksponen log₁₀ pada empat sumbu, wilayah teruji versus ekstrapolasi.
- **Mencatat capaian kandidat** pada syarat S01–S13, dengan makalah rujukan.
- **Menandai konflik** antarteori beserta variabel penyebabnya.

Caranya: daftar di [atlas](https://unifisika.hsskab.id/daftar), verifikasi email, lalu kirim usulan dari **Akun › Usulan**. Setiap usulan wajib menyertakan rujukan yang dapat diperiksa (makalah, buku, atau URL). Usulan ditinjau kurator, dan pengusul tidak meninjau usulannya sendiri. Untuk diskusi yang lebih panjang, buka [GitHub Issues](https://github.com/Syamsuddin/unifisika/issues) dengan menyebut slug entitas, isian yang dikoreksi, dan rujukannya.

---

## Arsitektur dan teknologi

Satu aplikasi web *monolith*: Laravel dengan Inertia dan Vue 3. Rincian keputusan arsitektur ada di [docs/08](docs/08_ARCHITECTURE.md).

```mermaid
flowchart TB
    subgraph Peramban
        P["Halaman Vue 3 (Inertia)"] --> St["store Pinia:<br/>satu salinan /graf.json"]
        St --> Vw["Cytoscape · D3 · 3d-force-graph · KaTeX"]
    end
    subgraph Server["Server Laravel"]
        C["Controller tipis"] --> Sv["Service: Graph, Analysis,<br/>ToeIndex, Review, Intake"]
        Sv --> DB[("MySQL 8<br/>graf relasional")]
        Sv --> Ca["cache graf per locale,<br/>dibuang setiap tulis"]
    end
    subgraph Mesin
        API["/api/v1 · hanya GET"]
        MCP["server MCP Node<br/>stdio · Streamable HTTP /mcp"]
    end
    P <--> C
    API --> Sv
    MCP --> API
    AI["Claude · ChatGPT"] --> MCP
```

| Lapisan | Teknologi |
|---|---|
| Bahasa dan framework | PHP ≥ 8.4.1, Laravel 13 |
| Basis data | MySQL 8. Tidak ada basis data graf: penelusuran graf dilakukan di PHP atas graf ter-cache |
| Antarmuka | Vue 3 (Composition API) lewat Inertia.js, Pinia, vue-i18n |
| Visualisasi | Cytoscape.js (2D), D3 (garis waktu, rezim, pohon), 3d-force-graph di atas three.js (3D), KaTeX (rumus) |
| Server MCP | SDK MCP resmi v2 (`@modelcontextprotocol/server`), zod, Node ≥ 20 |
| Tes dan mutu | Pest, `node:test`, Laravel Pint, ESLint, Prettier |

Beberapa pilihan **sengaja tidak dipakai**: jQuery, Tailwind CSS, pustaka komponen UI, basis data graf, SPA terpisah, API tulis publik, dan tabel terjemahan. Alasannya ada di [docs/09](docs/09_STACK.md).

---

## Memulai

<details>
<summary><b>Instalasi lokal</b></summary>

Prasyarat: PHP ≥ 8.4.1 (`pdo_mysql`, `mbstring`, `intl`, `gd`, `zip`), Composer, Node.js ≥ 20, MySQL 8.

```bash
git clone https://github.com/Syamsuddin/unifisika.git
cd unifisika
composer install
npm install
cp .env.example .env
php artisan key:generate
```

Isi `.env`, minimal `DB_*`, `APP_URL`, `MAIL_*`, `UNIFISIKA_ADMIN_EMAIL`, dan `UNIFISIKA_ADMIN_PASSWORD` (daftar lengkap: [docs/10](docs/10_DEV_ENV.md)). Jangan pernah meng-*commit* `.env`. Setelah itu, buat basis data `utf8mb4` kosong dan jalankan:

```bash
php artisan migrate
php artisan db:seed                                              # rumpun, 13 syarat ToE, admin pertama
php artisan unifisika:seed-import database/seed/peta-awal.json   # isi awal, hanya pada graf kosong
php artisan storage:link

php artisan serve                  # terminal 1
npm run dev                        # terminal 2
php artisan queue:work --tries=1   # terminal 3
```

`unifisika:seed-import` menolak berjalan bila graf sudah berisi. Isi berikutnya masuk lewat antrean tinjauan (impor JSON, usulan, atau draf AI). Daftar perintah lengkap ada di [docs/11](docs/11_COMMANDS.md).

</details>

## Pengujian dan mutu kode

```bash
php artisan test            # suite Pest (MySQL terpisah, lihat phpunit.xml)
npm --prefix mcp test       # server MCP (API dipalsukan)
vendor/bin/pint --test      # format PHP
npm run lint                # ESLint + Prettier
bash scripts/validate.sh    # konsistensi blueprint
```

Menghijaukan tes dengan menghapus atau melonggarkan asersi dilarang. Strategi dan cakupan wajib tes ada di [docs/13](docs/13_TESTING.md).

## Dokumentasi

Proyek ini dibangun dari **blueprint bernomor** di [`docs/`](docs/): ringkasan, PRD, lingkup, roadmap, model domain dan data, proses bisnis (termasuk spesifikasi Indeks ToE di §P5), arsitektur, keamanan, kebijakan perubahan, kriteria terima, dan konvensi UI. Peta pemuatan konteks ada di [INDEX.md](INDEX.md), dan riwayat perubahan di [CHANGELOG.md](CHANGELOG.md).

## Keamanan

Jangan melaporkan kerentanan lewat *issue* publik. Gunakan [pelaporan kerentanan privat GitHub](https://github.com/Syamsuddin/unifisika/security/advisories/new). Aturan keamanan proyek ada di [docs/21](docs/21_SECURITY_RULES.md).

## Lisensi

| Bagian | Lisensi |
|---|---|
| Kode sumber (aplikasi dan `mcp/`) | [MIT](LICENSE) |
| Isi basis data (teori, relasi, variabel, klaim) | MIT, dinyatakan di `meta.license` setiap respons API. Status tinjauan tetap melekat: isi `unverified` belum diperiksa kurator |
| Media (foto tokoh, gambar teori) | Mengikuti lisensi tiap berkas; lisensi, atribusi, dan URL sumber wajib ada |

## Cara mengutip

Metadata kutipan ada di [CITATION.cff](CITATION.cff), dan GitHub menampilkannya lewat tombol **Cite this repository**.

```bibtex
@software{syamsuddin_unifisika,
  author  = {Syamsuddin},
  title   = {{UNIFISIKA}: Atlas teori fisika dan ukuran jaraknya menuju Theory of Everything},
  year    = {2026},
  url     = {https://github.com/Syamsuddin/unifisika},
  note    = {Atlas daring: https://unifisika.hsskab.id},
  license = {MIT}
}
```

Bila mengutip **isi** tertentu, misalnya sebuah relasi limit atau nilai variabel, sebutkan slug entitas, tanggal akses, dan status tinjauannya. Isi berstatus `unverified` sebaiknya tidak dikutip sebagai fakta; rujuklah sumber primernya.

---

<div align="center">
<sub>UNIFISIKA · satu graf bersumber, dari geometri Euclid sampai kandidat Theory of Everything · MIT</sub>
</div>
