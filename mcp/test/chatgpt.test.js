// ChatGPT search + fetch (src/chatgpt.js): the OpenAI result shapes, built only from the
// read-only API (faked here); fetch.text is the API body byte-for-byte; errors stay errors.

import { test } from 'node:test';
import assert from 'node:assert/strict';
import { Client, InMemoryTransport } from '@modelcontextprotocol/client';
import { createApiClient } from '../src/api.js';
import { createServer } from '../src/server.js';
import { SEARCH_LIMIT, fallbackWords } from '../src/chatgpt.js';

const BASE = 'http://api.test';

const item = (slug, name = `Nama ${slug}`) => ({
    slug, name, branch: 'r1', review_status: 'unverified', url: `https://atlas.test/teori/${slug}`,
});
const list = (items) => JSON.stringify({ data: items, meta: { page: 1, per_page: 20, total: items.length } });

function fakeApi(respond) {
    const calls = [];
    const fetchImpl = async (url, init) => {
        calls.push({ url, init });
        const { status = 200, body, throws } = respond(new URL(url));
        if (throws) {
            throw throws;
        }

        return new Response(body, { status, headers: { 'Content-Type': 'application/json' } });
    };

    return { calls, api: createApiClient({ baseUrl: BASE, fetchImpl }) };
}

async function connect(api) {
    const server = createServer({ api, version: 'test' });
    const [clientTransport, serverTransport] = InMemoryTransport.createLinkedPair();
    await server.connect(serverTransport);
    const client = new Client({ name: 'unifisika-chatgpt-test', version: 'test' });
    await client.connect(clientTransport);

    return client;
}

test('search and fetch are listed read-only with the OpenAI input names', async () => {
    const client = await connect(fakeApi(() => ({ body: list([]) })).api);
    const { tools } = await client.listTools();
    const byName = Object.fromEntries(tools.map((t) => [t.name, t]));

    assert.deepEqual(Object.keys(byName.search.inputSchema.properties), ['query']);
    assert.deepEqual(Object.keys(byName.fetch.inputSchema.properties), ['id']);
    for (const name of ['search', 'fetch']) {
        assert.equal(byName[name].annotations?.readOnlyHint, true, name);
        assert.equal(byName[name].annotations?.destructiveHint, false, name);
        assert.ok(byName[name].outputSchema, `${name} declares an output schema`);
    }
    await client.close();
});

test('search: one API call for the phrase, results {id,title,url} in API order', async () => {
    const { calls, api } = fakeApi(() => ({ body: list([item('loop-qg', 'Gravitasi kuantum loop'), item('gr')]) }));
    const client = await connect(api);
    const result = await client.callTool({ name: 'search', arguments: { query: '  gravitasi kuantum ' } });

    const expected = { results: [
        { id: 'loop-qg', title: 'Gravitasi kuantum loop', url: 'https://atlas.test/teori/loop-qg' },
        { id: 'gr', title: 'Nama gr', url: 'https://atlas.test/teori/gr' },
    ] };
    assert.notEqual(result.isError, true);
    assert.deepEqual(result.structuredContent, expected);
    assert.deepEqual(result.content, [{ type: 'text', text: JSON.stringify(expected) }]);
    assert.equal(calls.length, 1);
    assert.equal(calls[0].url, `${BASE}/api/v1/teori?q=gravitasi+kuantum&per_halaman=${SEARCH_LIMIT}`);
    assert.equal(calls[0].init.method, 'GET');
    await client.close();
});

test('search: no hit for the phrase → up to three words, ranked by words matched', async () => {
    const byWord = {
        'loop quantum gravity entropy of black holes': [],
        entropy: [item('bh-thermo'), item('stat-mech')],
        quantum: [item('qm'), item('bh-thermo'), item('loop-qg')],
        gravity: [item('loop-qg'), item('bh-thermo')],
    };
    const { calls, api } = fakeApi((url) => ({ body: list(byWord[url.searchParams.get('q')] ?? []) }));
    const client = await connect(api);
    const result = await client.callTool({ name: 'search', arguments: { query: 'loop quantum gravity entropy of black holes' } });

    // Longest three words (stable on ties): quantum, gravity, entropy; "of" is too short.
    assert.deepEqual(calls.map((c) => new URL(c.url).searchParams.get('q')),
        ['loop quantum gravity entropy of black holes', 'quantum', 'gravity', 'entropy']);
    assert.deepEqual(result.structuredContent.results.map((r) => r.id), ['bh-thermo', 'loop-qg', 'qm', 'stat-mech']);
    await client.close();
});

test('search: single word with no hit is not queried twice; empty results are a success', async () => {
    const { calls, api } = fakeApi(() => ({ body: list([]) }));
    const client = await connect(api);
    const result = await client.callTool({ name: 'search', arguments: { query: 'Tachyon' } });

    assert.notEqual(result.isError, true);
    assert.deepEqual(result.structuredContent, { results: [] });
    assert.equal(calls.length, 1);
    await client.close();
});

test('search: a phrase longer than the API q limit goes straight to words', async () => {
    const { calls, api } = fakeApi(() => ({ body: list([item('a')]) }));
    const client = await connect(api);
    await client.callTool({ name: 'search', arguments: { query: `${'x'.repeat(101)} graviton` } });

    assert.deepEqual(calls.map((c) => new URL(c.url).searchParams.get('q')), ['graviton']);
    await client.close();
});

test('search: results capped at the limit', async () => {
    const many = Array.from({ length: SEARCH_LIMIT + 5 }, (_, i) => item(`t${i}`));
    const client = await connect(fakeApi(() => ({ body: list(many) })).api);
    const result = await client.callTool({ name: 'search', arguments: { query: 'teori' } });

    assert.equal(result.structuredContent.results.length, SEARCH_LIMIT);
    await client.close();
});

test('search: API error (e.g. 429) is a tool error with the same envelope', async () => {
    const body = '{"error":{"code":"too_many_requests","message":"m"}}';
    const client = await connect(fakeApi(() => ({ status: 429, body })).api);
    const result = await client.callTool({ name: 'search', arguments: { query: 'gravitasi' } });

    assert.equal(result.isError, true);
    assert.deepEqual(result.content, [{ type: 'text', text: body }]);
    await client.close();
});

test('search: network failure is a tool error, not a crash', async () => {
    const client = await connect(fakeApi(() => ({ throws: new TypeError('fetch failed') })).api);
    const result = await client.callTool({ name: 'search', arguments: { query: 'gravitasi' } });

    assert.equal(result.isError, true);
    assert.match(result.content[0].text, /unreachable at http:\/\/api\.test: fetch failed/);
    await client.close();
});

test('fetch: text is the API body byte-for-byte; title, url, metadata from it', async () => {
    const body = '{ "data":{"slug":"loop-qg","name":"Gravitasi \\u03c8 loop","branch":"r1","evidence_status":"speculative","review_status":"unverified","url":"https://atlas.test/teori/loop-qg","sources":[]},  "meta":{"api_version":"v1","locale":"id","license":"MIT"} }\n';
    const { calls, api } = fakeApi(() => ({ body }));
    const client = await connect(api);
    const result = await client.callTool({ name: 'fetch', arguments: { id: 'loop-qg' } });

    assert.notEqual(result.isError, true);
    assert.equal(calls[0].url, `${BASE}/api/v1/teori/loop-qg`);
    const doc = result.structuredContent;
    assert.equal(doc.text, body);
    assert.equal(doc.id, 'loop-qg');
    assert.equal(doc.title, 'Gravitasi ψ loop');
    assert.equal(doc.url, 'https://atlas.test/teori/loop-qg');
    assert.deepEqual(doc.metadata, {
        review_status: 'unverified', evidence_status: 'speculative', branch: 'r1',
        locale: 'id', license: 'MIT', api_version: 'v1',
    });
    assert.deepEqual(JSON.parse(result.content[0].text), doc);
    await client.close();
});

test('fetch: unknown theory (404) is a tool error with the API envelope', async () => {
    const body = '{"error":{"code":"not_found","message":"m"}}';
    const client = await connect(fakeApi(() => ({ status: 404, body })).api);
    const result = await client.callTool({ name: 'fetch', arguments: { id: 'tidak-ada' } });

    assert.equal(result.isError, true);
    assert.deepEqual(result.content, [{ type: 'text', text: body }]);
    await client.close();
});

test('fetch: an id that could escape the path is rejected before any request', async () => {
    const { calls, api } = fakeApi(() => ({ body: '{}' }));
    const client = await connect(api);
    for (const id of ['../../admin', 'a/b', 'x?y=1', 'A B', '']) {
        const result = await client.callTool({ name: 'fetch', arguments: { id } });
        assert.equal(result.isError, true, id);
    }
    assert.equal(calls.length, 0);
    await client.close();
});

test('fallbackWords: distinct, at least three letters, longest first, at most three', () => {
    assert.deepEqual(fallbackWords('The arrow of time, time, TIME!'), ['arrow', 'time', 'the']);
    assert.deepEqual(fallbackWords('teori medan-terpadu Ψ'), ['medan-terpadu', 'teori']);
    assert.deepEqual(fallbackWords('a b c'), []);
});
