# 15 — OBSERVABILITY

- Kanal log: `stack` → berkas harian `storage/logs/laravel-YYYY-MM-DD.log`, simpan 14 hari.
- Wajib dilog (level info, JSON konteks): sahkan/tolak usulan (`proposal_id`, `reviewer_id`), mulai/selesai/gagal batch (`batch_id`, `type`, `stats`), impor konfirmasi, ubah peran, kembalikan revisi, panggilan LLM (`driver`, `model`, durasi, token bila tersedia; tanpa isi prompt lengkap).
- Dilarang dilog: sandi, token OAuth, `LLM_API_KEY`, email pengguna dalam teks bebas.
- Jejak data: `revisions` adalah audit trail perubahan isi; log bukan penggantinya.
- Metrik dasbor admin (dihitung dari DB, bukan log): jumlah simpul per rumpun, persentase klaim per `review_status` per locale, jumlah `proposals` pending, batch terakhir, empat indikator kelengkapan kurasi Indeks ToE (docs/06_BUSINESS_PROCESS.md).
- [TERBUKA] Monitoring eksternal dan alert pasca-MVP.
