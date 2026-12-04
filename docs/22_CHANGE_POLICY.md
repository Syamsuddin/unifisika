# 22 — CHANGE_POLICY

## Git
- Cabang per fitur/slice: `feat/F-nn-<ringkas>`, `fix/<ringkas>`. Dilarang commit langsung ke `main`.
- Merge ke `main` hanya oleh pemilik (Pak Syams) setelah tes hijau dan kriteria terima slice terpenuhi.
- Satu slice = satu PR; pesan commit menyebut kode fitur.

## Operasi irreversibel — wajib konfirmasi manusia sebelum dijalankan
| Operasi | Gerbang |
|---|---|
| Migrasi yang menghapus/mengubah tipe kolom atau tabel | Tampilkan SQL/diff + rencana rollback; backup dulu |
| `forceDelete` entitas; hapus media | Sebut jumlah baris terdampak |
| `unifisika:seed-import` pada DB tidak kosong | Dilarang; perintah harus menolak |
| Konfirmasi impor JSON | Hanya membuat usulan; tetap tampilkan jumlah per jenis sebelum konfirmasi |
| Kembalikan revisi | Dialog konfirmasi + tercatat sebagai revisi baru |
| Ubah peran menjadi admin | Dialog konfirmasi |
| Rilis / deploy | Ikuti docs/25_RELEASE_CHECKLIST.md |
| Perubahan docs/21 atau middleware auth/role | Tinjauan pemilik |
| Mengubah rumus, bobot bukti, atau profil `inti` Indeks ToE | Persetujuan pemilik; catat tanggal versi di `config/toe_index.php` karena skor lama tidak lagi sebanding |
| Perubahan tak-kompatibel pada API v1 (hapus/ganti nama field, ubah makna) | Dilarang di v1; buat `/api/v2`. Penambahan field boleh |
| Merilis API publik sebelum lisensi data diputuskan | Dilarang; `UNIFISIKA_DATA_LICENSE` wajib terisi |

## Perubahan blueprint
- Fakta berubah → ubah dokumen pemilik + `docs/_MANIFEST.json`, regenerasi perujuk (`referenced_by`), jalankan validasi blueprint (docs/11_COMMANDS.md).
- Menambah menu/halaman/rute/tabel → perbarui `blueprint_map` dulu, tunjukkan anggaran sebelum→sesudah, minta persetujuan.
- Dependensi baru → sebut alasan, alternatif tanpa dependensi, dan ukuran; minta persetujuan.

## Rollback
Kode: revert PR. Skema: `migrate:rollback` hanya untuk migrasi non-destruktif; destruktif → pulihkan dari backup. Data isi: kembalikan lewat `revisions`.
