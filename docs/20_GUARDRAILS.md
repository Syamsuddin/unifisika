# 20 — GUARDRAILS

JANGAN:
1. Menambah menu, halaman, rute, atau tabel di luar Peta Rancangan (`docs/_MANIFEST.json` → `blueprint_map`) tanpa persetujuan pemilik lewat Mode Pembaruan.
2. Menulis entitas graf tanpa `claims` dan `revisions` (selalu lewat Service).
3. Mengizinkan `review_status='verified'` tanpa sumber, dengan cara apa pun.
4. Menyembunyikan atau menghapus tanda `unverified` di antarmuka.
5. Membiarkan LLM menghasilkan SQL, menulis langsung ke entitas, atau menjawab bebas di tanya graf.
6. Mengarang isi fisika (tahun, nama, angka, rumus) di seeder, tes, atau teks contoh; pakai seed yang ada atau factory berlabel jelas.
7. Menaruh rahasia di kode, log, atau repo.
8. Menonaktifkan validasi, otorisasi, verifikasi email, atau rate limit.
9. Menambah dependensi tanpa lewat docs/22_CHANGE_POLICY.md; memakai teknologi terlarang docs/09_STACK.md.
10. Menulis nilai warna/ukuran/font di luar `resources/css/tokens.css` (docs/26_UI_CONVENTIONS.md).
11. Mengunggah media tanpa `license`, `attribution`, `source_url`; memakai foto dari sumber tak berlisensi bebas.
12. Menghijaukan tes dengan menghapus atau melonggarkannya.
13. Mengubah profil `inti`, rumus, atau bobot bukti Indeks ToE tanpa gerbang docs/22_CHANGE_POLICY.md; memberi bobot per kandidat; menulis bobot di luar `config/toe_index.php`.
14. Menampilkan angka Indeks ToE tanpa profil, komponen, dan daftar kerangka mandiri; memakai garis dasar bertanda "kurasi belum cukup" sebagai pembanding.
15. Menambah titik tulis, kunci, atau data pengguna ke API v1; menghilangkan `review_status` atau `sources` dari respons.
16. Membuat alat MCP yang menulis, meringkas, atau menyusun ulang isi; alat hanya meneruskan JSON API. Satu-satunya pengecualian adalah bentuk hasil `search` dan `fetch` untuk ChatGPT (docs/08 §Server MCP, keputusan pemilik 2026-12-17): nilai disalin tanpa diubah dan `fetch.text` berisi badan API apa adanya.

Keamanan rinci: docs/21_SECURITY_RULES.md. Operasi irreversibel: docs/22_CHANGE_POLICY.md.
