# 18 — REPAIR_RULES

1. Reproduksi dengan tes yang gagal (docs/13_TESTING.md) sebelum mengubah kode.
2. Cari akar masalah; periksa daftar jebakan docs/16_DEBUGGING_GUIDE.md lebih dulu.
3. Perbaikan minimal pada akar masalah; tes regresi ikut di-commit.
4. Jalankan seluruh tes.

Larangan:
- Perbaikan tidak melebihi bug: tanpa refactor luas, tanpa fitur ikutan, tanpa mengubah skema kecuali bug-nya di skema (maka ikuti docs/22_CHANGE_POLICY.md).
- Tidak mengubah data produksi untuk "menambal" gejala; perbaikan data lewat usulan atau panel admin agar tercatat di `revisions`.
- Tidak melonggarkan aturan integritas docs/07_DATA_MODEL.md atau tes untuk membuat bug "hilang".
- Dokumen ≠ kode: berhenti, laporkan selisih, minta keputusan.
