#!/usr/bin/env node
// MCP over Streamable HTTP, stateless, for clients that cannot spawn a local process
// (claude.ai custom connectors). Same eight tools and same rules as the stdio entry
// (docs/08 "Server MCP"): read-only, the API body goes out untouched.
//
// Run: UNIFISIKA_API_URL=https://unifisika.example node src/http.js
// Env: MCP_HTTP_HOST (default 127.0.0.1) · MCP_HTTP_PORT (default 8787)
//      MCP_ALLOWED_HOSTS (comma-separated Host names; default localhost,127.0.0.1)

import { createServer as createHttpServer } from 'node:http';
import { readFileSync } from 'node:fs';
import { Readable } from 'node:stream';
import { fileURLToPath } from 'node:url';
import { createMcpHandler, hostHeaderValidationResponse } from '@modelcontextprotocol/server';
import { createApiClient } from './api.js';
import { createServer } from './server.js';

export const MCP_PATH = '/mcp';
export const MAX_BODY_BYTES = 256 * 1024;

const JSON_HEADERS = { 'Content-Type': 'application/json' };

function plain(res, status, message) {
    res.writeHead(status, JSON_HEADERS).end(JSON.stringify({ error: { code: status, message } }));
}

export function parseAllowedHosts(raw) {
    const hosts = String(raw ?? '')
        .split(',')
        .map((h) => h.trim().toLowerCase())
        .filter(Boolean);

    return hosts.length > 0 ? hosts : ['localhost', '127.0.0.1'];
}

// Buffers the request body up to `limit` bytes; resolves null when the limit is passed.
function readBody(req, limit) {
    return new Promise((resolve, reject) => {
        const chunks = [];
        let size = 0;
        let over = false;
        req.on('data', (chunk) => {
            size += chunk.length;
            if (size > limit) {
                over = true;
                chunks.length = 0;
                return;
            }
            if (!over) {
                chunks.push(chunk);
            }
        });
        req.on('end', () => resolve(over ? null : Buffer.concat(chunks)));
        req.on('error', reject);
    });
}

// Node request listener: guards (path, size, Host) in front of the SDK's web-standard
// handler, which builds one fresh McpServer per request (stateless).
export function createMcpListener({ api, version = '0.0.0', allowedHosts = ['localhost', '127.0.0.1'], onerror } = {}) {
    const handler = createMcpHandler(() => createServer({ api, version }), { onerror });

    return async (req, res) => {
        try {
            const url = new URL(req.url ?? '/', 'http://internal');
            if (url.pathname !== MCP_PATH) {
                plain(res, 404, 'Not found. The MCP endpoint is /mcp.');
                return;
            }

            const declared = Number(req.headers['content-length'] ?? 0);
            if (declared > MAX_BODY_BYTES) {
                plain(res, 413, 'Request body too large.');
                req.resume();
                return;
            }

            const headers = new Headers();
            for (const [key, value] of Object.entries(req.headers)) {
                if (value !== undefined) {
                    headers.set(key, Array.isArray(value) ? value.join(', ') : value);
                }
            }
            const method = req.method ?? 'GET';
            const hasBody = method !== 'GET' && method !== 'HEAD';
            const body = hasBody ? await readBody(req, MAX_BODY_BYTES) : undefined;
            if (body === null) {
                plain(res, 413, 'Request body too large.');
                return;
            }

            const request = new Request(`http://${headers.get('host') ?? 'localhost'}${url.pathname}${url.search}`, {
                method,
                headers,
                body: hasBody && body.length > 0 ? body : undefined,
            });

            // Host allowlist before any MCP work, so a rejected request never reaches the API.
            const response = hostHeaderValidationResponse(request, allowedHosts) ?? (await handler.fetch(request));

            const outHeaders = {};
            response.headers.forEach((value, key) => {
                outHeaders[key] = value;
            });
            res.writeHead(response.status, outHeaders);
            if (response.body) {
                Readable.fromWeb(response.body).pipe(res);
            } else {
                res.end();
            }
        } catch (error) {
            onerror?.(error);
            if (!res.headersSent) {
                plain(res, 500, 'Internal error.');
            } else {
                res.end();
            }
        }
    };
}

async function main() {
    const { version } = JSON.parse(readFileSync(new URL('../package.json', import.meta.url), 'utf8'));
    let api;
    try {
        api = createApiClient({ baseUrl: process.env.UNIFISIKA_API_URL });
    } catch (error) {
        process.stderr.write(`unifisika-mcp: ${error.message}\n`);
        process.exit(1);
    }
    const host = process.env.MCP_HTTP_HOST || '127.0.0.1';
    const port = Number(process.env.MCP_HTTP_PORT || 8787);
    const allowedHosts = parseAllowedHosts(process.env.MCP_ALLOWED_HOSTS);
    const listener = createMcpListener({
        api,
        version,
        allowedHosts,
        onerror: (error) => process.stderr.write(`unifisika-mcp: ${error.message}\n`),
    });

    createHttpServer(listener)
        .on('error', (error) => {
            process.stderr.write(`unifisika-mcp: cannot listen on ${host}:${port}: ${error.message}\n`);
            process.exit(1);
        })
        .listen(port, host, () => {
            process.stderr.write(`unifisika-mcp: HTTP on http://${host}:${port}${MCP_PATH} · API ${api.root} · hosts ${allowedHosts.join(',')}\n`);
        });
}

if (process.argv[1] && fileURLToPath(import.meta.url) === process.argv[1]) {
    await main();
}
