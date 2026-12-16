// F-24: each tool calls the right API v1 endpoint and returns the API JSON unchanged
// (API faked); API errors become tool errors; there is no write tool (docs/13, docs/23).

import { test } from 'node:test';
import assert from 'node:assert/strict';
import { spawnSync } from 'node:child_process';
import { fileURLToPath } from 'node:url';
import { Client, InMemoryTransport } from '@modelcontextprotocol/client';
import { createApiClient, normalizeBaseUrl } from '../src/api.js';
import { createServer } from '../src/server.js';

const BASE = 'http://api.test';

// docs/08_ARCHITECTURE.md, table "Server MCP (F-24)".
const ENDPOINTS = {
    unifisika_list_branches: '/api/v1/rumpun',
    unifisika_search_theories: '/api/v1/teori',
    unifisika_get_theory: '/api/v1/teori/{slug}',
    unifisika_get_relations: '/api/v1/teori/{slug}/relasi',
    unifisika_get_variable: '/api/v1/variabel/{slug}',
    unifisika_list_open_problems: '/api/v1/masalah',
    unifisika_find_path: '/api/v1/jalur',
    unifisika_toe_index: '/api/v1/indeks',
};

function fakeFetch(respond = () => ({ status: 200, body: '{"data":[],"meta":{}}' })) {
    const calls = [];
    const fetchImpl = async (url, init) => {
        calls.push({ url, init });
        const { status, body, throws } = respond(url);
        if (throws) {
            throw throws;
        }

        return new Response(body, { status, headers: { 'Content-Type': 'application/json' } });
    };

    return { calls, fetchImpl };
}

async function connect(fetchImpl) {
    const api = createApiClient({ baseUrl: BASE, fetchImpl });
    const server = createServer({ api, version: 'test' });
    const [clientTransport, serverTransport] = InMemoryTransport.createLinkedPair();
    await server.connect(serverTransport);
    const client = new Client({ name: 'unifisika-mcp-test', version: 'test' });
    await client.connect(clientTransport);

    return client;
}

test('registers the eight read-only tools of docs/08 plus ChatGPT search and fetch', async () => {
    const client = await connect(fakeFetch().fetchImpl);
    const { tools } = await client.listTools();

    assert.deepEqual(tools.map((t) => t.name).sort(), [...Object.keys(ENDPOINTS), 'search', 'fetch'].sort());
    for (const tool of tools) {
        assert.equal(tool.annotations?.readOnlyHint, true, `${tool.name} readOnlyHint`);
        assert.equal(tool.annotations?.destructiveHint, false, `${tool.name} destructiveHint`);
        assert.ok(tool.description.length > 40, `${tool.name} has a description`);
    }
    await client.close();
});

const CASES = [
    ['unifisika_list_branches', {}, '/api/v1/rumpun'],
    ['unifisika_list_branches', { bahasa: 'en', halaman: 2, per_halaman: 5 }, '/api/v1/rumpun?bahasa=en&halaman=2&per_halaman=5'],
    ['unifisika_search_theories', {}, '/api/v1/teori'],
    ['unifisika_search_theories',
        { rumpun: 'r1', status: 's1', pilar: 'p1', kategori: 'k1', q: 'kata dua', bahasa: 'id', halaman: 1, per_halaman: 50 },
        '/api/v1/teori?rumpun=r1&status=s1&pilar=p1&kategori=k1&q=kata+dua&bahasa=id&halaman=1&per_halaman=50'],
    ['unifisika_get_theory', { slug: 'teori-a' }, '/api/v1/teori/teori-a'],
    ['unifisika_get_theory', { slug: 'teori-a', bahasa: 'en' }, '/api/v1/teori/teori-a?bahasa=en'],
    ['unifisika_get_relations', { slug: 'teori-a' }, '/api/v1/teori/teori-a/relasi'],
    ['unifisika_get_relations', { slug: 'teori-a', kedalaman: 3 }, '/api/v1/teori/teori-a/relasi?kedalaman=3'],
    ['unifisika_get_variable', { slug: 'Var-1' }, '/api/v1/variabel/Var-1'],
    ['unifisika_list_open_problems', { rumpun: 'r1' }, '/api/v1/masalah?rumpun=r1'],
    ['unifisika_find_path', { dari: 'teori-a', ke: 'teori-b' }, '/api/v1/jalur?dari=teori-a&ke=teori-b'],
    ['unifisika_toe_index', {}, '/api/v1/indeks'],
    ['unifisika_toe_index', { himpunan: 'teori-a,teori-b', profil: 'p1' }, '/api/v1/indeks?himpunan=teori-a%2Cteori-b&profil=p1'],
];

for (const [name, args, expected] of CASES) {
    test(`${name} ${JSON.stringify(args)} → GET ${expected}`, async () => {
        const { calls, fetchImpl } = fakeFetch();
        const client = await connect(fetchImpl);
        const result = await client.callTool({ name, arguments: args });

        assert.notEqual(result.isError, true);
        assert.equal(calls.length, 1);
        assert.equal(calls[0].url, BASE + expected);
        assert.equal(calls[0].init.method, 'GET');
        assert.equal(calls[0].init.headers.Accept, 'application/json');
        await client.close();
    });
}

test('every tool returns the API body byte-for-byte', async () => {
    // Odd spacing, key order, escapes, and non-ASCII must survive: no parse/re-serialise.
    const body = '{ "meta":{"locale":"en"},  "data":[{"slug":"x","review_status":"unverified","name":"\\u03c8 ψ"}] }\n';
    const client = await connect(fakeFetch(() => ({ status: 200, body })).fetchImpl);
    const args = {
        unifisika_get_theory: { slug: 'x' },
        unifisika_get_relations: { slug: 'x' },
        unifisika_get_variable: { slug: 'x' },
        unifisika_find_path: { dari: 'x', ke: 'y' },
    };
    for (const name of Object.keys(ENDPOINTS)) {
        const result = await client.callTool({ name, arguments: args[name] ?? {} });
        assert.deepEqual(result.content, [{ type: 'text', text: body }], name);
        assert.equal(result.structuredContent, undefined, name);
    }
    await client.close();
});

for (const status of [404, 422, 429, 500]) {
    test(`API ${status} becomes a tool error carrying the same envelope`, async () => {
        const body = `{"error":{"code":"e${status}","message":"m"}}`;
        const client = await connect(fakeFetch(() => ({ status, body })).fetchImpl);
        const result = await client.callTool({ name: 'unifisika_get_theory', arguments: { slug: 'tidak-ada' } });

        assert.equal(result.isError, true);
        assert.deepEqual(result.content, [{ type: 'text', text: body }]);
        await client.close();
    });
}

test('network failure becomes a tool error, not a crash', async () => {
    const client = await connect(fakeFetch(() => ({ throws: new TypeError('fetch failed') })).fetchImpl);
    const result = await client.callTool({ name: 'unifisika_list_branches', arguments: {} });

    assert.equal(result.isError, true);
    assert.match(result.content[0].text, /unreachable at http:\/\/api\.test: fetch failed/);
    await client.close();
});

test('a slug that could escape the path is rejected before any request', async () => {
    const { calls, fetchImpl } = fakeFetch();
    const client = await connect(fetchImpl);
    for (const [name, args] of [
        ['unifisika_get_theory', { slug: '../../admin' }],
        ['unifisika_get_relations', { slug: 'a/b' }],
        ['unifisika_get_variable', { slug: 'x?y=1' }],
        ['unifisika_find_path', { dari: 'a b', ke: 'c' }],
        ['unifisika_get_theory', {}],
    ]) {
        const result = await client.callTool({ name, arguments: args });
        assert.equal(result.isError, true, `${name} ${JSON.stringify(args)}`);
    }
    assert.equal(calls.length, 0);
    await client.close();
});

test('the client only ever sends GET', async () => {
    const { calls, fetchImpl } = fakeFetch();
    const api = createApiClient({ baseUrl: BASE, fetchImpl });
    await api.get('/api/v1/rumpun', { a: undefined, b: null, c: '' });

    assert.equal(calls[0].init.method, 'GET');
    assert.equal(calls[0].url, `${BASE}/api/v1/rumpun`);
});

test('UNIFISIKA_API_URL is normalised and validated', () => {
    assert.equal(normalizeBaseUrl('http://127.0.0.1:8000/'), 'http://127.0.0.1:8000');
    assert.equal(normalizeBaseUrl(' https://contoh.test/sub/ '), 'https://contoh.test/sub');
    assert.throws(() => normalizeBaseUrl(undefined), /not set/);
    assert.throws(() => normalizeBaseUrl(''), /not set/);
    assert.throws(() => normalizeBaseUrl('bukan url'), /not a valid URL/);
    assert.throws(() => normalizeBaseUrl('ftp://contoh.test'), /http or https/);
    assert.throws(() => normalizeBaseUrl('https://contoh.test/?k=v'), /query string/);
});

test('the stdio entry point refuses to start without UNIFISIKA_API_URL', () => {
    const entry = fileURLToPath(new URL('../src/index.js', import.meta.url));
    const env = { ...process.env };
    delete env.UNIFISIKA_API_URL;
    const run = spawnSync(process.execPath, [entry], { env, encoding: 'utf8', input: '' });

    assert.equal(run.status, 1);
    assert.match(run.stderr, /UNIFISIKA_API_URL is not set/);
    assert.equal(run.stdout, '');
});
