# Ekspor isi graf UNIFISIKA (2026-12-16)

Salinan publik isi basis data produksi pada 2026-12-16 pukul 14:04 UTC, dibuat dengan
`php artisan unifisika:export` (docs/11) di server pada commit `bba4128`. Lisensi isi: MIT (keputusan pemilik
2026-12-11). Format `unifisika.import.v1` (docs/07); lolos `ImportValidator` (dijaga
`tests/Feature/ExportFileTest.php`). SHA-256 berkas: `cc8ddefcf7f6bc461e82ac491795451546d53904136b8422b7965e3136559499`.

| Tabel | Baris |
|---|---|
| theories | 503 (teori ter-soft-delete tidak ikut) |
| experiments | 50 |
| open_problems | 22 |
| variables | 94 |
| people | 17 (baru sejak ekspor 2026-12-12; tanpa foto dan tanpa tautan ke teori) |
| relations | 574 |
| experiment_theory | 52 |
| problem_theory | 41 |
| theory_variables | 267 |
| regimes | 121 |

## Yang tidak ikut
- **Status tinjauan, origin, dan sumber klaim.** Format ini tidak membawa `claims` dan `sources`. Diimpor ke basis data
  kosong lewat `unifisika:seed-import`, semua isinya menjadi `origin=ai`, `unverified`.
- Foto tokoh (berkas dan metadata lisensi ada di `database/seed/tokoh-2026-12/foto.json`), tautan tokoh ke teori,
  persamaan, kartu skor, pengguna, usulan, dan riwayat revisi.

## Status tinjauan tokoh di produksi saat ekspor (catatan, bukan data impor)
Status dinaikkan oleh akun Admin pada 2026-12-16 (sourced 13:56, verified 14:00 UTC) atas keputusan pemilik. Satu
sumber per tokoh (klaim seluruh baris); sumber lain tiap tokoh tercatat di `database/seed/tokoh-2026-12/` (kunci
`source_url` dan `source_urls_extra`, serta README paket itu).

| Tokoh | Status | Sumber (id di tabel `sources`) |
|---|---|---|
| Alessandro Bisio | verified | #482 Quantum Networks: general theory and applications — https://arxiv.org/abs/1601.04864 |
| David Meyer | verified | #493 The dimension of causal sets (tesis Ph.D., MIT) — https://dspace.mit.edu/handle/1721.1/14328 |
| Fotini Markopoulou | verified | #484 Wikipedia (en) — https://en.wikipedia.org/wiki/Fotini_Markopoulou-Kalamara |
| Giacomo Mauro D'Ariano | verified | #480 Wikipedia (en) — https://en.wikipedia.org/wiki/Giacomo_Mauro_D'Ariano |
| Jan Ambjørn | verified | #489 Wikipedia (en) — https://en.wikipedia.org/wiki/Jan_Ambj%C3%B8rn |
| Jerzy Jurkiewicz | verified | #490 Wikipedia (pl) — https://pl.wikipedia.org/wiki/Jerzy_Jurkiewicz |
| Jonathan Gorard | verified | #488 Wolfram Physics Project — https://www.wolframphysics.org/pages/people/jonathan-gorard/ |
| Joohan Lee | verified | #390 Space-Time as a Causal Set — https://doi.org/10.1103/PhysRevLett.59.521 |
| Lee Smolin | verified | #485 Wikipedia (en) — https://en.wikipedia.org/wiki/Lee_Smolin |
| Luca Bombelli | verified | #492 University of Mississippi (profil dosen) — https://olemiss.edu/profiles/bombelli.php |
| Paolo Perinotti | verified | #481 QUit, Università di Pavia — https://qubit.it/people/perinotti/ |
| Rafael Sorkin | verified | #494 Wikipedia (en) — https://en.wikipedia.org/wiki/Rafael_Sorkin |
| Renate Loll | verified | #491 Wikipedia (en) — https://en.wikipedia.org/wiki/Renate_Loll |
| Simone Severini | verified | #486 Wikipedia (en) — https://en.wikipedia.org/wiki/Simone_Severini |
| Stephen Wolfram | verified | #487 Wikipedia (en) — https://en.wikipedia.org/wiki/Stephen_Wolfram |
| Syamsuddin | sourced | #495 Blog Syamsuddin Ideris (biodata dari pemilik) — https://syamsuddin-ideris.blogspot.com |
| Tomasz Konopka | verified | #483 INSPIRE-HEP (profil penulis) — https://inspirehep.net/authors/1023862 |

Pada tujuh tokoh (Severini, Ambjørn, Sorkin, Perinotti, Bisio, Joohan Lee, Meyer) sebagian isi profil berasal dari
sumber lain selain sumber tertaut di atas; rinciannya di README `database/seed/tokoh-2026-12/`.

## Pemakaian
- Data terbuka untuk dibaca atau diolah pihak lain.
- Pindah server **bukan** lewat berkas ini: pakai dump MySQL (docs/11 "Backup DB") agar status tinjauan, sumber, dan
  riwayat ikut. Dump tidak boleh masuk repo karena memuat data pengguna (docs/21).
