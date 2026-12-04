# 16 — DEBUGGING_GUIDE

Log: docs/15_OBSERVABILITY.md. Perintah: docs/11_COMMANDS.md. Pola error: docs/14_ERROR_HANDLING.md.

| Gejala | Periksa |
|---|---|
| View kosong / data lama | Cache graf belum dibuang → `unifisika:graph-flush`; pastikan tulis lewat Service (observer terpasang) |
| Teks tampil kosong di `en` | Kunci `en` kosong itu sah; pastikan akses lewat `t()` bukan `->name['en']` |
| Batch AI diam di `queued` | Worker antrean tidak jalan |
| Usulan tidak bisa disahkan `verified` | Tidak ada `source_id` — itu aturan, bukan bug |
| Login Google gagal | `GOOGLE_REDIRECT_URI` tidak sama dengan konsol Google |
| Rumus tidak tampil | `equations.latex` tidak valid KaTeX; periksa konsol |

## Jebakan proyek
1. **Simpul graf berasal dari tiga tabel** (`theories`, `experiments`, `open_problems`). Id simpul di `/graf.json` berprefiks: `t:`, `e:`, `p:`. Jangan mengasumsikan id tabel unik lintas jenis.
2. **`relations` hanya teori→teori.** Tepi yang menyentuh eksperimen ada di `experiment_theory`; masalah terbuka di `problem_theory`.
3. **Dua tepi seed dilewati** karena tidak punya tabel: `laser→ligo` (eksperimen→eksperimen) dan `open→qg` (masalah→masalah); tercatat di `skipped_edges` berkas seed. Jangan menambah tabel untuknya tanpa Mode Pembaruan.
4. **Pemakaian variabel pada eksperimen/masalah di seed (69 baris, `node_kind≠theory`) tidak diimpor**; `theory_variable` hanya untuk teori.
5. **Simbol bukan identitas.** `variables.symbol` boleh kembar (S aksi vs S entropi); selalu gabung lewat `slug`/id.
6. **Seed: semua `evidence_status='established'` dan teks `en` kosong, `people` belum dipecah** (kolom `who` masih teks gabungan). Pemecahan tokoh adalah pekerjaan kurasi, bukan asumsi kode.
7. **`year_sort` NULL** pada simpul bertahun "terbuka": garis waktu menaruhnya di lajur "tanpa tahun", bukan di tahun 0.
8. **`limit_of` berarah terbalik dari intuisi:** `from` = teori baru, `to` = teori lama yang muncul sebagai limit.
9. **Garis dasar Indeks ToE tidak bermakna pada seed.** Dari 99 relasi seed hanya 2 bertipe `limit_of`, tidak ada `is_framework_root`, tidak ada `candidate_scores`: k membengkak (puluhan kerangka mandiri) dan skor fisika mapan jatuh. Itu keadaan kurasi, bukan bug; tanda "kurasi belum cukup" harus muncul. Jangan "memperbaiki" dengan mengarang relasi.
10. **Bobot syarat bukan kolom database.** Profil ada di `config/toe_index.php`; `criteria` hanya menyimpan daftar syarat.
11. **Rute `/api/v1` bukan rute Inertia.** Tanpa sesi dan tanpa redirect; galat selalu JSON. Jangan memakai middleware situs di sana.
12. **Rumpun kosmologi hampir kosong pada seed** (satu teori, satu eksperimen). API mengembalikan apa adanya; daftar pendek bukan bug.
13. **Graf 3D mode `indeks` pada seed tampak menumpuk di dasar.** Hampir tidak ada relasi `limit_of` dan belum ada skor syarat, sehingga `toe_index_inti` hampir semua teori kecil. Itu keadaan kurasi, bukan bug tata letak.
14. **Pustaka 3D tidak boleh masuk bundel utama.** Impor `3d-force-graph` hanya lewat impor dinamis di `views/graph3d.js`; instance wajib dibuang saat halaman ditinggalkan agar konteks WebGL tidak bocor.
