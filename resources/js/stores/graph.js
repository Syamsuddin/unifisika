import { defineStore } from 'pinia';
import { computed, ref, shallowRef } from 'vue';

// Satu-satunya salinan graf di klien (docs/08, docs/12): /graf.json diambil sekali per locale,
// semua view dan kartu teori membaca proyeksi dari sini.
export const useGraphStore = defineStore('graph', () => {
    const data = shallowRef(null);
    const status = ref('idle'); // idle | loading | ready | error
    const locale = ref(null);
    const openSlug = ref(null);
    const details = new Map();
    let inflight = null;

    async function ensure(wanted) {
        if (status.value === 'ready' && locale.value === wanted) {
            return;
        }
        if (inflight && locale.value === wanted) {
            return inflight;
        }
        locale.value = wanted;
        status.value = 'loading';
        details.clear();
        const request = fetch('/graf.json', { headers: { Accept: 'application/json' } })
            .then((response) => {
                if (!response.ok) {
                    throw new Error(String(response.status));
                }
                return response.json();
            })
            .then((json) => {
                if (inflight !== request) {
                    return;
                }
                data.value = json;
                status.value = 'ready';
            })
            .catch(() => {
                if (inflight === request) {
                    status.value = 'error';
                }
            })
            .finally(() => {
                if (inflight === request) {
                    inflight = null;
                }
            });
        inflight = request;
        return request;
    }

    // Locale berganti di server → muat ulang hanya bila graf sudah pernah dipakai halaman ini.
    function followLocale(wanted) {
        if (status.value !== 'idle' && locale.value !== wanted) {
            ensure(wanted);
        }
    }

    function retry() {
        status.value = 'idle';
        return ensure(locale.value);
    }

    // Bagian berat kartu (isi panjang, persamaan, sumber, status tinjauan) dari /teori/{slug}.
    async function fetchDetail(slug) {
        if (details.has(slug)) {
            return details.get(slug);
        }
        const response = await fetch(`/teori/${encodeURIComponent(slug)}`, { headers: { Accept: 'application/json' } });
        if (!response.ok) {
            throw new Error(String(response.status));
        }
        const detail = await response.json();
        details.set(slug, detail);
        return detail;
    }

    function openCard(slug) {
        openSlug.value = slug;
    }

    function closeCard() {
        openSlug.value = null;
    }

    const nodeById = computed(() => new Map((data.value?.nodes ?? []).map((n) => [n.id, n])));
    const branchBySlug = computed(() => new Map((data.value?.branches ?? []).map((b) => [b.slug, b])));
    const variableBySlug = computed(() => new Map((data.value?.variables ?? []).map((v) => [v.slug, v])));

    const edgesByNode = computed(() => {
        const map = new Map();
        for (const edge of data.value?.edges ?? []) {
            for (const end of [edge.source, edge.target]) {
                if (!map.has(end)) {
                    map.set(end, []);
                }
                map.get(end).push(edge);
            }
        }
        return map;
    });

    const usagesByTheory = computed(() => groupBy(data.value?.usages ?? [], (u) => u.theory));
    const theoriesByVariable = computed(() => groupBy(data.value?.usages ?? [], (u) => u.variable));

    return {
        data,
        status,
        locale,
        openSlug,
        ensure,
        followLocale,
        retry,
        fetchDetail,
        openCard,
        closeCard,
        nodeById,
        branchBySlug,
        variableBySlug,
        edgesByNode,
        usagesByTheory,
        theoriesByVariable,
    };
});

function groupBy(items, key) {
    const map = new Map();
    for (const item of items) {
        const k = key(item);
        if (!map.has(k)) {
            map.set(k, []);
        }
        map.get(k).push(item);
    }
    return map;
}
