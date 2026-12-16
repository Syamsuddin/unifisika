# 25 — RELEASE_CHECKLIST

Jalankan berurutan; berhenti pada langkah pertama yang gagal. Perintah: docs/11_COMMANDS.md. Kebijakan: docs/22_CHANGE_POLICY.md.

| # | Langkah | Lulus bila |
|---|---|---|
| 1 | Tes semua di cabang rilis | keluar 0 |
| 2 | Validasi blueprint | tanpa `[FAIL]` |
| 3 | Backup DB produksi | berkas dump ada dan ukurannya > 0 |
| 4 | Tarik kode, `composer install --no-dev`, build aset, `npm --prefix mcp ci --omit=dev` | tanpa galat |
| 5 | Migrasi ⚠️ (`--force`) | tanpa galat; tidak ada migrasi destruktif tanpa persetujuan |
| 6 | `config:cache`, `route:cache`, buang cache graf, restart worker antrean, restart `unifisika-mcp` | tanpa galat |
| 7 | Smoke test | `/` 200 · `/graf.json` 200 dan JSON valid · `/api/v1/rumpun` 200 dengan `meta.license` terisi · `/peta` tampil · masuk admin berhasil · buka satu kartu teori · ganti bahasa · `POST /mcp` `tools/list` menjawab sepuluh alat (delapan alat API + `search`, `fetch`) |
| 8 | Pantau log 15 menit | tanpa level error baru |

Rollback: kembalikan rilis kode sebelumnya; bila langkah 5 sudah jalan dan bermasalah, pulihkan dump langkah 3.
