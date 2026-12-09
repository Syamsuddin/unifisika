// Adaptor pohon penyatuan (docs/12 `views/`, docs/23 F-09). Proyeksi murni dari store graf:
// tepi relasi `unifies` berarah from → to dengan makna "from disatukan ke to" (docs/07 relations.type),
// sehingga `to` adalah induk dan `from` anaknya. Akar = teori yang tidak disatukan ke teori lain;
// tiap akar menjadi pohon tersendiri, jadi cabang tanpa induk bersama tampil terpisah.

// Tebal garis tepi unifies (docs/26 §Pemetaan makna → token: garis penuh 2.5 px `--data-emph`).
export const UNIFIES_LINE_WIDTH = 2.5;

/**
 * @param {Array} nodes simpul graf (`/graf.json` nodes)
 * @param {Array} edges tepi graf (`/graf.json` edges)
 * @param {string} locale untuk urutan nama
 * @returns {{ trees: Array, edgeCount: number, theoryCount: number, unverifiedCount: number }}
 */
export function buildUnificationForest(nodes, edges, locale) {
    const theories = new Map(nodes.filter((n) => n.kind === 'theory').map((n) => [n.id, n]));
    const unifies = edges.filter((e) => e.kind === 'relation' && e.type === 'unifies' && theories.has(e.source) && theories.has(e.target));

    const byName = (a, b) => theories.get(a).name.localeCompare(theories.get(b).name, locale);

    const children = new Map(); // id induk → [{ id anak, tepi }]
    const hasParent = new Set();
    const involved = new Set();
    for (const edge of unifies) {
        if (!children.has(edge.target)) {
            children.set(edge.target, []);
        }
        children.get(edge.target).push({ id: edge.source, edge });
        hasParent.add(edge.source);
        involved.add(edge.source);
        involved.add(edge.target);
    }
    for (const list of children.values()) {
        list.sort((a, b) => byName(a.id, b.id));
    }

    const visited = new Set();

    // Simpul yang sudah ada di jalur leluhur ditandai siklus dan tidak diturunkan lagi.
    function grow(id, edge, ancestors) {
        visited.add(id);
        const cycle = ancestors.has(id);
        const path = new Set(ancestors).add(id);
        return {
            key: edge ? `${edge.id}>${id}` : id,
            node: theories.get(id),
            edge,
            cycle,
            children: cycle ? [] : (children.get(id) ?? []).map((c) => grow(c.id, c.edge, path)),
        };
    }

    const trees = [...involved]
        .filter((id) => !hasParent.has(id))
        .sort(byName)
        .map((id) => grow(id, null, new Set()));

    // Komponen yang seluruhnya siklus tidak punya akar: mulai dari nama terkecil yang belum terlihat.
    for (const id of [...involved].sort(byName)) {
        if (!visited.has(id)) {
            trees.push(grow(id, null, new Set()));
        }
    }

    const unverifiedCount = unifies.filter((e) => e.review_status === 'unverified').length;

    return { trees, edgeCount: unifies.length, theoryCount: involved.size, unverifiedCount };
}
