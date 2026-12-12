# unifisika-mcp

MCP server that gives AI assistants eight read-only tools over the UNIFISIKA API v1.
It runs on your machine over stdio and only forwards API JSON: no writes, no summaries.

| Tool | Calls |
|---|---|
| `unifisika_list_branches` | `GET /api/v1/rumpun` |
| `unifisika_search_theories` | `GET /api/v1/teori` |
| `unifisika_get_theory` | `GET /api/v1/teori/{slug}` |
| `unifisika_get_relations` | `GET /api/v1/teori/{slug}/relasi` |
| `unifisika_get_variable` | `GET /api/v1/variabel/{slug}` |
| `unifisika_list_open_problems` | `GET /api/v1/masalah` |
| `unifisika_find_path` | `GET /api/v1/jalur` |
| `unifisika_toe_index` | `GET /api/v1/indeks` |

Tool arguments use the API's own query names (`bahasa`, `rumpun`, `kedalaman`, `dari`, `ke`, `himpunan`, `profil`, `halaman`, `per_halaman`). The result is the API response body unchanged; an API error (404, 422, 429, 5xx) comes back as a tool error carrying the same `{error}` envelope. Every item carries `review_status` and sources: show them, don't hide `unverified`.

## Setup

Requires Node.js 20 or newer.

```bash
npm --prefix mcp install
```

`UNIFISIKA_API_URL` is the app's base URL (without `/api/v1`): `https://unifisika.hsskab.id` for the production app, or e.g. `http://127.0.0.1:8000` for a local app.

Claude Code:

```bash
claude mcp add unifisika -e UNIFISIKA_API_URL=http://127.0.0.1:8000 -- node /absolute/path/to/mcp/src/index.js
```

Any other MCP client: run `node /absolute/path/to/mcp/src/index.js` as a stdio server with `UNIFISIKA_API_URL` set in its environment.

## Tests

```bash
npm --prefix mcp test                                              # API faked
UNIFISIKA_API_URL=http://127.0.0.1:8000 npm --prefix mcp test      # also checks a running app
```

The API allows 60 requests per minute per IP.

## License

MIT. See [LICENSE](LICENSE). Data returned by the API is also MIT; each response states it in `meta.license`.
