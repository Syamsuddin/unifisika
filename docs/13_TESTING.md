# 13 — TESTING

Perintah: docs/11_COMMANDS.md. Alat: Pest. Database tes: MySQL terpisah atau SQLite in-memory bila kompatibel dengan JSON; `LLM_DRIVER=fake` pada tes.

| Jenis | Cakupan wajib |
|---|---|
| Feature — akses | Tiap baris matriks docs/05: peran yang ✗ mendapat 403/redirect pada rute terkait (dataset per peran × kelompok rute) |
| Feature — kurasi | sahkan menulis entitas + claim + revision; tanpa sumber tidak bisa `verified`; pengusul ≠ peninjau; tolak wajib catatan |
| Feature — impor | pratinjau melaporkan galat per baris; konfirmasi hanya membuat `proposals`; seed-import memuat 62 teori, 23 eksperimen, 2 masalah, 80 variabel |
| Feature — auth | daftar, verifikasi, masuk, reset, Google callback (Socialite di-mock) |
| Feature — graf | `/graf.json` memuat semua simpul dan tepi; cache dibuang setelah tulis; locale `en` jatuh ke `id` |
| Feature — API v1 | tiap titik: bentuk `data` dan `meta` sesuai docs/08; `review_status` dan `url` selalu ada; detail memuat `claims` dan `sources`; `bahasa=en` jatuh ke `id` dengan `fallback`; slug salah → 404 amplop JSON; parameter salah → 422; melewati batas → 429; metode selain GET → 405; tidak ada data pengguna di respons mana pun |
| MCP (`mcp/`) | tiap alat memanggil titik yang benar dan mengembalikan JSON API tanpa perubahan (API dipalsukan); galat API menjadi galat alat; transport HTTP: alat yang sama, hanya `/mcp`, `Host` di luar daftar 403, badan > 256 KB 413, tanpa sesi dan cookie; `search`/`fetch` ChatGPT: bentuk `{results:[{id,title,url}]}` dan `{id,title,text,url,metadata}`, `fetch.text` = badan API byte demi byte, cadangan per kata terbatas tiga |
| Unit — GraphService | BFS jalur: ada, tidak ada, simpul sama; jalur variabel |
| Unit — AnalysisService | head to head (akar bersama, jembatan, zona tabrakan), konflik, gap rezim, tabel skor |
| Unit — ToeIndexService | fixture ToE lengkap → tepat 1,00; anggota refuted → 0; dua kerangka → faktor 1/√2; syarat berbobot 0 tidak mengubah skor; mengaktifkan syarat lapis 3 yang tak terpenuhi menurunkan skor; capaian author_claim dihitung 0,25; rantai `limit_of` memakai bukti terkecil; garis dasar: R = 1 dan tanda "kurasi belum cukup" di bawah ambang; kepekaan: peringkat per profil |
| Unit — ImportValidator | setiap aturan integritas docs/07 |
| Unit — GraphQueryService | setiap intent; intent tak dikenal → `unknown` |
| Unit — Translatable | kunci `id` wajib; kunci asing ditolak |

Tidak dites otomatis di MVP: tampilan piksel view, termasuk graf 3D (nilai `toe_index_inti` yang dipakainya tetap diuji lewat ToeIndexService dan GraphTest). Verifikasi UI manual per kriteria docs/23_ACCEPTANCE_CRITERIA.md.
Dilarang: menghijaukan tes dengan menghapus atau melonggarkan asersi.
