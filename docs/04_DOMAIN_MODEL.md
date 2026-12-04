# 04 — DOMAIN_MODEL

## Glosarium
| Istilah | Makna |
|---|---|
| Simpul | Satuan graf yang tampil di view: teori, eksperimen, atau masalah terbuka |
| Teori | Teori, konsep, atau alat matematika; baris `theories` |
| Rumpun (branch) | Satu dari 13 cabang fisika |
| Pilar | Lajur head to head: `gr` (RU), `qm` (MK), `shared` (akar bersama dan titik temu) |
| Kategori | Jenis teori untuk warna simpul: math, classical, old_quantum, core, extension |
| Relasi | Tepi berarah teori→teori bertipe: inherits, math_prerequisite, challenges, limit_of, unifies, conflicts_with |
| limit_of | `from` memuat `to` sebagai limit atau `to` dapat diturunkan dari `from` (termasuk teori efektif/emergen); dasar komponen R dan U Indeks ToE |
| Status bukti | established (mapan), partial (teruji sebagian), speculative, refuted (terbantah) |
| Kandidat | Teori berstatus speculative dengan `is_candidate=true`, dinilai di kartu skor |
| Syarat (criterion) | Butir yang harus dijawab sebuah ToE (S01–S13); lapis 2 = masalah yang harus dijawab, lapis 3 = syarat yang diperdebatkan |
| Tingkat bukti (basis) | author_claim (klaim penulis), independent (dikonfirmasi pihak lain secara teoretis), experimental (dikonfirmasi eksperimen) |
| Profil syarat | Set bobot bernama untuk tiap syarat; `inti` = jangkar tetap; bobot 0 = syarat tidak dipakai |
| Indeks ToE | Skor 0–1 capaian sebuah himpunan teori menuju ToE; 1 hanya bila semua syarat berbobot terpenuhi penuh oleh satu kerangka |
| Kerangka mandiri | Anggota himpunan yang tidak terserap anggota lain lewat `limit_of`; jumlahnya = k |
| Fisika mapan (garis dasar) | Himpunan semua teori established berkategori bukan math; skornya menjadi pembanding kandidat |
| Kelengkapan kurasi | Empat indikator yang menyatakan seberapa layak garis dasar dipercaya |
| Variabel | Besaran atau konstanta dengan identitas unik (slug), bukan huruf; S-aksi ≠ S-entropi |
| Variabel umum | `is_generic=true` (t, x, m, …): tidak dipakai untuk menebak hubungan tersembunyi |
| Wilayah berlaku (regime) | Rentang log10 pada satu sumbu skala tempat teori teruji atau diekstrapolasi |
| Masalah terbuka | Persoalan yang belum terpecahkan, terkait satu atau lebih teori |
| Klaim (claim) | Catatan asal-usul satu isian: origin, sumber, keyakinan, status tinjauan, per locale |
| Origin | Lapis asal isian: ai, web, admin, user |
| Status tinjauan | unverified → sourced → verified |
| Usulan (proposal) | Perubahan yang menunggu tinjauan; berasal dari pengguna, batch AI, atau impor JSON |
| Batch | Satu kali proses masuk massal (`intake_batches`): type ai atau json |
| Revisi | Rekaman before/after setiap perubahan yang terbit |
| Intent kueri | Bentuk kueri graf terdaftar; dipakai tanya graf dan API baca |
| API baca v1 | Antarmuka mesin hanya-baca di `/api/v1` |
| Alat MCP | Fungsi yang bisa dipanggil asisten AI lewat server MCP; tiap alat = satu titik API |

## Entitas konseptual
- Teori berada di satu rumpun, punya banyak persamaan, variabel (dengan catatan peran), tokoh (dengan peran), wilayah berlaku.
- Teori ↔ teori lewat relasi bertipe. Eksperimen ↔ teori lewat hasil (tests, refutes, motivates, enabled_by). Masalah terbuka ↔ teori (involves, addresses).
- Teori × syarat → capaian bersumber dengan tingkat bukti (kartu skor; masukan komponen P).
- Setiap isian entitas mana pun ↔ klaim; setiap perubahan ↔ revisi; setiap perubahan non-admin lewat usulan.

Skema fisik: docs/07_DATA_MODEL.md.
