<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import AppShell from '../../Components/AppShell.vue';
import Badge from '../../Components/Badge.vue';
import Button from '../../Components/Button.vue';
import DiffView from '../../Components/DiffView.vue';
import FormField from '../../Components/FormField.vue';
import Modal from '../../Components/Modal.vue';
import StateBlock from '../../Components/StateBlock.vue';

// Tinjauan: detail (F-17): banding before/after, lalu sahkan (status tinjauan + sumber) atau tolak (catatan wajib).
// Usulan tautan pivot dari impor (F-16) tidak punya klaim: tanpa pilihan status tinjauan.
const props = defineProps({
    proposal: { type: Object, default: null },
    diff: { type: Array, default: () => [] },
    canReview: { type: Boolean, default: false },
    reviewStatuses: { type: Array, default: () => [] },
    sources: { type: Array, default: () => [] },
    sourceKinds: { type: Array, default: () => [] },
    branches: { type: Object, default: () => ({}) },
});

const { t, locale } = useI18n();
const STATUS_TONE = { pending: 'warn', approved: 'ok', rejected: 'danger' };
const timeFormat = computed(() => new Intl.DateTimeFormat(locale.value, { dateStyle: 'medium', timeStyle: 'short' }));
const when = (iso) => (iso ? timeFormat.value.format(new Date(iso)) : '—');

const approveForm = useForm({ review_status: 'unverified', source_id: '' });
const rejectForm = useForm({ review_note: '' });

const reviewOptions = computed(() => props.reviewStatuses.map((v) => ({ value: v, label: t(`review.${v}`) })));
const sourceOptions = computed(() => [
    { value: '', label: t('review_queue.no_source') },
    ...props.sources.map((s) => ({ value: s.id, label: s.year ? `${s.title} (${s.year})` : s.title })),
]);
const PIVOTS = ['experiment_theory', 'problem_theory', 'theory_person', 'theory_variable'];
const isLink = computed(() => PIVOTS.includes(props.proposal?.kind));
// Rezim tidak punya klaim sendiri: status yang dipilih ditulis ke klaim teorinya (docs/07 format impor).
const approveHint = computed(() => {
    if (isLink.value) {
        return t('review_queue.approve_hint_link');
    }
    return t(props.proposal?.kind === 'regime' ? 'review_queue.approve_hint_regime' : 'review_queue.approve_hint');
});
const actionText = computed(() =>
    props.proposal?.kind && props.proposal.kind !== 'theory'
        ? `${t(`review_queue.kind.${props.proposal.kind}`)} · ${t(`review_queue.action_generic.${props.proposal.action}`)}`
        : t(`review_queue.action.${props.proposal?.action}`),
);
const proposalError = computed(
    () =>
        approveForm.errors.proposal ||
        approveForm.errors.payload ||
        approveForm.errors.slug ||
        approveForm.errors.theory ||
        approveForm.errors.evidence_status ||
        approveForm.errors.basis ||
        approveForm.errors.to_theory_id ||
        '',
);

function approve() {
    approveForm
        .transform((data) => ({ ...data, source_id: data.source_id || null }))
        .post(`/kurasi/tinjauan/${props.proposal.id}/sahkan`, { preserveScroll: true });
}
// Jadikan sumber dari rujukan (Mode Pembaruan 2026-12-13): URL diambil server dari rujukan ke-`ref`, bukan dari form.
const sourceForm = useForm({ ref: null, title: '', authors: '', year: '', kind: 'web' });
const sourceOpen = ref(false);
const sourceRef = computed(() => props.proposal?.source_refs?.[sourceForm.ref] ?? null);
const kindOptions = computed(() => props.sourceKinds.map((kind) => ({ value: kind, label: t(`admin.source.kind.${kind}`) })));
const canSource = computed(() => props.canReview && props.proposal?.status === 'pending');

function openSource(index) {
    sourceForm.reset();
    sourceForm.clearErrors();
    sourceForm.ref = index;
    sourceForm.title = props.proposal.source_refs[index].title;
    sourceOpen.value = true;
}
function saveSource() {
    const index = sourceForm.ref;
    sourceForm
        .transform((data) => ({ ...data, year: data.year === '' ? null : data.year, authors: data.authors || null }))
        .post(`/kurasi/tinjauan/${props.proposal.id}/sumber`, {
            preserveScroll: true,
            onSuccess: () => {
                sourceOpen.value = false;
                useSource(props.proposal.source_refs[index]?.source_id);
            },
        });
}
function useSource(id) {
    if (id && !isLink.value) {
        approveForm.source_id = id;
    }
}
function reject() {
    rejectForm.post(`/kurasi/tinjauan/${props.proposal.id}/tolak`, { preserveScroll: true });
}
</script>

<template>
    <Head :title="proposal ? t('review_queue.detail_title', { name: proposal.name }) : t('review_queue.title')" />
    <AppShell>
        <StateBlock v-if="!proposal" kind="error" @retry="$inertia.reload()" />
        <template v-else>
            <header class="page-head">
                <Link href="/kurasi/tinjauan" class="u-link back">{{ t('review_queue.back') }}</Link>
                <h1>{{ t('review_queue.detail_title', { name: proposal.name }) }}</h1>
                <div class="meta">
                    <Badge :tone="STATUS_TONE[proposal.status]">{{ t(`review_queue.status.${proposal.status}`) }}</Badge>
                    <span>{{ actionText }}</span>
                    <span>{{ t('review_queue.by', { name: proposal.proposer ?? t('review_queue.batch') }) }}</span>
                    <time :datetime="proposal.created_at">{{ when(proposal.created_at) }}</time>
                    <Link v-if="proposal.subject_slug" :href="`/teori/${proposal.subject_slug}`" class="u-link">{{
                        t('review_queue.view_theory')
                    }}</Link>
                </div>
            </header>

            <div class="layout">
                <div class="main">
                    <StateBlock v-if="!diff.length" kind="empty" :message="t('review_queue.diff_empty')" />
                    <DiffView v-else :rows="diff" :is-new="proposal.action === 'create'" :branches="branches" :kind="proposal.kind" />

                    <section class="refs">
                        <h2 class="refs__title">{{ t('review_queue.source_refs') }}</h2>
                        <p v-if="!proposal.source_refs.length" class="muted">{{ t('review_queue.source_refs_none') }}</p>
                        <ul v-else class="refs__list">
                            <li v-for="(item, i) in proposal.source_refs" :key="i">
                                <a :href="item.url" target="_blank" rel="noopener noreferrer nofollow">{{ item.title }}</a>
                                <span class="muted">{{ item.url }}</span>
                                <div v-if="canSource" class="refs__actions">
                                    <template v-if="item.source_id">
                                        <Badge tone="ok">{{ t('review_queue.ref_recorded') }}</Badge>
                                        <Button
                                            v-if="!isLink"
                                            variant="secondary"
                                            :disabled="approveForm.source_id === item.source_id"
                                            @click="useSource(item.source_id)"
                                            >{{
                                                approveForm.source_id === item.source_id
                                                    ? t('review_queue.ref_in_use')
                                                    : t('review_queue.ref_use')
                                            }}</Button
                                        >
                                    </template>
                                    <Button v-else variant="secondary" @click="openSource(i)">{{
                                        t('review_queue.ref_make_source')
                                    }}</Button>
                                </div>
                            </li>
                        </ul>
                    </section>
                </div>

                <aside class="side" :aria-label="t('review_queue.decision')">
                    <section v-if="proposal.status !== 'pending'" class="panel" aria-live="polite">
                        <h2 class="panel__title">{{ t('review_queue.decision') }}</h2>
                        <p class="muted">
                            {{ t('review_queue.reviewed_by', { name: proposal.reviewer ?? '—', when: when(proposal.reviewed_at) }) }}
                        </p>
                        <p v-if="proposal.review_note">{{ t('review_queue.note_label') }}: {{ proposal.review_note }}</p>
                    </section>
                    <p v-else-if="proposal.own && !canReview" class="panel muted" role="note">{{ t('review_queue.own_blocked') }}</p>
                    <template v-else-if="canReview">
                        <p v-if="proposalError" class="form-error" role="alert">{{ proposalError }}</p>
                        <form class="panel stack" novalidate @submit.prevent="approve">
                            <h2 class="panel__title">{{ t('review_queue.approve_title') }}</h2>
                            <p class="muted">{{ approveHint }}</p>
                            <template v-if="!isLink">
                                <FormField
                                    v-model="approveForm.review_status"
                                    as="select"
                                    :label="t('admin.theory.review_status')"
                                    :options="reviewOptions"
                                    required
                                    :error="approveForm.errors.review_status"
                                />
                                <FormField
                                    v-model="approveForm.source_id"
                                    as="select"
                                    :label="t('admin.form.source')"
                                    :options="sourceOptions"
                                    :required="approveForm.review_status === 'verified'"
                                    :error="approveForm.errors.source_id"
                                />
                            </template>
                            <div>
                                <Button type="submit" :busy="approveForm.processing">{{ t('review_queue.approve') }}</Button>
                            </div>
                        </form>
                        <form class="panel stack" novalidate @submit.prevent="reject">
                            <h2 class="panel__title">{{ t('review_queue.reject_title') }}</h2>
                            <FormField
                                v-model="rejectForm.review_note"
                                as="textarea"
                                :label="t('review_queue.note_label')"
                                :hint="t('review_queue.note_hint')"
                                required
                                :error="rejectForm.errors.review_note"
                            />
                            <div>
                                <Button type="submit" variant="danger" :busy="rejectForm.processing">{{ t('review_queue.reject') }}</Button>
                            </div>
                        </form>
                    </template>
                </aside>
            </div>

            <Modal :open="sourceOpen" :label="t('review_queue.ref_make_source_title')" @close="sourceOpen = false">
                <form class="stack" novalidate @submit.prevent="saveSource">
                    <p class="muted">{{ t('review_queue.ref_make_source_hint') }}</p>
                    <p class="ref-url">{{ sourceRef?.url }}</p>
                    <p v-if="sourceForm.errors.ref || sourceForm.errors.proposal" class="form-error" role="alert">
                        {{ sourceForm.errors.ref || sourceForm.errors.proposal }}
                    </p>
                    <FormField v-model="sourceForm.title" :label="t('admin.source.title')" required :error="sourceForm.errors.title" />
                    <FormField v-model="sourceForm.authors" :label="t('admin.source.authors')" :error="sourceForm.errors.authors" />
                    <div class="pair">
                        <FormField
                            v-model="sourceForm.year"
                            type="number"
                            :label="t('admin.source.year')"
                            :error="sourceForm.errors.year"
                        />
                        <FormField
                            v-model="sourceForm.kind"
                            as="select"
                            :label="t('admin.source.kind_label')"
                            :options="kindOptions"
                            required
                            :error="sourceForm.errors.kind"
                        />
                    </div>
                    <div class="modal-actions">
                        <Button variant="secondary" @click="sourceOpen = false">{{ t('action.cancel') }}</Button>
                        <Button type="submit" :busy="sourceForm.processing">{{ t('action.save') }}</Button>
                    </div>
                </form>
            </Modal>
        </template>
    </AppShell>
</template>

<style scoped>
.page-head {
    display: grid;
    gap: var(--sp-2);
    margin-bottom: var(--sp-5);
}
.back {
    justify-self: start;
    font-size: var(--fs-1);
}
.meta {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: var(--sp-2) var(--sp-3);
    color: var(--mut);
    font-size: var(--fs-1);
}
.layout {
    display: grid;
    grid-template-columns: minmax(0, 1fr) calc(var(--content-max) / 3.5);
    gap: var(--sp-5);
    align-items: start;
}
.main,
.side {
    display: grid;
    /* Kolom dibatasi lebar wadah: tanpa ini lebar kolom mengikuti isi terpanjang (mis. judul sumber di pilihan
       sumber) dan halaman bergulir ke samping di 360 px. */
    grid-template-columns: minmax(0, 1fr);
    gap: var(--sp-4);
    min-width: 0;
}
.panel {
    margin: 0;
    padding: var(--sp-4);
    border: var(--bw);
    border-radius: var(--r-card);
    background: var(--card);
}
.panel__title {
    font-size: var(--fs-4);
}
.stack {
    display: grid;
    gap: var(--sp-3);
}
.muted {
    margin: 0;
    color: var(--mut);
    font-size: var(--fs-1);
}
.form-error {
    margin: 0;
    color: var(--danger);
}
.refs {
    display: grid;
    gap: var(--sp-2);
}
.refs__title {
    font-size: var(--fs-4);
}
.refs__list {
    display: grid;
    margin: 0;
    padding: 0;
    list-style: none;
}
.refs__list li {
    display: grid;
    gap: var(--sp-1);
    padding: var(--sp-2) 0;
    border-top: var(--bw);
    overflow-wrap: anywhere;
}
.refs__actions {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: var(--sp-2);
}
.ref-url {
    margin: 0;
    font-size: var(--fs-1);
    overflow-wrap: anywhere;
}
.pair {
    display: grid;
    align-items: start;
    grid-template-columns: repeat(auto-fill, minmax(calc(var(--node-w) + var(--sp-5)), 1fr));
    gap: var(--sp-3) var(--sp-4);
}
.modal-actions {
    display: flex;
    flex-wrap: wrap;
    justify-content: flex-end;
    gap: var(--sp-2);
}
@media (max-width: 980px) {
    .layout {
        grid-template-columns: minmax(0, 1fr);
    }
}
</style>
