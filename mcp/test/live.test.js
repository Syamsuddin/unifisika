// F-24 criterion 3: with UNIFISIKA_API_URL pointing at a running app, the real stdio
// server answers unifisika_search_theories with the seeded theories. The expected
// slugs come from the seed file itself, never from this test.
//
// Needs a live app, so it runs only when UNIFISIKA_API_URL is set:
//   UNIFISIKA_API_URL=http://127.0.0.1:8000 npm --prefix mcp test

import { test } from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import { Client } from '@modelcontextprotocol/client';
import { StdioClientTransport } from '@modelcontextprotocol/client/stdio';

const apiUrl = process.env.UNIFISIKA_API_URL;
const seedSlugs = new Set(
    JSON.parse(readFileSync(new URL('../../database/seed/peta-awal.json', import.meta.url), 'utf8'))
        .theories.map((t) => t.slug),
);

test('live: unifisika_search_theories returns seeded theories', { skip: apiUrl ? false : 'UNIFISIKA_API_URL not set' }, async () => {
    const transport = new StdioClientTransport({
        command: process.execPath,
        args: [fileURLToPath(new URL('../src/index.js', import.meta.url))],
        env: { ...process.env, UNIFISIKA_API_URL: apiUrl },
        stderr: 'pipe',
    });
    const client = new Client({ name: 'unifisika-mcp-live-test', version: 'test' });
    await client.connect(transport);

    try {
        const result = await client.callTool({ name: 'unifisika_search_theories', arguments: { per_halaman: 200 } });
        assert.notEqual(result.isError, true, result.content?.[0]?.text);

        const text = result.content[0].text;
        const direct = await (await fetch(`${apiUrl.replace(/\/+$/, '')}/api/v1/teori?per_halaman=200`)).json();
        const envelope = JSON.parse(text);

        assert.ok(Array.isArray(envelope.data) && envelope.data.length > 0, 'data is a non-empty list');
        assert.deepEqual(envelope.data, direct.data, 'tool data equals a direct API call');
        for (const theory of envelope.data) {
            assert.ok(theory.review_status, `${theory.slug} carries review_status`);
        }
        const found = envelope.data.filter((t) => seedSlugs.has(t.slug));
        assert.ok(found.length > 0, 'at least one seeded theory is returned');
    } finally {
        await client.close();
    }
});
