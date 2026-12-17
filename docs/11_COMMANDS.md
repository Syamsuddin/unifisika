# 11 — COMMANDS

| Tujuan | Perintah |
|---|---|
| Setup awal (berurutan) | `php artisan migrate` → `php artisan db:seed` → `php artisan unifisika:seed-import database/seed/peta-awal.json` → `php artisan storage:link` |
| Jalankan lokal | `php artisan serve` + `npm run dev` |
| Worker antrean | `php artisan queue:work --tries=1` |
| Tes (semua) | `php artisan test` |
| Tes satu fitur | `php artisan test --filter=<NamaTes>` |
| Migrasi ⚠️ | `php artisan migrate` (produksi: `--force`, setelah backup) |
| Rollback migrasi ⚠️ | `php artisan migrate:rollback --step=1` |
| Build aset | `npm run build` |
| Format + lint | `vendor/bin/pint` · `npm run lint` |
| Buang cache graf | `php artisan unifisika:graph-flush` |
| Ekspor data | `php artisan unifisika:export storage/app/export.json` |
| Pasang gambar teori dari paket | `php artisan unifisika:theory-images database/seed/gambar-teori-2026-12 [--dry-run] [--timpa] [--admin=email]` (tanpa `--timpa` tidak menimpa teori yang sudah bergambar; `--timpa` hanya mengganti gambar yang berasal dari paket: infografis UNIFISIKA atau URL sumber sama, berkas identik dilewati, gambar pilihan admin tidak disentuh) |
| Backup DB | `mysqldump --single-transaction $DB_DATABASE > backup-$(date +%F).sql` |
| Cek API | `curl -s $APP_URL/api/v1/rumpun` |
| Server MCP: pasang, tes, jalankan | `npm --prefix mcp install` · `npm --prefix mcp test` · `npm --prefix mcp start` (stdio) · `npm --prefix mcp run start:http` (HTTP di `/mcp`) |
| Validasi blueprint | `bash scripts/validate.sh` |

`unifisika:seed-import` hanya untuk isi awal pada database kosong: menulis langsung dengan klaim `origin=ai`, `review_status=unverified`. Impor selanjutnya wajib lewat antrean tinjauan (F-16).
