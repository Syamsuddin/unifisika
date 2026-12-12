# 23 arsip — F-10 status tinjauan per rezim

Mode Pembaruan, diminta pemilik 2026-12-12. Kriteria terpenuhi: 2026-12-12 · cabang `feat/F-10-rezim-jalur-masuk` (commit kedua, merge oleh pemilik) · penegakan pindah ke test suite.

Latar: pada slice sebelumnya (`23-F-10-jalur-masuk.md`) rezim tidak punya klaim sendiri, sehingga mengesahkan draf rezim mengganti status tinjauan teorinya. Sekarang tiap rezim punya klaim seluruh baris sendiri (`claims.subject_type='regime'`), mengikuti pola `candidate_score`.

## Kriteria (saat terpenuhi)
- [x] Tiap rezim punya klaim seluruh baris sendiri; `verified` wajib bersumber; rezim tanpa klaim dibaca `unverified` (`Regime::reviewStatus()`; RegimeGapTest "membawa status tinjauan tiap rezim…"; AdminCrudTest "menolak rezim terverifikasi tanpa sumber…")
- [x] Sahkan usulan rezim (impor/batch AI) menulis klaim rezim ber-origin asal usulan dan tidak mengubah klaim teorinya; revisi teori merujuk usulan (ImportTest "mengesahkan rezim baru…", "…dengan sumber, klaim rezim terverifikasi"; AiBatchTest "usulan rezim batch AI yang disahkan menulis rezim dengan klaimnya sendiri…")
- [x] Form teori admin: status tinjauan dan sumber per baris rezim; rezim yang tidak berubah mempertahankan klaimnya; rezim yang dihapus ikut dihapus klaimnya (AdminCrudTest "status tinjauan per rezim di form admin": 5 tes, termasuk id rezim milik teori lain dan id saat membuat teori baru ditolak)
- [x] Kembalikan revisi teori memulihkan rezim beserta id dan klaimnya (ClaimTest "mengembalikan revisi teori memulihkan rezim beserta id dan klaim masing-masing")
- [x] Peta rezim dan API `/api/v1/teori/{slug}` menampilkan `review_status` tiap rezim; lencana tampil untuk status selain `verified`, sama dengan lencana teori (RegimeGapTest, ApiV1Test)
- Verifikasi: suite penuh 635/635; `vendor/bin/pint --test`, `npm run lint`, `npm run build`, `validate.sh` lulus; uji mutasi 6/6 tertangkap (sahkan menulis klaim teori, klaim rezim selalu ditimpa, klaim rezim terbuang tertinggal, kembalikan revisi tanpa klaim rezim, status rezim di peta, id rezim milik teori lain). Belum diperiksa di peramban.

## Tafsiran yang dipakai (bukan keputusan pemilik; ubah lewat Mode Pembaruan bila perlu)
- Riwayat rezim tetap dicatat sebagai revisi teorinya (snapshot teori kini memuat `id` dan `claim` tiap rezim), bukan revisi bersubjek `regime`; "kembalikan revisi" memulihkan rezim dengan id dan klaim semula. Snapshot lama tanpa klaim rezim memulihkan rezim tanpa klaim (dibaca `unverified`).
- Form admin menulis ulang klaim rezim (origin=admin, peninjau = admin) bila isi rezim, status, atau sumbernya berubah; rezim yang dikirim tanpa perubahan mempertahankan klaim dan asalnya (mis. origin=ai dari batch).
- `review_status` teori di API dan graf tetap dihitung dari klaim teori saja; klaim rezim tidak ikut menurunkannya.
- Kartu teori (TheoryCard) menampilkan "belum ada wilayah berlaku" tetap untuk bagian rezim. Diperbaiki 2026-12-12 (lihat bagian di bawah).

## Perbaikan lanjutan 2026-12-12: rezim di kartu teori
docs/26 (kartu teori bagian 6 "Bukti: eksperimen, wilayah berlaku") sudah meminta rezim tampil, tetapi kartu selalu menulis teks kosong. `/teori/{slug}` (`GraphService::theoryDetail`) kini membawa `regimes[]` `{id, axis, min_exp, max_exp, tested, fuzzy, note, untranslated, review_status}`, diurut menurut sumbu docs/07 lalu batas bawah; kartu menampilkannya dengan empat state, lencana teruji/ekstrapolasi, lencana status tinjauan bila belum terverifikasi, dan tautan ke `/rezim?sumbu=` (modal ditutup saat tautan diklik). Tes: GraphTest "detail teori membawa wilayah berlaku…"; suite penuh hijau. Belum diperiksa di peramban.
