// HTTP client for the UNIFISIKA read-only API v1 (docs/08_ARCHITECTURE.md).
// It only ever issues GET requests and hands the response body back untouched:
// the MCP layer must not summarise, reshape, or re-serialise API data (docs/20 #16).

const DEFAULT_TIMEOUT_MS = 15000;

export function normalizeBaseUrl(raw) {
    if (typeof raw !== 'string' || raw.trim() === '') {
        throw new Error('UNIFISIKA_API_URL is not set (example: https://unifisika.example or http://127.0.0.1:8000).');
    }
    let url;
    try {
        url = new URL(raw.trim());
    } catch {
        throw new Error(`UNIFISIKA_API_URL is not a valid URL: ${raw}`);
    }
    if (url.protocol !== 'https:' && url.protocol !== 'http:') {
        throw new Error(`UNIFISIKA_API_URL must use http or https, got ${url.protocol}`);
    }
    if (url.search || url.hash) {
        throw new Error('UNIFISIKA_API_URL must not contain a query string or fragment.');
    }
    return url.origin + url.pathname.replace(/\/+$/, '');
}

export function createApiClient({ baseUrl, fetchImpl = globalThis.fetch, timeoutMs = DEFAULT_TIMEOUT_MS }) {
    const root = normalizeBaseUrl(baseUrl);

    return {
        root,
        async get(path, query = {}) {
            const url = new URL(root + path);
            for (const [key, value] of Object.entries(query)) {
                if (value !== undefined && value !== null && value !== '') {
                    url.searchParams.set(key, String(value));
                }
            }
            const response = await fetchImpl(url.toString(), {
                method: 'GET',
                headers: { Accept: 'application/json' },
                signal: AbortSignal.timeout(timeoutMs),
            });
            const body = await response.text();

            return { ok: response.ok, status: response.status, body, url: url.toString() };
        },
    };
}
