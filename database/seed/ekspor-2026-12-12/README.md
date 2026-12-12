# Ekspor isi graf UNIFISIKA (2026-12-12)

Salinan publik isi basis data pada 2026-12-12, dibuat dengan `php artisan unifisika:export` (docs/11). Lisensi isi:
MIT (keputusan pemilik 2026-12-11). Format `unifisika.import.v1` (docs/07); lolos `ImportValidator` (dijaga
`tests/Feature/ExportFileTest.php`).

| Tabel | Baris |
|---|---|
| theories | 425 (teori ter-soft-delete tidak ikut) |
| experiments | 23 |
| open_problems | 2 |
| variables | 80 |
| relations | 503 |
| experiment_theory | 31 |
| problem_theory | 4 |
| theory_variables | 243 |
| regimes | 117 |

## Yang tidak ikut
- **Status tinjauan, origin, dan sumber klaim.** Berkas ini tidak membawa `claims`: diimpor ke basis data kosong lewat
  `unifisika:seed-import`, semua isinya menjadi `origin=ai`, `unverified`. Di basis data asal, banyak teori sudah
  `sourced`/`verified`, sementara ke-117 rezim seluruhnya draf AI berstatus `unverified` yang belum dibaca manusia.
- Tokoh, sumber, persamaan, kartu skor, pengguna, usulan, dan riwayat revisi (belum didukung format ini atau bukan isi
  publik).

## Pemakaian
- Data terbuka untuk dibaca atau diolah pihak lain.
- Pindah server **bukan** lewat berkas ini: pakai dump MySQL (docs/11 "Backup DB") agar status tinjauan, sumber, dan
  riwayat ikut. Dump tidak boleh masuk repo karena memuat data pengguna (docs/21).
