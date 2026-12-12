# 10 — DEV_ENV

## Prasyarat
PHP ≥ 8.4.1 (ekstensi: pdo_mysql, mbstring, intl, gd, zip), Composer, Node ≥ 20, MySQL 8. Versi: docs/09_STACK.md.

## Setup lokal
1. `composer install` · `npm install`
2. Salin `.env.example` → `.env`, isi variabel di bawah, `php artisan key:generate`
3. Buat database kosong utf8mb4, lalu jalankan urutan "Setup awal" di docs/11_COMMANDS.md.

## Variabel `.env` (nama saja)
`APP_URL` · `APP_LOCALE` (id) · `APP_FALLBACK_LOCALE` (id) · `DB_*` · `QUEUE_CONNECTION` (database) · `CACHE_STORE` (database atau file) · `MAIL_*` · `GOOGLE_CLIENT_ID` · `GOOGLE_CLIENT_SECRET` · `GOOGLE_REDIRECT_URI` · `LLM_DRIVER` (anthropic) · `LLM_API_KEY` · `LLM_MODEL` · `LLM_TIMEOUT` · `UNIFISIKA_ADMIN_EMAIL` · `UNIFISIKA_ADMIN_PASSWORD` (dipakai seeder admin pertama) · `UNIFISIKA_DATA_LICENSE` (teks lisensi data untuk `meta.license`). Paket `mcp/`: `UNIFISIKA_API_URL` · `MCP_HTTP_HOST` · `MCP_HTTP_PORT` · `MCP_ALLOWED_HOSTS` (tiga terakhir hanya untuk transport HTTP).

## Produksi
Ubuntu LTS + Nginx + PHP 8.4-FPM + MySQL 8 + satu proses `queue:work` (systemd/supervisor) + satu proses Node `unifisika-mcp` (systemd; server MCP HTTP di balik lokasi nginx `/mcp`, docs/08). Penyimpanan media: disk `public` lokal. Domain: `unifisika.hsskab.id` (`APP_URL=https://unifisika.hsskab.id`); VPS: IDCloudHost, web-root `/var/www/unifisika` (docs/02).
