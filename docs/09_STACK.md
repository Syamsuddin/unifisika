# 09 — STACK

| Lapisan | Teknologi | Versi |
|---|---|---|
| Bahasa | PHP | ≥ 8.4.1 (komponen Symfony 8 di `composer.lock`; produksi: php8.4-fpm dari PPA ondrej, keputusan pemilik 2026-12-12) |
| Framework | Laravel | stabil terbaru saat inisialisasi [ASUMSI]; kunci di `composer.lock` |
| Database | MySQL | 8.x |
| Jembatan UI | Inertia.js (adapter Laravel + Vue 3) | stabil terbaru; kunci di lock |
| UI | Vue 3 (Composition API, `<script setup>`) | 3.x |
| Build | Vite | bawaan Laravel |
| State klien | Pinia | 2.x+ |
| Graf | Cytoscape.js | 3.x |
| Graf 3D | 3d-force-graph (di atas three.js, WebGL); `three` juga dependensi langsung, satu salinan dengan milik 3d-force-graph, untuk bidang penanda dan label CSS2D (F-25) | 3d-force-graph 1.80.3, three 0.187.0 (dipasang 2026-12-10); kunci di lock |
| Garis waktu, rezim, pohon | D3 | 7.x |
| Rumus | KaTeX | 0.16+ |
| Ikon | Lucide (`@lucide/vue`), garis 1.5 px; impor per ikon agar hanya ikon terpakai yang masuk build (keputusan pemilik 2026-12-09; alasan: penanda non-warna pada lencana status, docs/26) | 1.x; kunci di lock |
| Auth sosial | Laravel Socialite | stabil |
| Model bahasa | SDK PHP resmi Anthropic `anthropic-ai/sdk` di balik `LlmClient` (driver `anthropic`; persetujuan pemilik 2026-12-11, F-15); model bawaan `claude-opus-5-5`, ganti lewat `LLM_MODEL` | ^1.20; kunci di `composer.lock` |
| i18n antarmuka | vue-i18n + berkas `lang/` | stabil |
| Antrean | driver `database` | — |
| Tes | Pest (di atas PHPUnit) | stabil |
| Format kode | Laravel Pint; ESLint + Prettier | stabil |
| Server MCP (paket `mcp/`) | SDK MCP resmi v2 `@modelcontextprotocol/server` + `zod` 4; tes `node:test` + `@modelcontextprotocol/client` (dev); transport stdio (diperiksa ke dokumentasi SDK dan registri npm pada 2026-12-10, F-24) dan Streamable HTTP lewat `createMcpHandler` bawaan paket yang sama di atas `node:http`, tanpa dependensi tambahan (2026-12-12) | 2.5.0; kunci di `mcp/package-lock.json` |
| Node | Node.js | ≥ 20 |

## Terlarang
| Teknologi | Alasan |
|---|---|
| jQuery | Vue sudah menangani DOM |
| Database graf (Neo4j dll.) | skala tidak membutuhkan; docs/08_ARCHITECTURE.md |
| Pustaka komponen UI (Bootstrap, Vuetify, shadcn, Tailwind UI kit) | token dan komponen dikunci di docs/26_UI_CONVENTIONS.md |
| Tailwind CSS | gaya memakai CSS custom properties dari token 26 |
| SPA terpisah; API tulis publik | antarmuka manusia tetap satu deployable (Inertia); API publik hanya baca (docs/08_ARCHITECTURE.md) |
| Paket terjemahan berbasis tabel | kolom JSON adalah keputusan sengaja |
| Paket peran/izin pihak ketiga | tiga peran cukup dengan enum + Gate |

Menambah dependensi baru: docs/22_CHANGE_POLICY.md.
