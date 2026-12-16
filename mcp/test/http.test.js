// F-24 over HTTP (Mode Pembaruan 2026-12-12): the Streamable HTTP entry serves the same
// eight read-only tools as stdio, at /mcp only, behind a Host allowlist and a body limit
// (docs/08 "Server MCP", docs/21). API faked.

import { test } from 'node:test';
import assert from 'node:assert/strict';
import { createServer as createHttpServer, request as httpRequest } from 'node:http';
import { Client, StreamableHTTPClientTransport } from '@modelcontextprotocol/client';
import { createApiClient } from '../src/api.js';
import { createMcpListener, MAX_BODY_BYTES, parseAllowedHosts } from '../src/http.js';

const BASE = 'http://api.test';
// A broken transport hangs the client instead of failing: bound every test.
const OPTS = { timeout: 15000 };
const BODY = '{"data":[{"slug":"x","review_status":"unverified"}],"meta":{"license":"MIT"}}';

function fakeFetch(respond = () => ({ status: 200, body: BODY })) {
    const calls = [];
    const fetchImpl = async (url) => {
        calls.push(url);
        const { status, body } = respond(url);

        return new Response(body, { status, headers: { 'Content-Type': 'application/json' } });
    };

    return { calls, fetchImpl };
}

// Cleanup goes through t.after so it also runs when a test times out.
async function start(t, fetchImpl, allowedHosts = ['127.0.0.1', 'localhost']) {
    const api = createApiClient({ baseUrl: BASE, fetchImpl });
    const server = createHttpServer(createMcpListener({ api, version: 'test', allowedHosts }));
    await new Promise((resolve) => server.listen(0, '127.0.0.1', resolve));
    t.after(() => stop(server));
    const { port } = server.address();

    return { server, port, url: `http://127.0.0.1:${port}/mcp` };
}

function stop(server) {
    server.closeAllConnections?.();
    return new Promise((resolve) => server.close(resolve));
}

// Raw request so the Host header can be set freely (fetch forbids it).
function raw(port, { method = 'POST', path = '/mcp', headers = {}, body = '' } = {}) {
    return new Promise((resolve, reject) => {
        const req = httpRequest({ host: '127.0.0.1', port, method, path, headers }, (res) => {
            let data = '';
            res.on('data', (c) => (data += c));
            res.on('end', () => resolve({ status: res.statusCode, headers: res.headers, body: data }));
        });
        req.on('error', reject);
        req.end(body);
    });
}

const INITIALIZE = JSON.stringify({
    jsonrpc: '2.0',
    id: 1,
    method: 'initialize',
    params: { protocolVersion: '2025-06-18', capabilities: {}, clientInfo: { name: 't', version: '0' } },
});
const MCP_HEADERS = { 'Content-Type': 'application/json', Accept: 'application/json, text/event-stream' };

test('HTTP: the eight read-only tools plus search and fetch, API body untouched, API error as tool error', OPTS, async (t) => {
    const { calls, fetchImpl } = fakeFetch((url) =>
        url.includes('/teori/tidak-ada') ? { status: 404, body: '{"error":{"code":"not_found","message":"x"}}' } : { status: 200, body: BODY },
    );
    const { url } = await start(t, fetchImpl);
    const client = new Client({ name: 'unifisika-mcp-http-test', version: 'test' });
    t.after(() => client.close());
    await client.connect(new StreamableHTTPClientTransport(new URL(url)));

    const { tools } = await client.listTools();
    assert.equal(tools.length, 10);
    for (const tool of tools) {
        assert.equal(tool.annotations?.readOnlyHint, true, `${tool.name} readOnlyHint`);
        assert.equal(tool.annotations?.destructiveHint, false, `${tool.name} destructiveHint`);
    }

    const ok = await client.callTool({ name: 'unifisika_search_theories', arguments: { q: 'kuantum' } });
    assert.notEqual(ok.isError, true);
    assert.equal(ok.content[0].text, BODY, 'API body byte-for-byte');
    assert.equal(calls.at(-1), `${BASE}/api/v1/teori?q=kuantum`);

    const missing = await client.callTool({ name: 'unifisika_get_theory', arguments: { slug: 'tidak-ada' } });
    assert.equal(missing.isError, true);
    assert.equal(missing.content[0].text, '{"error":{"code":"not_found","message":"x"}}');
});

test('HTTP: only /mcp is served', OPTS, async (t) => {
    const { calls, fetchImpl } = fakeFetch();
    const { port } = await start(t, fetchImpl);
    for (const path of ['/', '/mcp/', '/api/v1/teori', '/mcpx']) {
        const res = await raw(port, { path, headers: MCP_HEADERS, body: INITIALIZE });
        assert.equal(res.status, 404, path);
    }
    assert.equal(calls.length, 0);
});

test('HTTP: Host outside the allowlist gets 403 and never reaches the API', OPTS, async (t) => {
    const { calls, fetchImpl } = fakeFetch();
    const { port } = await start(t, fetchImpl, ['unifisika.example']);
    const call = JSON.stringify({ jsonrpc: '2.0', id: 2, method: 'tools/call', params: { name: 'unifisika_list_branches', arguments: {} } });
    const evil = await raw(port, { headers: { ...MCP_HEADERS, Host: 'evil.example' }, body: call });
    assert.equal(evil.status, 403);
    assert.equal(calls.length, 0);

    const good = await raw(port, { headers: { ...MCP_HEADERS, Host: 'unifisika.example' }, body: INITIALIZE });
    assert.equal(good.status, 200);
});

test('HTTP: body over 256 KB gets 413', OPTS, async (t) => {
    const { calls, fetchImpl } = fakeFetch();
    const { port } = await start(t, fetchImpl);
    const big = JSON.stringify({ jsonrpc: '2.0', id: 3, method: 'tools/list', params: { pad: 'a'.repeat(MAX_BODY_BYTES) } });
    const res = await raw(port, { headers: MCP_HEADERS, body: big });
    assert.equal(res.status, 413);

    // Chunked (no Content-Length) is counted too.
    const chunked = await raw(port, { headers: { ...MCP_HEADERS, 'Transfer-Encoding': 'chunked' }, body: big });
    assert.equal(chunked.status, 413);
    assert.equal(calls.length, 0);
});

test('HTTP: stateless and cookieless', OPTS, async (t) => {
    const { fetchImpl } = fakeFetch();
    const { port } = await start(t, fetchImpl);
    const init = await raw(port, { headers: MCP_HEADERS, body: INITIALIZE });
    assert.equal(init.status, 200);
    assert.equal(init.headers['set-cookie'], undefined);
    assert.equal(init.headers['mcp-session-id'], undefined, 'no session id');

    const get = await raw(port, { method: 'GET', headers: { Accept: 'text/event-stream' } });
    assert.equal(get.status, 405, 'no standalone stream in stateless mode');
});

test('MCP_ALLOWED_HOSTS parsing', () => {
    assert.deepEqual(parseAllowedHosts(undefined), ['localhost', '127.0.0.1']);
    assert.deepEqual(parseAllowedHosts(' Unifisika.Example , ,localhost'), ['unifisika.example', 'localhost']);
});
