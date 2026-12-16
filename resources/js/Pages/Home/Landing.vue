<script setup>
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed, nextTick, onBeforeUnmount, onMounted, ref, shallowRef, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import AppShell from '../../Components/AppShell.vue';
import Badge from '../../Components/Badge.vue';
import Button from '../../Components/Button.vue';
import StateBlock from '../../Components/StateBlock.vue';
import { useGraphStore } from '../../stores/graph';
import { nodeColor } from '../../views/palette';
import { createSphere } from '../../views/sphere';

// Beranda (docs/23 F-25, Mode Pembaruan 2026-12-16): bola graf seluruh isi `/graf.json` dari store, empat kartu
// sorotan bergaris ke simpulnya, dan pita statistik. Logika posisi dan isi sorotan: docs/06 P1; tampilan: docs/26
// §Beranda. Server hanya mengirim hitungan yang tidak ada di graf (tokoh, persamaan, sumber, klaim) dan tokoh.
const props = defineProps({
    landing: { type: Object, required: true },
});

const EVIDENCE_TONE = { established: 'ok', partial: 'info', speculative: 'warn', refuted: 'danger' };
const REVIEW_TONE = { verified: 'ok', sourced: 'info', unverified: 'warn' };
const SEVERITY_TONE = { low: 'info', medium: 'warn', high: 'danger' };
const SEVERITY_RANK = { high: 0, medium: 1, low: 2 };
const LEGEND = [
    ['math', '--cat-math'],
    ['classical', '--cat-classical'],
    ['old_quantum', '--cat-old-quantum'],
    ['core_gr', '--cat-core-gr'],
    ['core_qm', '--cat-core-qm'],
    ['extension', '--cat-extension'],
    ['experiment', '--cat-experiment'],
    ['problem', '--cat-problem'],
];
const DOORS = [
    {
        menu: 'explore',
        items: [
            ['/peta', 'map'],
            ['/graf-3d', 'graph3d'],
            ['/waktu', 'timeline'],
            ['/penyatuan', 'tree'],
            ['/tokoh', 'people'],
        ],
    },
    {
        menu: 'variables',
        items: [
            ['/variabel', 'matrix'],
            ['/konstanta', 'cube'],
        ],
    },
    {
        menu: 'analysis',
        items: [
            ['/head-to-head', 'head_to_head'],
            ['/rezim', 'regimes'],
            ['/frontier', 'frontier'],
            ['/konflik', 'conflicts'],
            ['/kandidat', 'candidates'],
            ['/jalur', 'path'],
            ['/tanya', 'ask'],
        ],
    },
];
const ROTATE_MS = 3200;
const EXPERIMENTS_SHOWN = 8;

const page = usePage();
const { t, te, n } = useI18n();
const graph = useGraphStore();

const stage = ref(null);
const slot = ref(null);
const canvas = ref(null);
const cardEls = {};
const sphere = shallowRef(null);
const paused = ref(false);
const step = ref([0, 0, 0, 0]); // teori, masalah, tokoh, eksperimen

const motion = window.matchMedia('(prefers-reduced-motion: reduce)');
const reducedMotion = ref(motion.matches);
const onMotion = (event) => {
    reducedMotion.value = event.matches;
};

const nodes = computed(() => graph.data?.nodes ?? []);
const edges = computed(() => graph.data?.edges ?? []);
const index = computed(() => new Map(nodes.value.map((node, i) => [node.id, i])));
const bySlug = computed(() => new Map(nodes.value.filter((x) => x.kind === 'theory').map((x) => [x.slug, x])));
const degree = computed(() => {
    const d = new Map();
    edges.value.forEach((e) => {
        d.set(e.source, (d.get(e.source) ?? 0) + 1);
        d.set(e.target, (d.get(e.target) ?? 0) + 1);
    });
    return d;
});
const deg = (node) => degree.value.get(node.id) ?? 0;
const neighborsOf = (node, kind) =>
    edges.value
        .filter((e) => (e.source === node.id || e.target === node.id) && (!kind || e.kind === kind))
        .map((e) => nodes.value[index.value.get(e.source === node.id ? e.target : e.source)])
        .filter(Boolean);

// Daftar sorotan (docs/06 P1): teori inti lalu kandidat, masalah menurut keparahan, tokoh berteori, eksperimen tersibuk.
const lists = computed(() => {
    const all = nodes.value;
    const core = all.filter((x) => x.kind === 'theory' && x.category === 'core' && !x.is_candidate).sort((a, b) => deg(b) - deg(a));
    const candidates = all
        .filter((x) => x.kind === 'theory' && x.is_candidate)
        .sort((a, b) => (b.toe_index_inti ?? 0) - (a.toe_index_inti ?? 0));
    const problems = all
        .filter((x) => x.kind === 'problem')
        .sort((a, b) => (SEVERITY_RANK[a.severity] ?? 3) - (SEVERITY_RANK[b.severity] ?? 3) || deg(b) - deg(a));
    const experiments = all
        .filter((x) => x.kind === 'experiment')
        .sort((a, b) => deg(b) - deg(a))
        .slice(0, EXPERIMENTS_SHOWN);
    const people = props.landing.people
        .map((p) => ({ ...p, theories: p.theories.map((slug) => bySlug.value.get(slug)).filter(Boolean) }))
        .filter((p) => p.theories.length);
    return { theories: [...core, ...candidates], problems, people, experiments };
});

const KEYS = ['theories', 'problems', 'people', 'experiments'];
function advance(which, dir) {
    const next = step.value.slice();
    (which === null ? [0, 1, 2, 3] : [which]).forEach((w) => {
        const len = lists.value[KEYS[w]].length;
        if (len) {
            next[w] = (next[w] + dir + len) % len;
        }
    });
    step.value = next;
}
const at = (w) => {
    const list = lists.value[KEYS[w]];
    return list.length ? list[step.value[w] % list.length] : null;
};
const position = (w) => t('landing.spot.position', { n: n(step.value[w] + 1), total: n(lists.value[KEYS[w]].length) });
const fixed = (value) => n(value ?? 0, { minimumFractionDigits: value ? 4 : 0, maximumFractionDigits: 4 });

const cards = computed(() => {
    const out = [];
    const theory = at(0);
    if (theory) {
        out.push({
            key: 'theory',
            side: 'L',
            node: theory,
            ids: [index.value.get(theory.id)],
            token: nodeColor(theory),
            label: t(theory.is_candidate ? 'landing.spot.candidate' : 'landing.spot.theory'),
            pos: position(0),
            name: theory.name,
            year: theory.year_label,
            badges: [
                { tone: EVIDENCE_TONE[theory.evidence_status], text: t(`theory.evidence.${theory.evidence_status}`) },
                { tone: REVIEW_TONE[theory.review_status], text: t(`review.${theory.review_status}`) },
            ],
            text: theory.summary,
            foot:
                theory.toe_index_inti === null || theory.toe_index_inti === undefined
                    ? t('landing.spot.relations', { n: n(deg(theory)) })
                    : t('landing.spot.toe', { value: fixed(theory.toe_index_inti) }),
            card: theory.slug,
        });
    }
    const problem = at(1);
    if (problem) {
        out.push({
            key: 'problem',
            side: 'L',
            node: problem,
            ids: [index.value.get(problem.id)],
            token: nodeColor(problem),
            label: t('landing.spot.problem'),
            pos: position(1),
            name: problem.name,
            badges: [
                { tone: SEVERITY_TONE[problem.severity], text: t(`home.severity.${problem.severity}`) },
                { tone: REVIEW_TONE[problem.review_status], text: t(`review.${problem.review_status}`) },
            ],
            text: problem.description,
            foot: t('landing.spot.problem_links', { n: n(neighborsOf(problem, 'problem').length) }),
            href: `/frontier/${problem.slug}`,
            hrefText: t('landing.spot.detail'),
        });
    }
    const person = at(2);
    if (person) {
        out.push({
            key: 'person',
            side: 'R',
            ids: person.theories.map((x) => index.value.get(x.id)),
            token: nodeColor(person.theories[0]),
            label: t('landing.spot.person'),
            pos: position(2),
            name: person.name,
            badges: [{ tone: REVIEW_TONE[person.review_status], text: t(`review.${person.review_status}`) }],
            linksLabel: t('landing.spot.person_theories'),
            links: person.theories,
            href: `/tokoh/${person.slug}`,
            hrefText: t('landing.spot.profile'),
        });
    }
    const experiment = at(3);
    if (experiment) {
        const tested = neighborsOf(experiment, 'experiment').filter((x) => x.kind === 'theory');
        out.push({
            key: 'experiment',
            side: 'R',
            node: experiment,
            ids: [index.value.get(experiment.id)],
            token: nodeColor(experiment),
            label: t('landing.spot.experiment'),
            pos: position(3),
            name: experiment.name,
            year: experiment.year_label,
            badges: [{ tone: REVIEW_TONE[experiment.review_status], text: t(`review.${experiment.review_status}`) }],
            text: experiment.result || experiment.summary,
            linksLabel: t('landing.spot.tests'),
            links: tested.slice(0, 3),
        });
    }
    return out;
});
const leftCards = computed(() => cards.value.filter((c) => c.side === 'L'));
const rightCards = computed(() => cards.value.filter((c) => c.side === 'R'));
const columns = computed(() => [
    { side: 'L', cards: leftCards.value },
    { side: 'R', cards: rightCards.value },
]);

// Pita statistik: angka graf dari store, angka basis data dari server (docs/06 P1).
const stats = computed(() => {
    if (!graph.data) {
        return null;
    }
    const all = nodes.value;
    const theories = all.filter((x) => x.kind === 'theory');
    const count = (list, key) => list.reduce((m, x) => ((m[x[key]] = (m[x[key]] ?? 0) + 1), m), {});
    const review = count(all, 'review_status');
    const evidence = count(theories, 'evidence_status');
    const perBranch = count(theories, 'branch');
    const branches = graph.data.branches
        .map((b) => ({ slug: b.slug, name: b.name, total: perBranch[b.slug] ?? 0 }))
        .sort((a, b) => b.total - a.total);
    const top = Math.max(1, ...branches.map((b) => b.total));
    const seg = (part, total, tone, text) => ({ tone, text, value: n(part ?? 0), width: `${((part ?? 0) / Math.max(1, total)) * 100}%` });
    const edgeTypes = Object.entries(count(edges.value, 'type')).sort((a, b) => b[1] - a[1]);
    const edgeLabel = (type) => ['relation', 'outcome', 'problem_role'].map((g) => `${g}.${type}`).find((key) => te(key));
    const c = props.landing.counts;
    return {
        nodes: all.length,
        branchCount: graph.data.branches.length,
        tiles: [
            [theories.length, 'theories'],
            [all.filter((x) => x.kind === 'experiment').length, 'experiments'],
            [all.filter((x) => x.kind === 'problem').length, 'problems'],
            [edges.value.length, 'relations'],
            [graph.data.variables.length, 'variables'],
            [c.equations, 'equations'],
            [c.people, 'people'],
            [c.sources, 'sources'],
            [c.claims, 'claims'],
        ].map(([value, key]) => ({ key, value: n(value), label: t(`landing.stats.${key}`) })),
        bars: [
            {
                key: 'review',
                title: t('landing.stats.review_title'),
                total: t('landing.stats.nodes', { n: n(all.length) }),
                segs: ['verified', 'sourced', 'unverified'].map((s) => seg(review[s], all.length, REVIEW_TONE[s], t(`review.${s}`))),
            },
            {
                key: 'evidence',
                title: t('landing.stats.evidence_title'),
                total: t('landing.stats.theories_n', { n: n(theories.length) }),
                segs: ['established', 'partial', 'speculative', 'refuted']
                    .filter((s) => evidence[s])
                    .map((s) => seg(evidence[s], theories.length, EVIDENCE_TONE[s], t(`theory.evidence.${s}`))),
            },
        ],
        branches: branches.map((b) => ({ ...b, value: n(b.total), width: `${(b.total / top) * 100}%` })),
        candidates: theories
            .filter((x) => x.is_candidate)
            .sort((a, b) => (b.toe_index_inti ?? 0) - (a.toe_index_inti ?? 0))
            .map((x) => ({ slug: x.slug, name: x.name, review: x.review_status, value: fixed(x.toe_index_inti) })),
        edgeTypes: edgeTypes.map(([type, total]) => ({ type, value: n(total), label: edgeLabel(type) ? t(edgeLabel(type)) : type })),
    };
});

const canvasLabel = computed(() => t('landing.canvas_label', { nodes: n(nodes.value.length), edges: n(edges.value.length) }));
const empty = computed(() => graph.status === 'ready' && !nodes.value.length);

function setCardEl(key, el) {
    if (el) {
        cardEls[key] = el;
    } else {
        delete cardEls[key];
    }
}
function pushSpots() {
    sphere.value?.setSpots(
        cards.value.map((c) => ({ el: cardEls[c.key], side: c.side, ids: c.ids.filter((i) => i !== undefined), token: c.token })),
    );
}

let timer = 0;
let turn = 0;
function startTimer() {
    clearInterval(timer);
    timer = setInterval(() => {
        if (!paused.value && !reducedMotion.value) {
            advance(turn++ % 4, 1);
        }
    }, ROTATE_MS);
}

onMounted(() => {
    graph.ensure(page.props.locale);
    motion.addEventListener('change', onMotion);
    sphere.value = createSphere({
        stage: stage.value,
        slot: slot.value,
        canvas: canvas.value,
        reducedMotion: reducedMotion.value,
        onPick: (node) => {
            if (node.kind === 'theory') {
                graph.openCard(node.slug);
            }
        },
    });
    startTimer();
});

onBeforeUnmount(() => {
    clearInterval(timer);
    motion.removeEventListener('change', onMotion);
    sphere.value?.destroy();
});

watch(
    () => graph.data,
    (data) => {
        if (data && sphere.value) {
            sphere.value.setGraph(
                data.nodes,
                data.edges,
                data.branches.map((b) => b.slug),
            );
            nextTick(pushSpots);
        }
    },
    { immediate: true },
);
watch(cards, () => nextTick(pushSpots));
watch(paused, (value) => sphere.value?.setPaused(value));
watch(reducedMotion, (value) => sphere.value?.setReducedMotion(value));
</script>

<template>
    <Head :title="t('landing.title')" />
    <AppShell>
        <div class="landing">
            <header class="hero">
                <p v-if="stats" class="hero__summary">
                    {{ t('landing.summary', { nodes: n(stats.nodes), edges: n(edges.length), branches: n(stats.branchCount) }) }}
                </p>
                <h1 class="hero__brand name-serif">{{ t('app.name') }}</h1>
                <!-- Kalimat pembuka (docs/26 §Gaya Jenkins): pembuka tebal, lanjutan reguler. -->
                <p class="hero__lead">
                    <span class="hero__lead-strong">{{ t('landing.lead') }}</span>
                    {{ ' ' }}<span>{{ t('landing.rest') }}</span>
                </p>
                <p class="hero__tagline">{{ t('app.tagline') }}</p>
                <div class="hero__actions">
                    <Link href="/graf-3d" class="admin-action admin-action--primary">{{ t('landing.explore') }}</Link>
                    <Link href="/head-to-head" class="admin-action">{{ t('landing.head_to_head') }}</Link>
                </div>
            </header>

            <section ref="stage" class="stage">
                <canvas ref="canvas" class="stage__canvas" role="img" :aria-label="canvasLabel"></canvas>

                <div v-for="column in columns" :key="column.side" class="stage__col" :class="`stage__col--${column.side}`">
                    <article v-for="card in column.cards" :key="card.key" :ref="(el) => setCardEl(card.key, el)" class="spot">
                        <p class="spot__head">
                            <span class="spot__dot" :style="{ '--dot': `var(${card.token})` }"></span>
                            <span class="spot__label">{{ card.label }}</span>
                            <span class="spot__pos">{{ card.pos }}</span>
                        </p>
                        <h2 class="spot__name name-serif">{{ card.name }}</h2>
                        <p class="spot__badges">
                            <span v-if="card.year" class="spot__year">{{ card.year }}</span>
                            <Badge v-for="b in card.badges" :key="b.text" :tone="b.tone">{{ b.text }}</Badge>
                        </p>
                        <p v-if="card.text" class="spot__text">{{ card.text }}</p>
                        <p v-if="card.links?.length" class="spot__links">
                            <span class="spot__links-label">{{ card.linksLabel }}</span>
                            <template v-for="(theory, i) in card.links" :key="theory.slug">
                                <button type="button" class="link u-link spot__link" @click="graph.openCard(theory.slug)">
                                    {{ theory.name }}</button><span v-if="i < card.links.length - 1">, </span>
                            </template>
                        </p>
                        <p v-if="card.foot || card.card || card.href" class="spot__foot">
                            <span>{{ card.foot }}</span>
                            <button v-if="card.card" type="button" class="link u-link" @click="graph.openCard(card.card)">
                                {{ t('landing.spot.open_card') }}
                            </button>
                            <Link v-else-if="card.href" :href="card.href">{{ card.hrefText }}</Link>
                        </p>
                    </article>
                </div>

                <div ref="slot" class="stage__slot">
                    <StateBlock v-if="graph.status === 'loading' || graph.status === 'idle'" kind="loading" />
                    <StateBlock
                        v-else-if="graph.status === 'error'"
                        kind="error"
                        :message="t('landing.graph_error')"
                        @retry="graph.retry()"
                    />
                    <StateBlock v-else-if="empty" kind="empty" :message="t('landing.empty')" />
                </div>

                <div class="stage__controls">
                    <Button variant="secondary" :aria-label="t('landing.prev')" @click="advance(null, -1)">‹</Button>
                    <Button variant="secondary" :aria-pressed="paused" @click="paused = !paused">{{
                        paused ? t('landing.play') : t('landing.pause')
                    }}</Button>
                    <Button variant="secondary" :aria-label="t('landing.next')" @click="advance(null, 1)">›</Button>
                    <span class="stage__hint">{{ t('landing.hint') }}</span>
                </div>
            </section>

            <ul class="legend">
                <li v-for="[key, token] in LEGEND" :key="key">
                    <span class="spot__dot" :style="{ '--dot': `var(${token})` }"></span>{{ t(`landing.legend.${key}`) }}
                </li>
            </ul>

            <section v-if="stats" class="band" aria-labelledby="landing-stats">
                <div class="band__head">
                    <h2 id="landing-stats" class="band__title">{{ t('landing.stats.title') }}</h2>
                    <span class="muted">{{ t('landing.stats.note') }}</span>
                </div>

                <dl class="tiles">
                    <div v-for="tile in stats.tiles" :key="tile.key" class="tile">
                        <dt class="tile__label">{{ tile.label }}</dt>
                        <dd class="tile__value">{{ tile.value }}</dd>
                    </div>
                </dl>

                <div class="panels">
                    <div class="panel">
                        <div v-for="bar in stats.bars" :key="bar.key" class="bar">
                            <p class="panel__head">
                                <strong>{{ bar.title }}</strong><span class="muted">{{ bar.total }}</span>
                            </p>
                            <p class="bar__track" aria-hidden="true">
                                <span
                                    v-for="s in bar.segs"
                                    :key="s.text"
                                    class="bar__seg"
                                    :class="`tone--${s.tone}`"
                                    :style="{ width: s.width }"
                                ></span>
                            </p>
                            <ul class="bar__legend">
                                <li v-for="s in bar.segs" :key="s.text">
                                    <span class="bar__key" :class="`tone--${s.tone}`"></span><strong>{{ s.value }}</strong> {{ s.text }}
                                </li>
                            </ul>
                        </div>
                        <p class="muted">{{ t('landing.stats.unverified_note') }}</p>
                    </div>

                    <div class="panel">
                        <p class="panel__head">
                            <strong>{{ t('landing.stats.branches_title') }}</strong><span class="muted">{{
                                t('landing.stats.branches_n', { n: n(stats.branchCount) })
                            }}</span>
                        </p>
                        <ul class="branches">
                            <li v-for="b in stats.branches" :key="b.slug" class="branch">
                                <span class="branch__name">{{ b.name }}</span>
                                <span class="branch__track" aria-hidden="true"
                                    ><span class="branch__fill" :style="{ width: b.width }"></span
                                ></span>
                                <span class="branch__value">{{ b.value }}</span>
                            </li>
                        </ul>
                    </div>

                    <div class="panel-stack">
                        <div class="panel">
                            <p class="panel__head">
                                <strong>{{ t('landing.stats.candidates_title') }}</strong><span class="muted">{{
                                    t('landing.stats.candidates_hint')
                                }}</span>
                            </p>
                            <StateBlock v-if="!stats.candidates.length" kind="empty" :message="t('landing.stats.candidates_empty')" />
                            <ul v-else class="candidates">
                                <li v-for="c in stats.candidates" :key="c.slug" class="candidate">
                                    <Link :href="`/kandidat/${c.slug}`" class="name-serif">{{ c.name }}</Link>
                                    <Badge v-if="c.review === 'unverified'" tone="warn">{{ t('review.unverified') }}</Badge>
                                    <strong class="candidate__value">{{ c.value }}</strong>
                                </li>
                            </ul>
                        </div>
                        <div class="panel">
                            <p class="panel__head">
                                <strong>{{ t('landing.stats.edge_types') }}</strong>
                            </p>
                            <ul class="edge-types">
                                <li v-for="e in stats.edgeTypes" :key="e.type">
                                    <strong>{{ e.value }}</strong> {{ e.label }}
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>

                <nav class="doors" :aria-label="t('landing.stats.doors')">
                    <h2 class="doors__title">{{ t('landing.stats.doors') }}</h2>
                    <div v-for="door in DOORS" :key="door.menu" class="doors__row">
                        <span class="doors__menu">{{ t(`nav.${door.menu}`) }}</span>
                        <Link v-for="[href, key] in door.items" :key="href" :href="href" class="chip">{{ t(`nav.${key}`) }}</Link>
                    </div>
                </nav>
            </section>
        </div>
    </AppShell>
</template>

<style scoped>
.landing {
    display: grid;
    gap: var(--sp-5);
}
.muted {
    margin: 0;
    color: var(--mut);
    font-size: var(--fs-1);
    line-height: var(--lh-body);
}

/* Pita pembuka beranda (docs/26 §Gaya Jenkins): rata tengah di atas --bg. */
.hero {
    display: grid;
    justify-items: center;
    gap: var(--sp-3);
    text-align: center;
}
.hero__summary {
    margin: 0;
    color: var(--mut);
    font-size: var(--fs-1);
}
.hero__brand {
    margin: 0;
    font-weight: var(--fw-title);
    font-size: var(--fs-display);
    line-height: var(--lh-title);
}
.hero__lead {
    margin: 0;
    font-size: var(--fs-4);
    line-height: var(--lh-title);
}
.hero__lead-strong {
    font-weight: var(--fw-title);
}
.hero__tagline {
    margin: 0;
    color: var(--mut);
    font-size: var(--fs-3);
}
.hero__actions {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    gap: var(--sp-2);
    margin-top: var(--sp-2);
}
.hero__actions .admin-action + .admin-action {
    margin-left: 0;
}

/* Panggung: kartu kiri | bola | kartu kanan; kanvas menutupi seluruh panggung agar garis bisa ditarik ke kartu. */
.stage {
    position: relative;
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 2fr) minmax(0, 1fr);
    grid-template-areas:
        'left sphere right'
        'controls controls controls';
    align-items: center;
    gap: var(--sp-4) var(--sp-5);
}
.stage__canvas {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    cursor: grab;
    touch-action: pan-y;
}
.stage__col {
    position: relative;
    display: grid;
    gap: var(--sp-4);
    pointer-events: none;
}
.stage__col--L {
    grid-area: left;
}
.stage__col--R {
    grid-area: right;
}
.stage__slot {
    grid-area: sphere;
    display: grid;
    place-items: center;
    min-height: calc(var(--node-h) * 11);
    pointer-events: none;
}
.stage__slot > * {
    pointer-events: auto;
}
.stage__controls {
    grid-area: controls;
    position: relative;
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: center;
    gap: var(--sp-2);
}
.stage__hint {
    color: var(--mut);
    font-size: var(--fs-1);
}

.spot {
    display: grid;
    gap: var(--sp-2);
    padding: var(--sp-4);
    border: var(--bw);
    border-radius: var(--r-card);
    background: var(--card);
    pointer-events: auto;
}
.spot__head {
    display: flex;
    align-items: center;
    gap: var(--sp-2);
    margin: 0;
    color: var(--mut);
    font-size: var(--fs-1);
}
.spot__dot {
    display: inline-block;
    flex: none;
    width: var(--sp-3);
    height: var(--sp-3);
    margin-right: var(--sp-2);
    border-radius: var(--r-pill);
    background: var(--dot);
}
.spot__head .spot__dot {
    margin-right: 0;
}
.spot__label {
    color: var(--ink);
    font-weight: var(--fw-semibold);
}
.spot__pos {
    margin-left: auto;
    font-variant-numeric: tabular-nums;
}
.spot__name {
    margin: 0;
    font-weight: var(--fw-title);
    font-size: var(--fs-4);
    line-height: var(--lh-title);
}
.spot__badges {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: var(--sp-1) var(--sp-2);
    margin: 0;
}
.spot__year {
    color: var(--mut);
    font-size: var(--fs-1);
}
.spot__text {
    display: -webkit-box;
    margin: 0;
    overflow: hidden;
    font-size: var(--fs-2);
    line-height: var(--lh-body);
    -webkit-line-clamp: 4;
    -webkit-box-orient: vertical;
}
.spot__links {
    margin: 0;
    font-size: var(--fs-2);
    line-height: var(--lh-body);
}
.spot__links-label {
    margin-right: var(--sp-1);
    color: var(--mut);
}
/* Tombol yang berperan sebagai tautan (docs/26 §Tautan): tanpa bingkai tombol, warna --acc. */
.link {
    padding: 0;
    border: 0;
    background: transparent;
    color: var(--acc);
    font: inherit;
    text-align: left;
    cursor: pointer;
}
.spot__link {
    font-family: var(--font-title);
}
.spot__foot {
    display: flex;
    justify-content: space-between;
    gap: var(--sp-2);
    margin: 0;
    padding-top: var(--sp-2);
    border-top: var(--bw);
    color: var(--mut);
    font-size: var(--fs-1);
}

.legend {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    gap: var(--sp-2) var(--sp-5);
    margin: 0;
    padding: 0;
    color: var(--mut);
    font-size: var(--fs-1);
    list-style: none;
}
.legend li {
    display: inline-flex;
    align-items: center;
}

/* Pita statistik di atas isian --card (docs/26 §Beranda). */
.band {
    display: grid;
    gap: var(--sp-5);
    padding: var(--sp-6) var(--sp-5);
    border: var(--bw);
    border-radius: var(--r-card);
    background: var(--card);
}
.band__head {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    align-items: baseline;
    gap: var(--sp-3);
}
.band__title {
    margin: 0;
    font-size: var(--fs-5);
    line-height: var(--lh-title);
}
.tiles {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(calc(var(--node-w) * 0.55), 1fr));
    gap: var(--sp-3);
    margin: 0;
}
.tile {
    display: flex;
    flex-direction: column-reverse;
    justify-content: flex-end;
    padding: var(--sp-3) var(--sp-4);
    border: var(--bw);
    border-radius: var(--r-card);
    background: var(--bg);
}
.tile__label {
    color: var(--mut);
    font-size: var(--fs-1);
}
.tile__value {
    margin: 0;
    font-size: var(--fs-5);
    font-weight: var(--fw-title);
    line-height: var(--lh-title);
    font-variant-numeric: tabular-nums;
}
.panels {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: var(--sp-4);
    align-items: start;
}
.panel-stack {
    display: grid;
    gap: var(--sp-4);
}
.panel {
    display: grid;
    gap: var(--sp-3);
    padding: var(--sp-4);
    border: var(--bw);
    border-radius: var(--r-card);
    background: var(--bg);
}
.panel__head {
    display: flex;
    justify-content: space-between;
    align-items: baseline;
    gap: var(--sp-2);
    margin: 0;
    font-size: var(--fs-3);
}
.bar {
    display: grid;
    gap: var(--sp-2);
}
.bar__track {
    display: flex;
    gap: var(--sp-1);
    height: var(--sp-3);
    margin: 0;
    overflow: hidden;
    border-radius: var(--r-pill);
    background: var(--line);
}
.bar__seg {
    display: block;
    height: 100%;
}
.bar__legend,
.branches,
.candidates,
.edge-types {
    display: flex;
    flex-wrap: wrap;
    gap: var(--sp-1) var(--sp-4);
    margin: 0;
    padding: 0;
    font-size: var(--fs-1);
    color: var(--mut);
    list-style: none;
}
.bar__legend strong,
.edge-types strong {
    color: var(--ink);
}
.bar__legend li {
    display: inline-flex;
    align-items: center;
    gap: var(--sp-1);
}
.bar__key {
    display: inline-block;
    width: var(--sp-3);
    height: var(--sp-3);
    border-radius: var(--sp-1);
}
.tone--ok {
    background: var(--ok);
}
.tone--info {
    background: var(--info);
}
.tone--warn {
    background: var(--warn);
}
.tone--danger {
    background: var(--danger);
}
.branches,
.candidates {
    display: grid;
    gap: var(--sp-2);
}
.branch {
    display: grid;
    grid-template-columns: minmax(0, 11fr) minmax(0, 9fr) calc(var(--sp-6));
    align-items: center;
    gap: var(--sp-2);
}
.branch__name {
    overflow: hidden;
    color: var(--ink);
    white-space: nowrap;
    text-overflow: ellipsis;
}
.branch__track {
    height: var(--sp-2);
    overflow: hidden;
    border-radius: var(--r-pill);
    background: var(--line);
}
.branch__fill {
    display: block;
    height: 100%;
    border-radius: var(--r-pill);
    background: var(--acc);
}
.branch__value {
    text-align: right;
    font-variant-numeric: tabular-nums;
}
.candidate {
    display: flex;
    flex-wrap: wrap;
    align-items: baseline;
    gap: var(--sp-2);
    padding-top: var(--sp-2);
    border-top: var(--bw);
    font-size: var(--fs-2);
}
.candidate__value {
    margin-left: auto;
    color: var(--ink);
    font-variant-numeric: tabular-nums;
}
.doors {
    display: grid;
    gap: var(--sp-3);
}
.doors__title {
    margin: 0;
    font-size: var(--fs-4);
}
.doors__row {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: var(--sp-2);
}
.doors__menu {
    min-width: calc(var(--sp-6) * 3);
    color: var(--mut);
    font-size: var(--fs-1);
    font-weight: var(--fw-semibold);
}
/* Chip tautan (docs/26 §Gaya Jenkins: chip aktif = isian --acc-tint, teks --acc). */
.chip {
    display: inline-flex;
    align-items: center;
    min-height: var(--hit);
    padding: 0 var(--sp-3);
    border: var(--bw-size) solid transparent;
    border-radius: var(--r-pill);
    background: var(--acc-tint);
    color: var(--acc);
    font-size: var(--fs-1);
    text-decoration: none;
    transition: border-color var(--t-hover);
}
.chip:hover {
    border-color: var(--acc);
}

/* 980 px ke bawah: bola di atas, kartu dua kolom di bawahnya, tanpa garis penghubung (docs/26 §Beranda). */
@media (max-width: 980px) {
    .stage {
        grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
        grid-template-areas:
            'sphere sphere'
            'controls controls'
            'left right';
    }
    .stage__slot {
        min-height: calc(var(--node-h) * 8);
    }
    .panels {
        grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
    }
}
@media (max-width: 600px) {
    .hero__brand {
        font-size: var(--fs-6);
    }
    .stage {
        grid-template-columns: minmax(0, 1fr);
        grid-template-areas:
            'sphere'
            'controls'
            'left'
            'right';
    }
    .stage__slot {
        min-height: calc(var(--node-h) * 6);
    }
    .band {
        padding: var(--sp-5) var(--sp-3);
    }
    .panels {
        grid-template-columns: minmax(0, 1fr);
    }
}
</style>
