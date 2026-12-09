import cytoscape from 'cytoscape';

// Adaptor gambar peta relasi (docs/12 `views/`). Semua warna, ukuran, dan huruf dibaca dari token
// CSS saat dibuat dan setiap kali tema berganti (docs/26); tidak ada nilai visual literal di sini.

// Pola garis per tipe tepi (docs/26 §Pemetaan makna → token). `dash` = panjang garis-celah.
// involves/addresses/enabled_by: keputusan pemilik 2026-12-05, dicatat di docs/26.
export const EDGE_STYLE = {
    inherits: { color: '--mut' },
    math_prerequisite: { color: '--cat-math', dash: [6, 4] },
    challenges: { color: '--cat-experiment', dash: [3, 3] },
    tests: { color: '--cat-experiment', dash: [3, 3] },
    refutes: { color: '--cat-experiment', dash: [3, 3] },
    motivates: { color: '--cat-experiment', dash: [3, 3] },
    enabled_by: { color: '--cat-experiment', dash: [3, 3] },
    limit_of: { color: '--cat-classical', dash: [1, 4] },
    unifies: { color: '--data-emph', width: 2.5 },
    conflicts_with: { color: '--danger', dash: [8, 3] },
    involves: { color: '--cat-problem', dash: [3, 3] },
    addresses: { color: '--cat-problem', dash: [3, 3] },
};

const NODE_COLORS = [
    '--cat-math',
    '--cat-classical',
    '--cat-old-quantum',
    '--cat-core-gr',
    '--cat-core-qm',
    '--cat-extension',
    '--cat-experiment',
    '--cat-problem',
];

// Kategori core diisi penuh dengan warna pilarnya; lainnya hanya garis tepi (docs/26).
// Core berpilar `shared` memakai --cat-core-gr, sama seperti TheoryCard.
export function nodeColor(node) {
    if (node.kind === 'experiment') {
        return '--cat-experiment';
    }
    if (node.kind === 'problem') {
        return '--cat-problem';
    }
    if (node.category === 'core') {
        return node.pillar === 'qm' ? '--cat-core-qm' : '--cat-core-gr';
    }
    return `--cat-${String(node.category).replace('_', '-')}`;
}

const colorClass = (token) => `c${token.slice(1)}`;

function readTokens() {
    const css = getComputedStyle(document.documentElement);
    const tok = (name) => css.getPropertyValue(name).trim();
    const px = (name) => parseFloat(tok(name));
    return { tok, px };
}

function stylesheet() {
    const { tok, px } = readTokens();
    const nodeW = px('--node-w');
    const focus = parseFloat(tok('--focus-ring'));
    const line = px('--bw-size');

    return [
        {
            selector: 'node',
            style: {
                shape: 'round-rectangle',
                width: nodeW,
                height: px('--node-h'),
                'corner-radius': px('--node-r'),
                'background-color': tok('--card'),
                'border-width': line,
                'border-color': tok('--line'),
                label: 'data(label)',
                color: tok('--ink'),
                'font-family': tok('--font-body'),
                'font-size': px('--fs-1'),
                'font-weight': tok('--fw-medium'),
                'line-height': tok('--lh-title'),
                'text-wrap': 'wrap',
                'text-max-width': nodeW - 2 * px('--sp-3'),
                'text-valign': 'center',
                'text-halign': 'center',
                'overlay-opacity': 0,
            },
        },
        ...NODE_COLORS.map((token) => ({ selector: `node.${colorClass(token)}`, style: { 'border-color': tok(token) } })),
        ...NODE_COLORS.map((token) => ({
            selector: `node.is-filled.${colorClass(token)}`,
            style: { 'background-color': tok(token), color: tok('--card') },
        })),
        {
            selector: 'edge',
            style: {
                width: line,
                'curve-style': 'bezier',
                'line-color': tok('--mut'),
                'target-arrow-shape': 'triangle',
                'target-arrow-color': tok('--mut'),
                'overlay-opacity': 0,
            },
        },
        ...Object.entries(EDGE_STYLE).map(([type, s]) => ({
            selector: `edge.t-${type}`,
            style: {
                'line-color': tok(s.color),
                'target-arrow-color': tok(s.color),
                'line-style': s.dash ? 'dashed' : 'solid',
                ...(s.dash ? { 'line-dash-pattern': s.dash } : {}),
                ...(s.width ? { width: s.width } : {}),
            },
        })),
        // Redup = warna garis netral, bukan transparansi (token tak punya nilai opasitas).
        {
            selector: 'node.is-dim',
            style: { 'border-color': tok('--line'), 'background-color': tok('--card'), color: tok('--mut') },
        },
        { selector: 'edge.is-dim', style: { 'line-color': tok('--line'), 'target-arrow-color': tok('--line') } },
        { selector: 'node.is-selected', style: { 'border-width': focus, 'border-color': tok('--data-emph') } },
        { selector: 'edge.is-selected', style: { width: focus } },
        { selector: '.is-hidden', style: { display: 'none' } },
    ];
}

function positions(nodes) {
    const { px } = readTokens();
    const stepX = px('--node-w') + px('--sp-5');
    const stepY = px('--node-h') + px('--sp-6');
    const placed = nodes.filter((n) => n.map_col !== null && n.map_row !== null);
    const lastRow = placed.reduce((max, n) => Math.max(max, n.map_row), -1);
    const columns = Math.max(
        1,
        placed.reduce((max, n) => Math.max(max, n.map_col + 1), 0),
    );
    let overflow = 0;
    const map = {};
    // Tata letak preset dari map_col/map_row bila ada (docs/23 F-02); sisanya berjajar di bawah.
    for (const n of nodes) {
        if (n.map_col !== null && n.map_row !== null) {
            map[n.id] = { x: n.map_col * stepX, y: n.map_row * stepY };
        } else {
            const row = lastRow + 2 + Math.floor(overflow / columns);
            map[n.id] = { x: (overflow % columns) * stepX, y: row * stepY };
            overflow += 1;
        }
    }
    return map;
}

function elements(nodes, edges) {
    const place = positions(nodes);
    return [
        ...nodes.map((n) => ({
            group: 'nodes',
            data: { id: n.id, label: n.name },
            position: place[n.id],
            classes: [colorClass(nodeColor(n)), n.category === 'core' ? 'is-filled' : ''].filter(Boolean),
        })),
        ...edges.map((e) => ({
            group: 'edges',
            data: { id: e.id, source: e.source, target: e.target },
            classes: [`t-${e.type}`],
        })),
    ];
}

/**
 * @param {HTMLElement} container
 * @param {{ nodes: object[], edges: object[], onNodeTap: Function, onEdgeTap: Function, onBackgroundTap: Function }} options
 */
export function createRelationMap(container, { nodes, edges, onNodeTap, onEdgeTap, onBackgroundTap }) {
    const cy = cytoscape({
        container,
        elements: elements(nodes, edges),
        style: stylesheet(),
        layout: { name: 'preset', fit: true, padding: readTokens().px('--sp-6') },
        minZoom: 0.15,
        maxZoom: 2.5,
        boxSelectionEnabled: false,
        autounselectify: true,
    });

    cy.on('tap', 'node', (event) => onNodeTap(event.target.id()));
    cy.on('tap', 'edge', (event) => onEdgeTap(event.target.id()));
    cy.on('tap', (event) => {
        if (event.target === cy) {
            onBackgroundTap();
        }
    });

    // Tema berganti lewat preferensi sistem atau atribut data-theme → baca ulang token.
    const restyle = () => cy.style(stylesheet());
    const media = window.matchMedia('(prefers-color-scheme: dark)');
    media.addEventListener('change', restyle);
    const observer = new MutationObserver(restyle);
    observer.observe(document.documentElement, { attributes: true, attributeFilter: ['data-theme'] });
    // Lebar wadah berubah (jendela, breakpoint 980 px) → ukur ulang dan muatkan lagi seluruh peta.
    let width = container.clientWidth;
    const resizer = new ResizeObserver(() => {
        cy.resize();
        if (container.clientWidth !== width) {
            width = container.clientWidth;
            fitVisible();
        }
    });
    resizer.observe(container);

    function fitVisible() {
        const visible = cy.elements(':visible');
        if (visible.nonempty()) {
            cy.fit(visible, readTokens().px('--sp-6'));
        }
    }

    return {
        /** @param {Set<string>} ids simpul yang lolos saringan; tepi ikut tersembunyi bila ujungnya tersembunyi. */
        setVisible(ids) {
            cy.batch(() => {
                cy.nodes().forEach((node) => {
                    node.toggleClass('is-hidden', !ids.has(node.id()));
                });
            });
            fitVisible();
        },
        /**
         * `node`/`edge`: sorot satu elemen + tetangganya. `nodes`: mode sorot variabel (docs/23 F-07) —
         * sorot himpunan simpul beserta tepi di antara mereka saja. `nodes` + `edges`: rantai pelacak jalur
         * (docs/23 F-14) — hanya tepi yang disebut ikut tersorot.
         * @param {{ node?: string, edge?: string, nodes?: string[], edges?: string[] } | null} selection
         */
        highlight(selection) {
            cy.batch(() => {
                cy.elements().removeClass('is-dim is-selected');
                if (selection?.nodes) {
                    const group = cy.nodes().filter((n) => selection.nodes.includes(n.id()));
                    const links = selection.edges ? cy.edges().filter((e) => selection.edges.includes(e.id())) : group.edgesWith(group);
                    const focus = group.union(links);
                    focus.addClass('is-selected');
                    cy.elements().not(focus).addClass('is-dim');
                    return;
                }
                const target = selection ? cy.getElementById(selection.node ?? selection.edge) : null;
                if (!target || target.empty()) {
                    return;
                }
                const focus = target.isNode() ? target.closedNeighborhood() : target.union(target.connectedNodes());
                target.addClass('is-selected');
                cy.elements().not(focus).addClass('is-dim');
            });
        },
        fit: fitVisible,
        destroy() {
            media.removeEventListener('change', restyle);
            observer.disconnect();
            resizer.disconnect();
            cy.destroy();
        },
    };
}
