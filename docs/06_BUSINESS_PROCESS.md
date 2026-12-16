# 06 — BUSINESS_PROCESS

Peran: docs/05_USER_ROLE.md. Data: docs/07_DATA_MODEL.md.

## P1 — Jelajah (F-01, F-02, F-03, F-06…F-14, F-25)
1. Halaman view dimuat (Inertia) → klien mengambil `/graf.json` sekali, menyimpan di store.
2. View menggambar proyeksinya dari store. Saring: rumpun, status bukti, rentang tahun, pilar.
3. Klik simpul → modal kartu teori (data dari store; bagian berat seperti sumber diambil dari `/teori/{slug}`).
4. Dari kartu: klik relasi/variabel/tokoh → pindah sorotan atau halaman detail.
- Gagal: `/graf.json` error → state gagal + tombol coba lagi. Simpul tanpa terjemahan `en` → tampil `id` + lencana.

Graf 3D (F-25) — posisi simpul. Bidang datar selalu hasil simulasi gaya-pegas; sumbu tegak mengikuti mode:
| Mode | Posisi tegak | Simpul yang tampil |
|---|---|---|
| `indeks` (bawaan) | sebanding `toe_index_inti` teori (0 di dasar, 1 di puncak); bidang penanda "ToE = 1,00" di puncak | hanya teori berkategori bukan `math` |
| `tahun` | sebanding `year_sort`; simpul tanpa tahun di lapisan terpisah di bawah, berlabel "tanpa tahun" | teori; eksperimen dan masalah terbuka lewat sakelar |
| `bebas` | hasil simulasi tiga dimensi | teori; eksperimen dan masalah terbuka lewat sakelar |
Mode dipilih lewat kontrol di halaman dan tersimpan di query `?sumbu=`. Tampilan: docs/26_UI_CONVENTIONS.md.

Beranda (F-25, Mode Pembaruan 2026-12-16) — bola graf. Semua simpul dan tepi `/graf.json` dari store; posisi hasil simulasi gaya-pegas tiga dimensi di klien dengan awal bertitik benih tetap (sama di setiap kunjungan): tiap rumpun, eksperimen, dan masalah terbuka mendapat pusat di permukaan bola, tepi menjadi pegas, lalu posisi dinormalkan ke dalam bola berjari-jari 1. Kartu sorotan bergilir: teori (inti dan kandidat), masalah terbuka (keparahan tertinggi dulu), tokoh (dari server, hanya yang punya teori), dan eksperimen (paling banyak tepi); tiap kartu bergaris ke simpulnya (tokoh → simpul teorinya). Angka tokoh, persamaan, sumber, dan klaim dihitung server (GraphService); selebihnya dihitung dari store. Gagal: `/graf.json` error → state gagal + coba lagi di tempat bola; pita pembuka tetap tampil, kartu sorotan dan pita statistik menunggu graf (angkanya sebagian besar dari graf).

## P2 — Kurasi (F-15, F-16, F-17, F-21)
```
[pengguna: form usulan]──┐
[admin: impor JSON]──pratinjau──konfirmasi──┤→ proposals(pending) → kurator: banding before/after
[admin: batch AI]──job antrean──validasi───┘        ├─ sahkan → tulis entitas + claims + revisions → cache graf dibuang
                                                    └─ tolak (catatan wajib)
```
1. Semua jalur masuk memakai validator payload yang sama (`ImportValidator`).
2. Sahkan: `review_status` klaim = `verified` hanya bila ada `source_id`; tanpa sumber → paling tinggi `unverified` (origin ai/user) atau `sourced` bila URL terjangkau. Rujukan usulan (`source_refs`) yang belum tercatat bisa dijadikan baris `sources` oleh peninjau dari layar tinjauan; URL yang sama tidak dicatat dua kali (Mode Pembaruan 2026-12-13).
3. Admin yang mengubah lewat panel admin: langsung terbit, klaim `origin=admin`, revisi tercatat; tanpa sumber tetap tidak bisa `verified`.
- Gagal: payload tidak valid → ditolak saat pratinjau dengan daftar galat per baris. Batch AI gagal (API error/timeout) → `intake_batches.status=failed` + pesan; tidak ada usulan parsial yang hilang (yang sudah masuk tetap pending).
- Gagal: pengusul = peninjau (non-admin) → ditolak 403.

## P3 — Analisis
| Alat | Masukan | Proses (deterministik, di server atau klien dari graf) | Keluaran | Kosong |
|---|---|---|---|---|
| Head to head (F-06) | — | Variabel yang dipakai teori pilar gr dan qm + catatan masing-masing; relasi `conflicts_with` lintas pilar; akar bersama = teori `shared` dengan keturunan di dua pilar; jembatan = teori dengan leluhur di dua pilar (leluhur/keturunan = induk/anak langsung lewat `inherits`, from = induk; keputusan pemilik 2026-12-06); zona tabrakan = masalah terbuka yang terkait teori dua pilar | Tabel aspek + tiga daftar + kartu skor (skor kandidat = Indeks ToE, tersedia sejak F-22) | Tabel aspek tidak kosong pada seed; tiap daftar punya pesan kosong sendiri |
| Konflik (F-12) | — | Semua relasi `conflicts_with` + irisan variabel non-umum kedua teori | Daftar konflik | "Belum ada konflik tercatat" |
| Peta rezim (F-10) | sumbu | Tumpuk `regimes` teori established/partial; gap = selang tanpa cakupan `tested` | Pita per teori + selang kosong | "Belum ada wilayah berlaku" |
| Kartu skor (F-13) | — | Kandidat × syarat dari `candidate_scores`; sel tanpa baris = tidak diketahui (bernilai 0) | Tabel perbandingan | "Belum ada kandidat" |
| Indeks ToE (F-22) | profil; himpunan | Lihat P5 | Skor + komponen G, U, R, P + daftar kerangka mandiri | Himpunan kosong → pesan; tidak pernah menampilkan angka tanpa komponennya |
| Pelacak jalur (F-14) | dua simpul / satu variabel | BFS pada graf relasi (arah diabaikan untuk pencarian, ditampilkan sesuai arah); variabel: subgraf teori pemakai | Rantai simpul+tepi tersorot | "Tidak ada jalur" |
| Tanya graf (F-18) | teks | LLM → intent terdaftar (JSON) → `GraphQueryService` → hasil | Jawaban singkat + simpul tersorot | "Pertanyaan tidak bisa dipetakan" (tanpa jawaban karangan) |

## P5 — Indeks ToE (F-22)
Rumah tunggal rumus. Nilai parameter hidup di `config/toe_index.php`; dihitung `ToeIndexService` (docs/08_ARCHITECTURE.md). Data: docs/07_DATA_MODEL.md.

```
I(S) = G · U · ( α·R + (1−α)·P )        0 ≤ I ≤ 1
```
S = himpunan teori yang dinilai, setelah anggota berkategori `math` dibuang. T = semua teori `established` berkategori bukan `math` di rumpun berbobot > 0.

| Komponen | Definisi |
|---|---|
| G (gerbang) | 0 bila ada anggota S ber-`evidence_status=refuted`; selain itu 1 |
| U (kesatuan) | k^(−β). k = jumlah anggota S yang tidak terjangkau dari anggota lain lewat rantai `limit_of` (kerangka mandiri). Satu teori: k = 1 |
| R (reproduksi) | Σ w_t·e_t / Σ w_t untuk t ∈ T. e_t = 1 bila t ∈ S; bila t terjangkau dari anggota S lewat rantai `limit_of`, e_t = bobot bukti R terkecil di sepanjang rantai (`relations.basis`; NULL = author_claim); selain itu 0. Ambil rantai dengan e_t terbesar. w_t = `branches.weight` ÷ jumlah teori T di rumpun itu |
| P (penyelesaian) | Σ w_i·c_i / Σ w_i untuk syarat i dengan bobot profil w_i > 0. c_i = maksimum, atas anggota S, dari `achievement` × bobot bukti P (`candidate_scores`); tanpa baris = 0. Bila tidak ada syarat berbobot, P = 0 |

Parameter bawaan:
| Parameter | Nilai |
|---|---|
| α | 0,5 |
| β | 0,5 |
| Bobot bukti R | author_claim 0,25 · independent 1 · experimental 1 |
| Bobot bukti P | author_claim 0,25 · independent 0,5 · experimental 1 |
| Profil `inti` | S01–S04 berbobot 1; S05–S13 berbobot 0. Jangkar: tidak diubah |
| Profil `ketat` [ASUMSI] | `inti` + S08–S12 berbobot 1 |
| Ambang kelengkapan [ASUMSI] | keterhubungan ≥ 0,9 dan cakupan rumpun ≥ 0,8 |
| Batas himpunan pilihan | 12 teori |

Sifat yang wajib dipenuhi implementasi (diuji, docs/13_TESTING.md): I = 1 hanya bila G = 1, k = 1, R = 1, P = 1 · syarat berbobot 0 tidak mengubah skor · bobot berlaku sama untuk semua kandidat · anggota baru yang tidak menyerap anggota lain tidak menaikkan U.

Tiga cara ukur:
| Cara | S | Tampil di |
|---|---|---|
| Satu teori | {teori} | kartu teori (profil `inti`); `/kandidat/{slug}` (rincian komponen) |
| Himpunan pilihan | teori pilihan pengguna, `?himpunan=slug,slug` | `/kandidat` |
| Fisika mapan (garis dasar) | T | `/kandidat` dan beranda head to head |

Kelengkapan kurasi (selalu tampil di samping garis dasar):
| Indikator | Hitungan |
|---|---|
| Cakupan rumpun | rumpun berbobot > 0 yang punya ≥ 1 teori T ÷ rumpun berbobot > 0 |
| Keterhubungan | teori T yang terserap lewat `limit_of` atau ber-`is_framework_root=true` ÷ |T| |
| Verifikasi | klaim `verified` ÷ semua klaim, locale `id` |
| Syarat tercatat | jumlah syarat aktif pada profil ÷ jumlah syarat |

Aturan tampil:
1. Angka indeks selalu bersama nama profil, tanggal hitung, keempat komponen, dan daftar k kerangka mandiri. Dua desimal.
2. Profil selain `inti` (`?profil=`): tampil dua angka berdampingan, `inti` dan profil pilihan.
3. Garis dasar di bawah ambang kelengkapan diberi tanda "kurasi belum cukup" dan tidak dipakai sebagai pembanding kandidat. Kerangka mandiri yang tidak ber-`is_framework_root` ditandai "belum dikurasi".
4. Tabel kepekaan di `/kandidat`: peringkat kandidat di bawah setiap profil.
5. Kandidat dinilai sendirian (S = {kandidat}), tidak digabung dengan garis dasar.

## P4 — Akun (F-19)
Daftar email → verifikasi email → masuk. Google: callback → cari `social_accounts` → jika email sudah ada, tautkan; jika baru, buat user terverifikasi. Gagal: email belum diverifikasi → tidak bisa mengusulkan.

## P6 — Akses mesin (F-23, F-24)
1. Klien (skrip, aplikasi, atau server MCP) memanggil `GET /api/v1/...`; kontrak: docs/08_ARCHITECTURE.md.
2. Pola pakai oleh asisten AI: daftar rumpun → daftar ringkas teori satu rumpun → asisten memilih yang relevan → ambil detail, relasi, masalah terbuka → asisten menyusun jawaban dengan menyebut status tinjauan dan sumber.
3. UNIFISIKA tidak menilai relevansi dan tidak menulis prosa; penilaian relevansi dilakukan klien.
- Gagal: slug tak dikenal → 404 amplop JSON; melewati batas laju → 429; parameter tidak valid → 422.
