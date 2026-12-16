// The two fixed-schema tools ChatGPT needs for deep research and company knowledge
// (OpenAI "Building MCP servers": search(query) → {results:[{id,title,url}]},
// fetch(id) → {id,title,text,url,metadata}). Owner decision 2026-12-17: an exception to
// docs/20 #16 limited to this shape. `search` only picks slug, name and url out of the
// /api/v1/teori list, values unchanged; `fetch` puts the /api/v1/teori/{slug} body in
// `text` byte-for-byte. Same read-only API, no other source, no summary.

import * as z from 'zod';

export const SEARCH_LIMIT = 20;
export const MAX_FALLBACK_WORDS = 3;
const API_Q_MAX = 100; // TheoryIndexRequest: q max:100
const MIN_WORD = 3;
const THEORY_SLUG = /^[a-z0-9-]+$/;

const RESULT = z.object({ id: z.string(), title: z.string(), url: z.string() });

export const SEARCH_TOOL = {
    name: 'search',
    title: 'Search UNIFISIKA theories',
    description: 'Search the UNIFISIKA atlas of physics theories (toward a Theory of Everything) by name or summary, in Indonesian or English. Returns {results:[{id, title, url}]}: id is the theory slug to pass to fetch, url is the public theory page for citation. Each fetched theory carries review_status and its sources; report unverified status instead of hiding it.',
    input: { query: z.string().min(1).max(1000).describe('Words to look for in theory names and summaries.') },
    output: { results: z.array(RESULT) },
};

export const FETCH_TOOL = {
    name: 'fetch',
    title: 'Fetch a UNIFISIKA theory',
    description: 'Fetch one theory from the UNIFISIKA atlas by the id that search returned (the theory slug). text is the UNIFISIKA API v1 JSON for that theory, unchanged: problem, idea, postulates, gap, equations, variables, people, experiments, open problems, regimes, ToE index, claims, and sources, each with review_status. metadata repeats review_status, evidence status, branch, and license.',
    input: { id: z.string().min(1).max(120).regex(THEORY_SLUG).describe('Theory slug from search.') },
    output: {
        id: z.string(),
        title: z.string(),
        text: z.string(),
        url: z.string(),
        metadata: z.record(z.string(), z.unknown()).optional(),
    },
};

function failure(text) {
    return { content: [{ type: 'text', text }], isError: true };
}

function success(object) {
    // structuredContent plus the same value as a JSON string, as the OpenAI docs ask.
    return { content: [{ type: 'text', text: JSON.stringify(object) }], structuredContent: object };
}

function unreachable(api, error) {
    return failure(`UNIFISIKA API unreachable at ${api.root}: ${error.message}`);
}

// Distinct words worth a separate API query, longest first (the API matches q as one substring).
export function fallbackWords(query) {
    const seen = new Set();
    for (const word of query.toLocaleLowerCase().split(/[^\p{L}\p{N}-]+/u)) {
        if (word.length >= MIN_WORD && word.length <= API_Q_MAX) {
            seen.add(word);
        }
    }

    return [...seen].sort((a, b) => b.length - a.length).slice(0, MAX_FALLBACK_WORDS);
}

async function theoryList(api, q) {
    const response = await api.get('/api/v1/teori', { q, per_halaman: SEARCH_LIMIT });
    if (!response.ok) {
        return { error: response.body };
    }

    return { items: JSON.parse(response.body).data ?? [] };
}

function asResult(item) {
    return { id: item.slug, title: item.name, url: item.url };
}

export async function runSearch(api, { query }) {
    const phrase = query.trim();
    try {
        // 1. The whole query, as the API's own q (one call in the common case).
        if (phrase !== '' && phrase.length <= API_Q_MAX) {
            const { items, error } = await theoryList(api, phrase);
            if (error !== undefined) {
                return failure(error);
            }
            if (items.length > 0) {
                return success({ results: items.slice(0, SEARCH_LIMIT).map(asResult) });
            }
        }

        // 2. No hit for the phrase: up to three of its words, ranked by how many words hit.
        const words = fallbackWords(phrase).filter((w) => w !== phrase.toLocaleLowerCase());
        const hits = new Map();
        for (const word of words) {
            const { items, error } = await theoryList(api, word);
            if (error !== undefined) {
                return failure(error);
            }
            for (const item of items) {
                const hit = hits.get(item.slug) ?? { item, count: 0, order: hits.size };
                hit.count += 1;
                hits.set(item.slug, hit);
            }
        }
        const ranked = [...hits.values()].sort((a, b) => b.count - a.count || a.order - b.order);

        return success({ results: ranked.slice(0, SEARCH_LIMIT).map((h) => asResult(h.item)) });
    } catch (error) {
        return error instanceof SyntaxError
            ? failure(`UNIFISIKA API returned invalid JSON: ${error.message}`)
            : unreachable(api, error);
    }
}

export async function runFetch(api, { id }) {
    let response;
    try {
        response = await api.get(`/api/v1/teori/${encodeURIComponent(id)}`);
    } catch (error) {
        return unreachable(api, error);
    }
    if (!response.ok) {
        return failure(response.body);
    }

    let parsed;
    try {
        parsed = JSON.parse(response.body);
    } catch (error) {
        return failure(`UNIFISIKA API returned invalid JSON: ${error.message}`);
    }
    const data = parsed.data ?? {};
    const meta = parsed.meta ?? {};
    const metadata = {};
    for (const [key, value] of [
        ['review_status', data.review_status],
        ['evidence_status', data.evidence_status],
        ['branch', data.branch],
        ['year_label', data.year_label],
        ['locale', meta.locale],
        ['license', meta.license],
        ['api_version', meta.api_version],
    ]) {
        if (value !== undefined && value !== null) {
            metadata[key] = value;
        }
    }

    return success({ id, title: data.name ?? id, text: response.body, url: data.url ?? '', metadata });
}
