import { EDGE_STYLE, nodeColor } from './palette';

// Adaptor gambar graf 3D (docs/12 `views/`, docs/23 F-25). Pustaka 3D (3d-force-graph di atas three.js)
// dimuat lewat impor dinamis di createGraph3D, sehingga hanya halaman /graf-3d yang menanggungnya
// (docs/08). Semua warna dibaca dari token CSS saat dibuat dan setiap kali tema berganti (docs/26).

export const AXES = ['indeks', 'tahun', 'bebas'];

// Tinggi ruang simulasi (satuan dunia three.js, bukan piksel): 0 di dasar, HEIGHT di puncak.
const HEIGHT = 300;
// Lapisan "tanpa tahun" di bawah dasar (docs/06 P1, mode tahun).
const NO_YEAR_Y = -HEIGHT / 5;
// Jarak kamera dari simpul hasil cari.
const FOCUS_DISTANCE = 300;

/**
 * Proyeksi graf ke simpul dan tepi 3D (docs/06 P1 "Graf 3D — posisi simpul"). Bidang datar selalu
 * hasil simulasi; `fy` mengunci sumbu tegak menurut mode, `bebas` membiarkan simulasi.
 *
 * @returns {{ nodes: Array, links: Array, years: ?[number, number], hasNoYear: boolean }}
 */
export function project(nodes, edges, { axis, experiments = false, problems = false }) {
    const shown = nodes.filter((n) => {
        if (axis === 'indeks') {
            return n.kind === 'theory' && n.category !== 'math';
        }
        if (n.kind === 'experiment') {
            return experiments;
        }
        if (n.kind === 'problem') {
            return problems;
        }
        return n.kind === 'theory';
    });
    const ids = new Set(shown.map((n) => n.id));

    // Ukuran = 1 + jumlah tepi simpul di graf (docs/26 §Graf 3D), tetap sama di semua mode.
    const degree = new Map();
    for (const edge of edges) {
        for (const end of [edge.source, edge.target]) {
            degree.set(end, (degree.get(end) ?? 0) + 1);
        }
    }

    const dated = shown.map((n) => n.year_sort).filter((y) => y !== null && y !== undefined);
    const years = axis === 'tahun' && dated.length ? [Math.min(...dated), Math.max(...dated)] : null;
    const span = years ? years[1] - years[0] || 1 : 1;

    const height = (n) => {
        if (axis === 'indeks') {
            return (n.toe_index_inti ?? 0) * HEIGHT;
        }
        if (axis === 'tahun') {
            return n.year_sort === null || n.year_sort === undefined ? NO_YEAR_Y : ((n.year_sort - years[0]) / span) * HEIGHT;
        }
        return undefined;
    };

    return {
        nodes: shown.map((n) => ({ id: n.id, node: n, val: 1 + (degree.get(n.id) ?? 0), fy: height(n) })),
        links: edges
            .filter((e) => ids.has(e.source) && ids.has(e.target))
            .map((e) => ({ id: e.id, source: e.source, target: e.target, edge: e })),
        years,
        hasNoYear: axis === 'tahun' && shown.some((n) => n.year_sort === null || n.year_sort === undefined),
    };
}

export function hasWebGL() {
    try {
        const canvas = document.createElement('canvas');
        return Boolean(window.WebGLRenderingContext && (canvas.getContext('webgl2') || canvas.getContext('webgl')));
    } catch {
        return false;
    }
}

function readPalette() {
    const css = getComputedStyle(document.documentElement);
    const tok = (name) => css.getPropertyValue(name).trim();
    return { tok, bg: tok('--bg'), line: tok('--line'), lineWidth: parseFloat(tok('--bw-size')) };
}

/**
 * Membuat kanvas graf 3D di `container`. Pemanggil menyediakan teks label penanda (i18n) dan
 * memutuskan sorotan; adaptor hanya menggambar.
 */
export async function createGraph3D(container, { onNodeClick, onNodeHover, onBackgroundClick, reducedMotion }) {
    const [{ default: ForceGraph3D }, THREE, { CSS2DRenderer, CSS2DObject }] = await Promise.all([
        import('3d-force-graph'),
        import('three'),
        import('three/addons/renderers/CSS2DRenderer.js'),
    ]);

    let palette = readPalette();
    let highlight = null; // { focus, ids: Set, labeled: Set } | null
    let labeled = new Set();
    let markers = null;
    let markerText = { peak: '', noYear: '' };
    let current = { years: null, hasNoYear: false, axis: 'indeks' };
    let fitPending = true;
    // Objek simpul dipertahankan per id agar posisi tidak diacak ulang saat mode atau sakelar berganti.
    const objects = new Map();
    // Objek label CSS2D tidak dilepas pustaka saat label diperbarui, dan CSS2DRenderer memasang ulang
    // elemen setiap objek yang masih di scene; label dilacak dan dilepas sendiri agar tidak tertinggal.
    let labelObjects = [];

    const labelRenderer = new CSS2DRenderer();
    labelRenderer.domElement.classList.add('g3d-labels');
    const fg = new ForceGraph3D(container, { controlType: 'orbit', extraRenderers: [labelRenderer] });

    const cameraMs = () => (reducedMotion() ? 0 : 800);
    const colorOf = (n) => (highlight && !highlight.ids.has(n.id) ? palette.line : palette.tok(nodeColor(n.node)));
    const touchesFocus = (l) => Boolean(highlight?.focus) && [l.source?.id ?? l.source, l.target?.id ?? l.target].includes(highlight.focus);
    const linkColorOf = (l) =>
        highlight?.focus && !touchesFocus(l) ? palette.line : palette.tok(EDGE_STYLE[l.edge.type]?.color ?? '--mut');
    const linkWidthOf = (l) => EDGE_STYLE[l.edge.type]?.width ?? (touchesFocus(l) ? palette.lineWidth : 0);

    function textObject(text, className) {
        const el = document.createElement('div');
        el.className = className;
        el.textContent = text;
        return new CSS2DObject(el);
    }

    // Label hanya untuk simpul tersorot, terpilih, dan hasil cari (docs/26 §Graf 3D).
    function labelObject(n) {
        if (!labeled.has(n.id)) {
            return null;
        }
        const label = textObject(n.node.name, 'g3d-label');
        label.center.set(0.5, 1);
        labelObjects.push(label);
        return label;
    }

    function clearLabels() {
        labelObjects.forEach((label) => {
            label.removeFromParent();
            label.element.remove();
        });
        labelObjects = [];
    }

    function clearMarkers() {
        if (markers) {
            fg.scene().remove(markers);
            markers.traverse((obj) => {
                obj.geometry?.dispose();
                obj.material?.dispose();
                obj.element?.remove();
            });
            markers = null;
        }
    }

    // Bidang penanda puncak "ToE = 1,00" (mode indeks) dan lapisan "tanpa tahun" (mode tahun), warna --line.
    function drawMarkers() {
        clearMarkers();
        markers = new THREE.Group();
        const size = HEIGHT * 2;
        const plane = (y, text) => {
            const grid = new THREE.GridHelper(size, 8, palette.line, palette.line);
            grid.position.y = y;
            markers.add(grid);
            const label = textObject(text, 'g3d-marker');
            label.position.set(size / 2, y, size / 2);
            markers.add(label);
        };
        if (current.axis === 'indeks') {
            plane(HEIGHT, markerText.peak);
        }
        if (current.axis === 'tahun') {
            if (current.hasNoYear) {
                plane(NO_YEAR_Y, markerText.noYear);
            }
            if (current.years) {
                const [min, max] = current.years;
                for (const [y, text] of [
                    [0, min],
                    [HEIGHT, max],
                ]) {
                    const label = textObject(String(text), 'g3d-marker');
                    label.position.set(-size / 2, y, -size / 2);
                    markers.add(label);
                }
            }
        }
        fg.scene().add(markers);
    }

    fg.backgroundColor(palette.bg)
        .showNavInfo(false)
        .enableNodeDrag(false)
        .nodeId('id')
        .nodeVal('val')
        .nodeLabel(() => '')
        .nodeOpacity(1)
        .nodeColor(colorOf)
        .linkOpacity(1)
        .linkColor(linkColorOf)
        .linkWidth(linkWidthOf)
        .nodeThreeObjectExtend(true)
        .nodeThreeObject(labelObject)
        .onNodeClick((n) => onNodeClick(n.id))
        .onNodeHover((n) => {
            container.style.cursor = n ? 'pointer' : '';
            onNodeHover(n?.id ?? null);
        })
        .onBackgroundClick(() => onBackgroundClick())
        .onEngineStop(() => {
            if (fitPending) {
                fitPending = false;
                fg.zoomToFit(cameraMs());
            }
        });

    // Tanpa gerak: tata letak dihitung sebelum digambar, lalu simulasi berhenti (docs/26).
    if (reducedMotion()) {
        fg.warmupTicks(150).cooldownTicks(0);
    }

    const restyle = () => {
        palette = readPalette();
        fg.backgroundColor(palette.bg).nodeColor(colorOf).linkColor(linkColorOf).linkWidth(linkWidthOf);
        drawMarkers();
    };
    const media = window.matchMedia('(prefers-color-scheme: dark)');
    media.addEventListener('change', restyle);
    const observer = new MutationObserver(restyle);
    observer.observe(document.documentElement, { attributes: true, attributeFilter: ['data-theme'] });
    const resizer = new ResizeObserver(() => fg.width(container.clientWidth).height(container.clientHeight));
    resizer.observe(container);
    fg.width(container.clientWidth).height(container.clientHeight);

    return {
        setData(projection, { axis, labels }) {
            markerText = labels;
            current = { years: projection.years, hasNoYear: projection.hasNoYear, axis };
            const nodes = projection.nodes.map((p) => {
                const obj = objects.get(p.id) ?? { id: p.id };
                objects.set(p.id, obj);
                obj.node = p.node;
                obj.val = p.val;
                obj.fy = p.fy;
                if (p.fy !== undefined) {
                    obj.y = p.fy;
                }
                return obj;
            });
            fitPending = true;
            clearLabels();
            fg.graphData({ nodes, links: projection.links.map((l) => ({ ...l })) });
            drawMarkers();
        },
        setHighlight(next) {
            highlight = next;
            labeled = next?.labeled ?? new Set();
            clearLabels();
            fg.nodeColor(colorOf).linkColor(linkColorOf).linkWidth(linkWidthOf).nodeThreeObject(labelObject);
        },
        focus(id) {
            const n = objects.get(id);
            if (!n || n.x === undefined) {
                return;
            }
            const dist = Math.hypot(n.x, n.y, n.z);
            const position =
                dist < 1
                    ? { x: n.x, y: n.y, z: n.z + FOCUS_DISTANCE }
                    : { x: n.x * (1 + FOCUS_DISTANCE / dist), y: n.y * (1 + FOCUS_DISTANCE / dist), z: n.z * (1 + FOCUS_DISTANCE / dist) };
            fg.cameraPosition(position, { x: n.x, y: n.y, z: n.z }, cameraMs());
        },
        setAutoRotate(on) {
            const controls = fg.controls();
            controls.autoRotate = Boolean(on) && !reducedMotion();
        },
        destroy() {
            media.removeEventListener('change', restyle);
            observer.disconnect();
            resizer.disconnect();
            clearMarkers();
            clearLabels();
            fg._destructor();
            container.replaceChildren();
        },
    };
}
