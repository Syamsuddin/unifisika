# 14 — ERROR_HANDLING

| Kelas | Contoh | Ke pengguna | Ke log |
|---|---|---|---|
| Validasi | Form tidak valid, payload impor salah | Pesan per field / per baris, locale aktif | tidak |
| Otorisasi | Peran tidak cukup | 403 halaman ramah; belum login → redirect `/masuk` | level info |
| Tidak ditemukan | Slug salah | 404 halaman ramah | tidak |
| Aturan domain | verified tanpa sumber; pengusul = peninjau | 422 dengan pesan aturan | level notice |
| Integrasi | API LLM gagal/timeout, Google gagal | Tanya graf: "Layanan sedang tidak tersedia"; batch: status `failed` + pesan ringkas di halaman batch | level error + konteks (batch_id, driver, kode) |
| Tak terduga | Exception lain | 500 halaman ramah tanpa detail | level error + stack trace |

Aturan:
- Stack trace, SQL, dan isi respons LLM mentah tidak pernah tampil ke pengguna.
- Tanya graf tidak boleh mengarang: intent `unknown` atau hasil kosong → pesan kosong baku.
- Rute `/api/v1`: semua galat berupa amplop JSON `{"error":{"code","message"}}` dengan status HTTP yang sesuai (404, 405, 422, 429, 500); tidak pernah halaman HTML atau redirect.
- Job gagal tidak diulang otomatis (`--tries=1`); admin menjalankan ulang batch.
- Klien: setiap pengambilan data punya state gagal dengan aksi coba lagi (docs/26_UI_CONVENTIONS.md).
