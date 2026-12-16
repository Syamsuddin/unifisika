# Pelengkap relasi graf (2026-12-16)

Kandidat relasi dan tautan untuk jalur impor F-16 (usulan + tinjauan), hasil analisis ulang graf produksi
(503 teori, 574 relasi). **Bukan** isi awal: jangan dipakai dengan `unifisika:seed-import`.

| Berkas | Isi |
|---|---|
| `relasi.import.json` | 296 relasi antarteori: 190 `inherits`, 51 `limit_of`, 26 `conflicts_with`, 17 `unifies`, 12 `math_prerequisite` |
| `tautan.import.json` | 6 tautan eksperimen–teori dan 30 tautan masalah terbuka–teori |
| `susulan.import.json` | 1 relasi dan 1 tautan masalah terbuka–teori untuk `conformal-gravity` (2026-12-17, lihat "Status di produksi") |

Keduanya lolos `ImportValidator`, tidak mengulang relasi yang sudah ada, dan tidak menimbulkan siklus pada silsilah
`inherits` maupun rantai `limit_of` (dijaga `tests/Feature/RelasiLengkapImportFileTest.php`).

## Status di produksi (2026-12-17)
- Enam relasi lama yang keliru (tabel "Relasi lama yang tampak keliru" di bawah) dihapus lewat `ReviewService::deleteRelation`
  atas nama akun Admin; tiap penghapusan tercatat sebagai revisi dan bisa dikembalikan lewat "kembalikan revisi".
- `relasi.import.json` dan `tautan.import.json` diimpor (batch #48 dan #49) dan 332 usulannya disahkan `unverified`.
  Hasilnya 864 relasi, keterhubungan 19,3%.
- Penghapusan `quantum-field-theory` → `conformal-gravity` membuat teori itu tanpa relasi; `susulan.import.json`
  menutupnya.

## Yang ditemukan dan dampaknya bila semua disahkan

| Ukuran | Sebelum | Sesudah |
|---|---|---|
| Relasi antarteori | 574 | 870 |
| Teori tanpa relasi | 74 | 4 |
| Teori dengan satu relasi saja | 186 | 141 |
| Pecahan graf yang tidak saling terhubung | 83 | 5 |
| Eksperimen tanpa tautan | 8 | 2 |
| Keterhubungan (docs/06 P5, dihitung `ToeIndexService`) | 14,5% | 19,3% |

- Sebagian besar dari 74 teori tanpa relasi berasal dari dua panen terakhir (`wikidata-2026-12` dan `teori-susulan`),
  yang memang masuk tanpa relasi.
- Simpul inti juga belum tersambung satu sama lain. Contohnya relativitas umum ke persamaan medan Einstein, mekanika
  kuantum ke persamaan Schrödinger, teori medan kuantum ke QED, QCD, dan Model Standar, serta Ledakan Besar lawan
  teori keadaan tetap.
- Indeks ToE hampir tidak bergerak. Pada simulasi tanpa kartu skor, 29 teori berubah dan kenaikan terbesar 0,0066
  (garis dasar 0,0323 → 0,0334), karena semua `limit_of` baru ber-`basis` `author_claim`.

## Cara menyusun
1. Wikitext 512 artikel Wikipedia bahasa Inggris yang dipetakan ke 497 teori diambil lewat Action API pada 2026-12-16,
   beserta seluruh judul pengalihannya. Beberapa artikel lain (misalnya *String vibration*, *Retrocausality*)
   ditambahkan untuk teori yang artikelnya sendiri tidak menyebut teori lain.
2. Kalimat yang menautkan dua teori di graf dikumpulkan: 3.646 pasangan belum punya relasi. Yang dibaca satu per satu
   adalah kurang lebih 1.000 pasangan dengan kata penghubung terkuat dan semua yang menyentuh teori terisolasi.
   Pasangan sisanya **belum** dibaca, jadi paket ini bukan daftar tuntas.
3. Relasi diterima hanya bila kalimatnya menyatakan hubungan itu. Kemunculan bersama nama saja ditolak.

Tipe dan arah mengikuti docs/04 dan pola isi graf yang ada:

| Tipe | Arah `from` → `to` |
|---|---|
| `limit_of` | teori yang memuat → limit, kasus khusus, atau turunannya |
| `inherits` | kerangka induk atau pendahulu → turunan |
| `unifies` | bagian yang disatukan → teori penyatu |
| `math_prerequisite` | alat matematika → teori pemakai |
| `conflicts_with` | dua klaim yang berlawanan, atau teori lama → teori yang menggantikannya |

## Tiap baris
- `quote` adalah kalimat sumber, `source_url` artikelnya, `source_revision` nomor revisi yang dibaca. Rumus di dalam
  kalimat diganti `[…]`. `quote_extra` (dan `source_urls_extra` bila artikelnya lain) dipakai bila hubungan itu butuh
  dua kalimat, misalnya "teori ini bagian mekanika fluida" dan "mekanika fluida berdasar mekanika kontinuum".
- `curation.confidence`: `high` (313 baris) berarti kalimatnya menyatakan hubungan itu langsung; `medium` (19 baris)
  berarti tipe atau arahnya sebagian tafsiran kurator (AI). **Dahulukan meninjau yang `medium`.**
- `label` adalah ringkasan kurator; `label.id` adalah draf terjemahan AI.
- Semua masuk `unverified`. `basis` `limit_of` adalah `author_claim`, dasar terendah (docs/07 aturan #2).

## Sengaja dibiarkan kosong
Tidak ditemukan kalimat sumber yang layak, jadi tidak dibuatkan relasi:
- Teori: `bragg-gray-cavity-theory`, `eotvos-rule`, `runaway-breakdown`, `titius-bode-law`.
- Eksperimen: `helium-cair-onnes` (tidak menguji teori yang ada di graf) dan `superfluida-kapitsa` (Wikipedia tidak
  sepakat dengan dirinya sendiri: *Superfluid helium-4* menyebut superfluida sebagai wujud kondensasi Bose–Einstein,
  sedangkan *Superfluidity* menyebut keduanya tidak berhubungan langsung).

## Relasi lama yang tampak keliru
Jalur impor tidak bisa menghapus atau mengganti tipe relasi. Keenamnya sudah dihapus di produksi pada 2026-12-17
(keputusan pemilik).
Semuanya berasal dari pemetaan mekanis pernyataan Wikidata (`wikipedia-2026-12/relasi.import.json`).

| Relasi lama (`inherits`) | Masalah | Saran |
|---|---|---|
| `steady-state-model` → `static-universe` | Model keadaan tetap mengembang; alam semesta statis tidak | hapus |
| `steady-state-model` → `de-sitter-universe` | Alam semesta de Sitter adalah solusi persamaan medan Einstein | hapus; gantinya `efe` → `de-sitter-universe` ada di paket ini |
| `grand-unified-theory` → `supergravity` | GUT tidak memuat gravitasi; supergravitasi menggabungkan supersimetri dan RU | hapus; gantinya ada di paket ini (`unifies`) |
| `big-bounce` → `big-bang` | Pantulan Besar adalah model asal-usul alam semesta yang diajukan belakangan, bukan induk Ledakan Besar | hapus atau balik |
| `quantum-chromodynamics` → `lattice-field-theory` | Teori medan kisi berlaku untuk teori medan kuantum umum, bukan bagian QCD | hapus; `quantum-field-theory` → `lattice-field-theory` sudah ada |
| `quantum-field-theory` → `conformal-gravity` | Gravitasi konformal adalah teori gravitasi, bukan jenis teori medan kuantum | hapus atau ganti induk |

Satu lagi di luar relasi: `variasi` dan `action-principles` sama-sama bernama "Prinsip aksi" di graf. Paket ini
menghubungkan keduanya sebagai kalkulus variasi → prinsip aksi; namanya perlu dibedakan.

## Cek cepat
```
php artisan test --filter=RelasiLengkapImportFileTest
```
