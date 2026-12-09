// The eight MCP tools, each mapped 1:1 to one GET endpoint of API v1
// (table "Server MCP (F-24)" in docs/08_ARCHITECTURE.md). Parameter names are the
// API's own query names so a tool call and an API call read the same; the API stays
// the only place that validates values (enums, limits, known slugs) and answers 422.

import * as z from 'zod';

const THEORY_SLUG = /^[a-z0-9-]+$/;
const VARIABLE_SLUG = /^[A-Za-z0-9-]+$/;

const theorySlug = (what) => z.string().min(1).max(120).regex(THEORY_SLUG).describe(what);

const locale = {
    bahasa: z.enum(['id', 'en']).optional()
        .describe('Response language: id (Indonesian, default) or en. Untranslated text falls back to id and is flagged.'),
};

const paging = {
    halaman: z.number().int().min(1).optional().describe('Page number, starting at 1.'),
    per_halaman: z.number().int().min(1).optional().describe('Items per page (the API caps this).'),
};

const NOTE = 'Returns the UNIFISIKA API v1 JSON envelope {data, meta} unchanged; every item carries review_status and its sources. Report review_status (e.g. unverified) to the user instead of hiding it.';

export const TOOLS = [
    {
        name: 'unifisika_list_branches',
        title: 'List physics branches',
        description: `List the branches (rumpun) of physics with their weight and theory counts. Start here to scope a question. ${NOTE}`,
        input: { ...locale, ...paging },
        path: () => '/api/v1/rumpun',
        query: ['bahasa', 'halaman', 'per_halaman'],
    },
    {
        name: 'unifisika_search_theories',
        title: 'Search theories',
        description: `List theories, optionally filtered by branch slug (rumpun), evidence status (status), pillar (pilar), category (kategori), or a word match on name and summary in both languages (q). Returns a compact list; pick the relevant slugs and call unifisika_get_theory for detail. ${NOTE}`,
        input: {
            rumpun: z.string().max(120).optional().describe('Branch slug from unifisika_list_branches.'),
            status: z.string().max(40).optional().describe('Evidence status filter, as named by the API.'),
            pilar: z.string().max(40).optional().describe('Pillar filter, as named by the API.'),
            kategori: z.string().max(40).optional().describe('Category filter, as named by the API.'),
            q: z.string().max(100).optional().describe('Word to match in theory names and summaries.'),
            ...locale,
            ...paging,
        },
        path: () => '/api/v1/teori',
        query: ['rumpun', 'status', 'pilar', 'kategori', 'q', 'bahasa', 'halaman', 'per_halaman'],
    },
    {
        name: 'unifisika_get_theory',
        title: 'Get theory detail',
        description: `Get one theory in full: problem, idea, postulates, gap, equations, variables, people, experiments, open problems, regimes, ToE index (core profile), claims and sources. ${NOTE}`,
        input: { slug: theorySlug('Theory slug, e.g. from unifisika_search_theories.'), ...locale },
        path: ({ slug }) => `/api/v1/teori/${encodeURIComponent(slug)}`,
        query: ['bahasa'],
    },
    {
        name: 'unifisika_get_relations',
        title: 'Get theory relations',
        description: `Get the relation neighbourhood of a theory: ancestors, descendants, limits, conflicts, and theories linked through shared variables, up to kedalaman hops (1-3, default 1). ${NOTE}`,
        input: {
            slug: theorySlug('Theory slug.'),
            kedalaman: z.number().int().min(1).optional().describe('Depth in hops, 1-3 (default 1).'),
            ...locale,
        },
        path: ({ slug }) => `/api/v1/teori/${encodeURIComponent(slug)}/relasi`,
        query: ['kedalaman', 'bahasa'],
    },
    {
        name: 'unifisika_get_variable',
        title: 'Get variable',
        description: `Get one physical variable or constant: symbol, name, unit, dimension, value, kind, evolution, and the theories that use it. ${NOTE}`,
        input: {
            slug: z.string().min(1).max(120).regex(VARIABLE_SLUG).describe('Variable slug, e.g. from a theory\'s variables list.'),
            ...locale,
        },
        path: ({ slug }) => `/api/v1/variabel/${encodeURIComponent(slug)}`,
        query: ['bahasa'],
    },
    {
        name: 'unifisika_list_open_problems',
        title: 'List open problems',
        description: `List open problems in physics with severity, status, criterion, and the theories involved, optionally for one branch (rumpun). ${NOTE}`,
        input: {
            rumpun: z.string().max(120).optional().describe('Branch slug from unifisika_list_branches.'),
            ...locale,
            ...paging,
        },
        path: () => '/api/v1/masalah',
        query: ['rumpun', 'bahasa', 'halaman', 'per_halaman'],
    },
    {
        name: 'unifisika_find_path',
        title: 'Find path between theories',
        description: `Find the shortest chain of relations between two theories (dari = from, ke = to). Returns {found, nodes, edges}; found=false means no chain exists in the curated graph. ${NOTE}`,
        input: {
            dari: theorySlug('Slug of the starting theory.'),
            ke: theorySlug('Slug of the target theory.'),
            ...locale,
        },
        path: () => '/api/v1/jalur',
        query: ['dari', 'ke', 'bahasa'],
    },
    {
        name: 'unifisika_toe_index',
        title: 'Theory of Everything index',
        description: `Compute the UNIFISIKA ToE index (0-1) with its G, U, R, P components for a set of theories (himpunan: comma-separated slugs, at most 12) or, when himpunan is empty, for the whole-graph baseline. profil selects a weighting profile (unknown falls back to the core profile). This is a curation measure, not a verdict on any theory. ${NOTE}`,
        input: {
            himpunan: z.string().max(2000).optional().describe('Comma-separated theory slugs (max 12). Empty = baseline over all theories.'),
            profil: z.string().max(40).optional().describe('Weighting profile name; default core profile.'),
            ...locale,
        },
        path: () => '/api/v1/indeks',
        query: ['himpunan', 'profil', 'bahasa'],
    },
];
