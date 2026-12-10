// Pemetaan makna → token untuk adaptor gambar graf (docs/26 §Pemetaan makna → token). Dipisah dari
// adaptor cytoscape agar graf 3D bisa memakainya tanpa ikut memuat pustaka cytoscape.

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
