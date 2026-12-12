# 12 — PROJECT_STRUCTURE

```
app/
  Http/Controllers/            # publik: GraphController, TheoryController, PersonController, VariableController,
                               #   ViewController (halaman view), AnalysisController, AskController, LocaleController
  Http/Controllers/Api/V1/     # BranchController, TheoryController, VariableController, ProblemController,
                               #   PathController, ToeIndexController (hanya baca)
  Http/Resources/Api/V1/       # bentuk respons API (docs/08)
  Http/Controllers/Auth/       # masuk, daftar, sandi, verifikasi, GoogleController
  Http/Controllers/Account/    # ProposalController, ProfileController
  Http/Controllers/Curation/   # ReviewController
  Http/Controllers/Admin/      # DashboardController, TheoryController, PersonController, VariableController,
                               #   ExperimentController, ProblemController, CandidateController, RelationController,
                               #   SourceController, MediaController, AiBatchController, ImportController,
                               #   UserController, RevisionController
  Http/Requests/               # satu FormRequest per aksi tulis
  Http/Middleware/             # SetLocale, EnsureRole
  Models/                      # satu model per tabel entitas (docs/07)
  Services/                    # GraphService, AnalysisService, ToeIndexService, ReviewService, IntakeService, GraphQueryService
  Support/                     # ImportValidator, Translatable (cast), Llm/{LlmClient, AnthropicDriver, FakeDriver}
  Jobs/                        # GenerateDraftsJob, CheckSourceUrlJob
  Policies/ · Observers/       # GraphCacheObserver membuang cache graf
  Console/Commands/            # unifisika:seed-import, unifisika:export, unifisika:graph-flush
config/toe_index.php           # parameter + profil Indeks ToE (spesifikasi: docs/06)
database/{migrations,seeders,factories}/ · database/seed/peta-awal.json
database/seed/wikipedia-2026-12/  # kandidat impor F-16 (unifisika.import.v1) dari Wikipedia/Wikidata; bukan isi awal
database/seed/ekspor-2026-12-12/   # ekspor publik isi graf (unifisika:export, MIT); tanpa status tinjauan; bukan backup
lang/{id,en}/                  # teks antarmuka sisi server (validasi, email)
resources/js/
  Pages/{Home,Explore,Variables,Analysis,Auth,Account,Curation,Admin}/   # satu berkas per halaman docs/26
  Components/                  # inventaris docs/26
  stores/graph.js              # satu-satunya penyimpan graf
  views/                       # adaptor gambar: cytoscape.js, graph3d.js (impor dinamis), timeline.js, regime.js, tree.js; palette.js = pemetaan makna → token bersama tanpa pustaka
  i18n/{id,en}.json            # teks antarmuka klien
resources/css/tokens.css       # satu-satunya rumah nilai token (docs/26)
routes/web.php                 # rute situs (docs/08 Peta Rute)
routes/api.php                 # rute `/api/v1` (tanpa sesi, throttle)
mcp/                           # server MCP: paket Node terpisah, memanggil API v1; tes sendiri
tests/{Feature,Unit}/
docs/ · scripts/ · CLAUDE.md · INDEX.md
```

## Konvensi
- Model PascalCase tunggal; tabel dan kolom snake_case; nilai enum snake_case bahasa Inggris.
- Path rute bahasa Indonesia; nama kelas, method, variabel bahasa Inggris.
- Logika di `Services/`; controller ≤ ±10 baris per method.
- Kolom dwibahasa wajib memakai cast `Translatable`; akses tampil lewat `$model->t('name')` (jatuh ke `id`).
- Halaman Vue: `Pages/<Menu>/<Nama>.vue`; komponen: `Components/<Nama>.vue`; tanpa nilai warna/ukuran literal di `.vue` (hanya `var(--…)`).
- Setiap aksi tulis entitas graf melewati Service yang menulis `claims` dan `revisions`; dilarang `Model::update()` langsung dari controller.
