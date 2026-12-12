# unifisika-mcp

MCP server that gives AI assistants eight read-only tools over the UNIFISIKA API v1.
It only forwards API JSON: no writes, no summaries. Two transports, same tools:

- **stdio** (`src/index.js`): runs on your machine; for Claude Desktop, Claude Code and other local clients.
- **Streamable HTTP** (`src/http.js`): runs on a server; for claude.ai custom connectors. Production: `https://unifisika.hsskab.id/mcp`.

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

## claude.ai (web and mobile)

Settings → Connectors → Add custom connector → URL `https://unifisika.hsskab.id/mcp`, no authentication. Then enable it in a chat from the tools menu.

## HTTP server

```bash
UNIFISIKA_API_URL=https://unifisika.hsskab.id MCP_HTTP_PORT=8790 \
MCP_ALLOWED_HOSTS=unifisika.hsskab.id npm --prefix mcp run start:http
```

| Variable | Default | Meaning |
|---|---|---|
| `MCP_HTTP_HOST` | `127.0.0.1` | Address to listen on; keep it on loopback behind a reverse proxy |
| `MCP_HTTP_PORT` | `8787` | Port to listen on |
| `MCP_ALLOWED_HOSTS` | `localhost,127.0.0.1` | Accepted `Host` names, comma-separated; any other `Host` gets 403 |

Only `/mcp` is served (other paths 404). Stateless: one server instance per request, no session id, no cookies (`GET`/`DELETE` get 405). Request bodies over 256 KB get 413. Every tool call is a request from this server to the API, so all users of one HTTP server share the API rate limit of that server's IP.

On the VPS it runs as a systemd service behind nginx:

```ini
# /etc/systemd/system/unifisika-mcp.service
[Unit]
Description=UNIFISIKA MCP server (Streamable HTTP)
After=network.target

[Service]
User=odin
Group=www-data
WorkingDirectory=/var/www/unifisika/mcp
Environment=UNIFISIKA_API_URL=https://unifisika.hsskab.id
Environment=MCP_HTTP_PORT=8790
Environment=MCP_ALLOWED_HOSTS=unifisika.hsskab.id
# absolute path to Node >= 20: use the output of `command -v node` on the server
ExecStart=/path/to/node src/http.js
Restart=on-failure
NoNewPrivileges=true

[Install]
WantedBy=multi-user.target
```

```nginx
# inside the unifisika.hsskab.id server block (HTTPS)
location = /mcp {
    proxy_pass http://127.0.0.1:8790;
    proxy_http_version 1.1;
    proxy_set_header Host $host;
    proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
    proxy_set_header X-Forwarded-Proto $scheme;
    proxy_buffering off;
    proxy_read_timeout 60s;
    client_max_body_size 256k;
}
```

## Tests

```bash
npm --prefix mcp test                                              # API faked
UNIFISIKA_API_URL=http://127.0.0.1:8000 npm --prefix mcp test      # also checks a running app
```

The API allows 60 requests per minute per IP.

## License

MIT. See [LICENSE](LICENSE). Data returned by the API is also MIT; each response states it in `meta.license`.
