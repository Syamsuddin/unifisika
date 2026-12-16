import { nodeColor } from './palette';

// Bola graf beranda (docs/06 P1 "Beranda — bola graf", docs/26 §Beranda). Adaptor tanpa Vue: tata letak
// gaya-pegas tiga dimensi berbenih tetap, proyeksi perspektif, dan penggambaran kanvas 2D. Semua warna dan
// ukuran huruf dibaca dari token; tidak ada nilai literal warna di sini.

const ITERATIONS = 400;
const SEED = 7;
const DEPTH = 3; // jarak kamera dalam satuan jari-jari bola
const PICK_RADIUS = 10; // px

/** Pembangkit acak berbenih (Park–Miller) agar posisi sama di setiap kunjungan. */
function seeded(seed) {
    let s = seed;
    return () => {
        s = (s * 16807) % 2147483647;
        return s / 2147483647 - 0.5;
    };
}

/**
 * Tata letak: tiap rumpun, eksperimen, dan masalah terbuka mendapat pusat di permukaan bola Fibonacci; tepi
 * menjadi pegas; simpul ditarik ke pusat kelompoknya. `tick(k)` menjalankan k iterasi agar bola bisa "merakit
 * diri" beberapa iterasi per bingkai; `positions()` menormalkan hasil ke dalam bola berjari-jari 1.
 */
export function createLayout(nodes, edges, branchSlugs) {
    const n = nodes.length;
    const index = new Map(nodes.map((node, i) => [node.id, i]));
    const links = edges.map((e) => [index.get(e.source), index.get(e.target)]).filter(([a, b]) => a !== undefined && b !== undefined);
    const degree = new Array(n).fill(0);
    links.forEach(([a, b]) => {
        degree[a]++;
        degree[b]++;
    });

    const groups = branchSlugs.length + 2;
    const group = (node) => {
        if (node.kind === 'experiment') {
            return branchSlugs.length;
        }
        if (node.kind === 'problem') {
            return branchSlugs.length + 1;
        }
        const g = branchSlugs.indexOf(node.branch);
        return g < 0 ? branchSlugs.length + 1 : g;
    };
    const centers = Array.from({ length: groups }, (_, i) => {
        const y = 1 - (2 * (i + 0.5)) / groups;
        const r = Math.sqrt(1 - y * y);
        const th = i * 2.39996;
        return [Math.cos(th) * r, y, Math.sin(th) * r];
    });
    const rnd = seeded(SEED);
    const home = nodes.map((node) => centers[group(node)]);
    const pos = home.map((c) => [c[0] * 100 + rnd() * 60, c[1] * 100 + rnd() * 60, c[2] * 100 + rnd() * 60]);
    const vel = pos.map(() => [0, 0, 0]);
    let done = 0;

    function iterate() {
        const alpha = 1 - done / ITERATIONS;
        for (let i = 0; i < n; i++) {
            const pi = pos[i];
            for (let j = i + 1; j < n; j++) {
                const pj = pos[j];
                const dx = pi[0] - pj[0];
                const dy = pi[1] - pj[1];
                const dz = pi[2] - pj[2];
                const d2 = dx * dx + dy * dy + dz * dz + 1;
                if (d2 > 40000) {
                    continue;
                }
                const f = 60 / d2;
                vel[i][0] += dx * f;
                vel[i][1] += dy * f;
                vel[i][2] += dz * f;
                vel[j][0] -= dx * f;
                vel[j][1] -= dy * f;
                vel[j][2] -= dz * f;
            }
        }
        for (const [s, t] of links) {
            const dx = pos[t][0] - pos[s][0];
            const dy = pos[t][1] - pos[s][1];
            const dz = pos[t][2] - pos[s][2];
            const dist = Math.hypot(dx, dy, dz) + 0.01;
            const f = ((dist - 18) * 0.02) / dist;
            vel[s][0] += dx * f;
            vel[s][1] += dy * f;
            vel[s][2] += dz * f;
            vel[t][0] -= dx * f;
            vel[t][1] -= dy * f;
            vel[t][2] -= dz * f;
        }
        for (let i = 0; i < n; i++) {
            for (let k = 0; k < 3; k++) {
                vel[i][k] += (home[i][k] * 90 - pos[i][k]) * 0.004 - pos[i][k] * 0.002;
                pos[i][k] += vel[i][k] * alpha;
                vel[i][k] *= 0.6;
            }
        }
        done++;
    }

    return {
        links,
        degree,
        index,
        get done() {
            return done >= ITERATIONS;
        },
        tick(k) {
            for (let i = 0; i < k && done < ITERATIONS; i++) {
                iterate();
            }
        },
        positions() {
            let max = 1e-6;
            pos.forEach((p) => {
                max = Math.max(max, Math.hypot(p[0], p[1], p[2]));
            });
            // Akar pangkat menekan simpul ke arah kulit agar terbaca sebagai bola, bukan gumpalan.
            return pos.map((p) => {
                const r = Math.hypot(p[0], p[1], p[2]) / max;
                const s = r > 0 ? r ** 0.55 / r : 0;
                return [(p[0] / max) * s, (p[1] / max) * s, (p[2] / max) * s];
            });
        },
    };
}

function readPalette() {
    const css = getComputedStyle(document.documentElement);
    const tok = (name) => css.getPropertyValue(name).trim();
    return {
        tok,
        mut: tok('--mut'),
        acc: tok('--acc'),
        card: tok('--card'),
        line: tok('--line'),
        ink: tok('--ink'),
        font: `${tok('--fw-semibold')} ${tok('--fs-1')} ${tok('--font-body')}`,
    };
}

/**
 * Menggambar bola di `canvas` (menutupi `stage`); pusat dan jari-jari bola mengikuti kotak `slot`.
 * Sorotan = `[{ el, side: 'L'|'R', ids: [indeks simpul], token }]`: garis dari tepi kartu `el` ke simpulnya.
 */
export function createSphere({ stage, slot, canvas, reducedMotion = false, onPick }) {
    const ctx = canvas.getContext('2d');
    let layout = null;
    let nodes = [];
    let colors = [];
    let base = [];
    let palette = readPalette();
    let spots = [];
    let hot = new Set();
    let rot = 0;
    let tilt = 0.32;
    let paused = false;
    let still = reducedMotion;
    let drag = null;
    let hover = -1;
    let proj = [];
    let frame = 0;
    let raf = 0;
    let visible = true;

    function setGraph(graphNodes, graphEdges, branchSlugs) {
        nodes = graphNodes;
        layout = createLayout(graphNodes, graphEdges, branchSlugs);
        if (still) {
            layout.tick(ITERATIONS);
        }
        base = layout.positions();
        paint();
    }

    function paint() {
        palette = readPalette();
        colors = nodes.map((node) => palette.tok(nodeColor(node)));
    }

    function setSpots(next) {
        spots = next;
        hot = new Set(next.flatMap((s) => s.ids));
    }

    function rect(el, origin) {
        const r = el.getBoundingClientRect();
        return { x: r.left - origin.left, y: r.top - origin.top, w: r.width, h: r.height };
    }

    function project(box) {
        const cx = box.x + box.w / 2;
        const cy = box.y + box.h / 2;
        const radius = Math.min(box.w, box.h) * 0.46;
        const cr = Math.cos(rot);
        const sr = Math.sin(rot);
        const ct = Math.cos(tilt);
        const st = Math.sin(tilt);
        return base.map(([x, y, z]) => {
            const x1 = x * cr - z * sr;
            const z1 = x * sr + z * cr;
            const y2 = y * ct - z1 * st;
            const z2 = y * st + z1 * ct;
            const f = DEPTH / (DEPTH + z2);
            return { x: cx + x1 * radius * f, y: cy + y2 * radius * f, z: z2, f, a: 0.28 + 0.72 * (1 - (z2 + 1) / 2) };
        });
    }

    function draw(t) {
        frame++;
        if (frame % 60 === 0) {
            paint();
        }
        const origin = stage.getBoundingClientRect();
        const dpr = window.devicePixelRatio || 1;
        const width = Math.round(origin.width * dpr);
        const height = Math.round(origin.height * dpr);
        if (canvas.width !== width || canvas.height !== height) {
            canvas.width = width;
            canvas.height = height;
        }
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
        ctx.clearRect(0, 0, origin.width, origin.height);
        if (!layout || !nodes.length) {
            return;
        }
        if (!layout.done) {
            layout.tick(8);
            base = layout.positions();
        }
        if (!drag && !paused && !still) {
            rot += 0.0022;
        }
        const box = rect(slot, origin);
        proj = project(box);

        ctx.lineWidth = 0.7;
        ctx.strokeStyle = palette.mut;
        for (const [a, b] of layout.links) {
            ctx.globalAlpha = 0.08 + 0.3 * Math.min(proj[a].a, proj[b].a) ** 2;
            ctx.beginPath();
            ctx.moveTo(proj[a].x, proj[a].y);
            ctx.lineTo(proj[b].x, proj[b].y);
            ctx.stroke();
        }
        ctx.lineWidth = 1.4;
        ctx.globalAlpha = 0.9;
        ctx.strokeStyle = palette.acc;
        for (const [a, b] of layout.links) {
            if (hot.has(a) || hot.has(b)) {
                ctx.beginPath();
                ctx.moveTo(proj[a].x, proj[a].y);
                ctx.lineTo(proj[b].x, proj[b].y);
                ctx.stroke();
            }
        }

        const order = proj.map((_, i) => i).sort((i, j) => proj[j].z - proj[i].z);
        for (const i of order) {
            const q = proj[i];
            const r = (1.5 + Math.sqrt(Math.min(layout.degree[i], 20)) * 0.9) * q.f * (hot.has(i) ? 1.6 : 1);
            ctx.globalAlpha = hot.has(i) || i === hover ? 1 : q.a;
            ctx.fillStyle = colors[i];
            ctx.beginPath();
            ctx.arc(q.x, q.y, r, 0, Math.PI * 2);
            ctx.fill();
        }
        ctx.globalAlpha = 1;

        // Garis penghubung kartu → simpul; hanya bila kartu berada di samping bola (docs/26 §Beranda).
        for (const spot of spots) {
            if (!spot.el || !spot.ids.length) {
                continue;
            }
            const c = rect(spot.el, origin);
            const beside = spot.side === 'L' ? c.x + c.w <= box.x + 8 : c.x >= box.x + box.w - 8;
            if (!beside) {
                continue;
            }
            const ax = spot.side === 'L' ? c.x + c.w : c.x;
            const ay = c.y + 26;
            const color = palette.tok(spot.token);
            ctx.strokeStyle = color;
            ctx.fillStyle = color;
            for (const id of spot.ids) {
                const q = proj[id];
                const mx = (ax + q.x) / 2;
                ctx.lineWidth = 1.5;
                ctx.setLineDash([5, 5]);
                ctx.lineDashOffset = still || paused ? 0 : -t / 45;
                ctx.beginPath();
                ctx.moveTo(ax, ay);
                ctx.bezierCurveTo(mx, ay, mx, q.y, q.x, q.y);
                ctx.stroke();
                ctx.setLineDash([]);
                ctx.lineWidth = 2;
                ctx.beginPath();
                ctx.arc(q.x, q.y, 8, 0, Math.PI * 2);
                ctx.stroke();
            }
            ctx.beginPath();
            ctx.arc(ax, ay, 4, 0, Math.PI * 2);
            ctx.fill();
        }

        if (hover >= 0) {
            label(proj[hover], nodes[hover].name, origin.width);
        }
    }

    function label(q, text, maxX) {
        ctx.font = palette.font;
        const w = ctx.measureText(text).width + 16;
        const x = Math.max(4, Math.min(q.x + 10, maxX - w - 4));
        const y = q.y - 32;
        ctx.fillStyle = palette.card;
        ctx.strokeStyle = palette.line;
        ctx.lineWidth = 1;
        ctx.beginPath();
        ctx.roundRect(x, y, w, 24, 6);
        ctx.fill();
        ctx.stroke();
        ctx.fillStyle = palette.ink;
        ctx.textBaseline = 'middle';
        ctx.fillText(text, x + 8, y + 12);
    }

    function pick(event) {
        const origin = stage.getBoundingClientRect();
        const mx = event.clientX - origin.left;
        const my = event.clientY - origin.top;
        let best = -1;
        let bestD = PICK_RADIUS * PICK_RADIUS;
        proj.forEach((q, i) => {
            const d = (q.x - mx) ** 2 + (q.y - my) ** 2;
            if (d < bestD && q.z < 0.6) {
                bestD = d;
                best = i;
            }
        });
        return best;
    }

    function onDown(event) {
        drag = { x: event.clientX, y: event.clientY, rot, tilt, moved: false };
        canvas.setPointerCapture?.(event.pointerId);
    }
    function onMove(event) {
        if (drag) {
            const dx = event.clientX - drag.x;
            const dy = event.clientY - drag.y;
            drag.moved ||= Math.hypot(dx, dy) > 4;
            rot = drag.rot + dx * 0.008;
            tilt = Math.max(-1.2, Math.min(1.2, drag.tilt + dy * 0.006));
            if (still) {
                draw(0);
            }
            return;
        }
        const next = pick(event);
        if (next !== hover) {
            hover = next;
            canvas.style.cursor = hover >= 0 && nodes[hover].kind === 'theory' ? 'pointer' : 'grab';
            if (still) {
                draw(0);
            }
        }
    }
    function onUp(event) {
        const clicked = drag && !drag.moved;
        drag = null;
        if (clicked) {
            const i = pick(event);
            if (i >= 0) {
                onPick?.(nodes[i]);
            }
        }
    }
    function onLeave() {
        drag = null;
        hover = -1;
    }

    canvas.addEventListener('pointerdown', onDown);
    canvas.addEventListener('pointermove', onMove);
    canvas.addEventListener('pointerup', onUp);
    canvas.addEventListener('pointerleave', onLeave);
    canvas.addEventListener('pointercancel', onLeave);

    // Bingkai hanya digambar saat bola terlihat; saat diam (reduced motion) cukup digambar sesekali.
    const observer = new IntersectionObserver(([entry]) => {
        visible = entry.isIntersecting;
    });
    observer.observe(stage);
    const loop = (t) => {
        raf = requestAnimationFrame(loop);
        if (visible && (!still || frame % 30 === 0 || !layout?.done)) {
            draw(t);
        } else if (still) {
            frame++;
        }
    };
    raf = requestAnimationFrame(loop);

    return {
        setGraph,
        setSpots,
        setPaused(value) {
            paused = value;
        },
        setReducedMotion(value) {
            still = value;
            if (value && layout && !layout.done) {
                layout.tick(ITERATIONS);
                base = layout.positions();
            }
        },
        destroy() {
            cancelAnimationFrame(raf);
            observer.disconnect();
            canvas.removeEventListener('pointerdown', onDown);
            canvas.removeEventListener('pointermove', onMove);
            canvas.removeEventListener('pointerup', onUp);
            canvas.removeEventListener('pointerleave', onLeave);
            canvas.removeEventListener('pointercancel', onLeave);
        },
    };
}
