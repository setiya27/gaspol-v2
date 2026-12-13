<script setup>
import { ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import {
    AlertTriangle,
    ArrowRightLeft,
    BookOpenCheck,
    Download,
    Edit3,
    ExternalLink,
    FilePlus2,
    History,
    Plus,
    RotateCcw,
    Search,
    Settings2,
    Upload,
} from 'lucide-vue-next';
import AppLayout from '@/Layouts/AppLayout.vue';
import ModalDialog from '@/Components/ModalDialog.vue';
import Pagination from '@/Components/Pagination.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { useAuth } from '@/Composables/useAuth';

const props = defineProps({
    publications: { type: Object, required: true },
    statuses: { type: Array, required: true },
    periods: { type: Array, required: true },
    authorshipRoles: { type: Array, required: true },
    participantOptions: { type: Array, default: () => [] },
    canCreate: { type: Boolean, default: false },
    canManageStatuses: { type: Boolean, default: false },
    isStudent: { type: Boolean, default: false },
    staleParticipantsCount: { type: Number, default: 0 },
    filters: { type: Object, required: true },
});

const { formatDateTime } = useAuth();

const search = ref(props.filters.search ?? '');
const periodId = ref(props.filters.period_id ?? '');
const statusId = ref(props.filters.status_id ?? '');

const applyFilters = () => {
    router.get(
        route('publications.index'),
        {
            search: search.value || undefined,
            period_id: periodId.value || undefined,
            status_id: statusId.value || undefined,
        },
        { preserveState: true, replace: true },
    );
};

const resetFilters = () => {
    search.value = '';
    periodId.value = '';
    statusId.value = '';
    router.get(route('publications.index'), {}, { preserveState: true, replace: true });
};

// Create / Edit Publication Modal
const pubModalOpen = ref(false);
const editingPub = ref(null);
const pubForm = useForm({
    participant_id: props.participantOptions[0]?.id ?? '',
    title: '',
    output_category: 'artikel_jurnal',
    venue_name: '',
    venue_type: 'jurnal_nasional',
    publisher: '',
    venue_url: '',
    claimed_indexation: '',
    authorship_role: 'first_author',
    co_authors: '',
    similarity_percentage: '',
    target_date: '',
    article_url: '',
    publication_status_id: props.statuses[0]?.id ?? '',
    notes: '',
    evidence_file: null,
    external_url: '',
});

const openCreatePub = () => {
    editingPub.value = null;
    pubForm.reset();
    pubForm.clearErrors();
    pubForm.participant_id = props.participantOptions[0]?.id ?? '';
    pubForm.output_category = 'artikel_jurnal';
    pubForm.venue_type = 'jurnal_nasional';
    pubForm.authorship_role = 'first_author';
    pubForm.publication_status_id = props.statuses[0]?.id ?? '';
    pubModalOpen.value = true;
};

const openEditPub = (pub) => {
    editingPub.value = pub;
    pubForm.clearErrors();
    pubForm.participant_id = pub.participant_id;
    pubForm.title = pub.title;
    pubForm.output_category = pub.output_category;
    pubForm.venue_name = pub.venue_name;
    pubForm.venue_type = pub.venue_type;
    pubForm.publisher = pub.publisher ?? '';
    pubForm.venue_url = pub.venue_url ?? '';
    pubForm.claimed_indexation = pub.claimed_indexation ?? '';
    pubForm.authorship_role = pub.authorship_role;
    pubForm.co_authors = pub.co_authors ?? '';
    pubForm.similarity_percentage = pub.similarity_percentage ?? '';
    pubForm.target_date = pub.target_date ?? '';
    pubForm.article_url = pub.article_url ?? '';
    pubForm.publication_status_id = pub.publication_status_id;
    pubForm.notes = pub.notes ?? '';
    pubForm.evidence_file = null;
    pubForm.external_url = '';
    pubModalOpen.value = true;
};

const submitPub = () => {
    const transform = (data) => ({
        ...data,
        similarity_percentage: data.similarity_percentage === '' ? null : Number(data.similarity_percentage),
    });

    if (editingPub.value) {
        pubForm.transform(transform).put(route('publications.update', editingPub.value.id), {
            preserveScroll: true,
            onSuccess: () => {
                pubModalOpen.value = false;
            },
        });
    } else {
        pubForm.transform(transform).post(route('publications.store'), {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                pubModalOpen.value = false;
            },
        });
    }
};

// Update Status Modal
const statusTarget = ref(null);
const statusForm = useForm({
    publication_status_id: '',
    notes: '',
    actual_date: new Date().toISOString().slice(0, 10),
    evidence_file: null,
    external_url: '',
});

const openStatusModal = (pub) => {
    statusTarget.value = pub;
    statusForm.reset();
    statusForm.clearErrors();
    statusForm.publication_status_id = pub.publication_status_id;
    statusForm.actual_date = new Date().toISOString().slice(0, 10);
};

const submitStatus = () => {
    if (!statusTarget.value) return;
    statusForm.post(route('publications.status', statusTarget.value.id), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            statusTarget.value = null;
        },
    });
};

// Upload Document Version Modal
const docTarget = ref(null);
const docForm = useForm({
    title: '',
    file: null,
    external_url: '',
    notes: '',
});

const openDocModal = (pub) => {
    docTarget.value = pub;
    docForm.reset();
    docForm.clearErrors();
};

const submitDoc = () => {
    if (!docTarget.value) return;
    docForm.post(route('publications.documents.store', docTarget.value.id), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            docTarget.value = null;
        },
    });
};

// History Timeline Modal
const historyTarget = ref(null);

// Research Profile Modal (Mahasiswa)
const researchModalOpen = ref(false);
const researchParticipantId = ref(props.participantOptions[0]?.id ?? '');
const researchForm = useForm({
    research_topic: '',
    research_field: '',
    abstract_summary: '',
    target_output_type: 'jurnal_nasional_sinta',
    target_submission_date: '',
    target_acceptance_date: '',
});

const openResearchModal = () => {
    const first = props.participantOptions[0];
    if (!first) return;
    researchParticipantId.value = first.id;
    const rp = first.research_profile;
    researchForm.clearErrors();
    researchForm.research_topic = rp?.research_topic ?? '';
    researchForm.research_field = rp?.research_field ?? '';
    researchForm.abstract_summary = rp?.abstract_summary ?? '';
    researchForm.target_output_type = rp?.target_output_type ?? 'jurnal_nasional_sinta';
    researchForm.target_submission_date = rp?.target_submission_date ?? '';
    researchForm.target_acceptance_date = rp?.target_acceptance_date ?? '';
    researchModalOpen.value = true;
};

const submitResearchProfile = () => {
    if (!researchParticipantId.value) return;
    researchForm.put(route('research-profiles.upsert', researchParticipantId.value), {
        preserveScroll: true,
        onSuccess: () => {
            researchModalOpen.value = false;
        },
    });
};
</script>

<template>
    <Head title="Monitoring Publikasi" />

    <AppLayout title="Monitoring Publikasi & Karya Ilmiah">
        <div class="space-y-6">
            <!-- Stale Progress Alert -->
            <div
                v-if="staleParticipantsCount > 0"
                role="status"
                class="flex items-start gap-3 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-xs text-amber-950 sm:text-sm"
            >
                <AlertTriangle class="mt-0.5 h-5 w-5 shrink-0 text-amber-600" aria-hidden="true" />
                <div>
                    <p class="font-semibold">Deteksi Progres Tertinggal</p>
                    <p class="mt-0.5 text-amber-900">
                        Terdapat <strong>{{ staleParticipantsCount }} peserta</strong> yang belum memperbarui progres bimbingan atau publikasi selama lebih dari 14 hari.
                    </p>
                </div>
            </div>

            <!-- Toolbar -->
            <section class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs">
                <div class="flex flex-col gap-4 xl:flex-row xl:items-end xl:justify-between">
                    <search class="flex-1">
                        <form class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-12" @submit.prevent="applyFilters">
                            <div class="lg:col-span-5">
                                <label for="pub-search" class="mb-1 block text-xs font-medium text-slate-600">Cari Judul / Jurnal / Mahasiswa</label>
                                <div class="relative">
                                    <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" aria-hidden="true" />
                                    <input id="pub-search" v-model="search" type="search" placeholder="Judul artikel, jurnal, NIM, atau nama..." class="block w-full rounded-xl border border-slate-300 py-2 pl-9 pr-3 text-sm" />
                                </div>
                            </div>
                            <div class="lg:col-span-3">
                                <label for="pub-period" class="mb-1 block text-xs font-medium text-slate-600">Periode</label>
                                <select id="pub-period" v-model="periodId" class="block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                                    <option value="">Semua Periode</option>
                                    <option v-for="p in periods" :key="p.id" :value="String(p.id)">{{ p.name }}</option>
                                </select>
                            </div>
                            <div class="lg:col-span-2">
                                <label for="pub-status" class="mb-1 block text-xs font-medium text-slate-600">Status</label>
                                <select id="pub-status" v-model="statusId" class="block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                                    <option value="">Semua Status</option>
                                    <option v-for="s in statuses" :key="s.id" :value="String(s.id)">{{ s.name }}</option>
                                </select>
                            </div>
                            <div class="flex items-end gap-2 lg:col-span-2">
                                <button type="submit" class="inline-flex flex-1 items-center justify-center rounded-xl bg-slate-900 px-3 py-2 text-xs font-semibold text-white">Filter</button>
                                <button type="button" class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-slate-300 text-slate-600" aria-label="Reset filter" @click="resetFilters">
                                    <RotateCcw class="h-4 w-4" aria-hidden="true" />
                                </button>
                            </div>
                        </form>
                    </search>

                    <div class="flex flex-wrap gap-2">
                        <button
                            v-if="isStudent && participantOptions.length > 0"
                            type="button"
                            class="inline-flex items-center gap-1.5 rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                            @click="openResearchModal"
                        >
                            <span>Profil Riset</span>
                        </button>
                        <Link
                            v-if="canManageStatuses"
                            :href="route('admin.publication-statuses.index')"
                            class="inline-flex items-center gap-1.5 rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                        >
                            <Settings2 class="h-4 w-4" aria-hidden="true" />
                            <span>Master Status</span>
                        </Link>
                        <button
                            v-if="canCreate"
                            type="button"
                            class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700"
                            @click="openCreatePub"
                        >
                            <Plus class="h-4 w-4" aria-hidden="true" />
                            <span>Tambah Karya Ilmiah</span>
                        </button>
                    </div>
                </div>
            </section>

            <!-- Publications List -->
            <div v-if="publications.data.length === 0" class="rounded-2xl border border-slate-200/80 bg-white p-12 text-center text-sm text-slate-500">
                Belum ada data karya ilmiah / publikasi yang tercatat.
            </div>

            <div v-else class="space-y-4">
                <article v-for="pub in publications.data" :key="pub.id" class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs">
                    <div class="flex flex-col gap-4 border-b border-slate-100 pb-4 lg:flex-row lg:items-start lg:justify-between">
                        <div class="flex items-start gap-3">
                            <div class="mt-0.5 flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600">
                                <BookOpenCheck class="h-5 w-5" aria-hidden="true" />
                            </div>
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <h2 class="text-base font-bold text-slate-900">{{ pub.title }}</h2>
                                    <StatusBadge :label="pub.status_name" :color="pub.status_color" />
                                </div>
                                <p class="mt-1 text-xs text-slate-500">
                                    <strong>{{ pub.student_name }}</strong> ({{ pub.student_nim }}) · {{ pub.period_name }}
                                </p>
                            </div>
                        </div>

                        <div class="flex flex-wrap gap-1.5">
                            <button
                                type="button"
                                class="inline-flex items-center gap-1 rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                                @click="historyTarget = pub"
                            >
                                <History class="h-3.5 w-3.5" aria-hidden="true" />
                                <span>Riwayat ({{ pub.histories.length }})</span>
                            </button>
                            <button
                                v-if="pub.can_update_status"
                                type="button"
                                class="inline-flex items-center gap-1 rounded-lg bg-indigo-600 px-2.5 py-1.5 text-xs font-semibold text-white hover:bg-indigo-700"
                                @click="openStatusModal(pub)"
                            >
                                <ArrowRightLeft class="h-3.5 w-3.5" aria-hidden="true" />
                                <span>Ubah Status</span>
                            </button>
                            <button
                                v-if="pub.can_update_status"
                                type="button"
                                class="inline-flex items-center gap-1 rounded-lg border border-indigo-200 bg-indigo-50 px-2.5 py-1.5 text-xs font-semibold text-indigo-700 hover:bg-indigo-100"
                                @click="openDocModal(pub)"
                            >
                                <FilePlus2 class="h-3.5 w-3.5" aria-hidden="true" />
                                <span>Bukti/Dokumen</span>
                            </button>
                            <button
                                v-if="pub.can_edit"
                                type="button"
                                class="inline-flex items-center gap-1 rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                                @click="openEditPub(pub)"
                            >
                                <Edit3 class="h-3.5 w-3.5" aria-hidden="true" />
                                <span>Ubah</span>
                            </button>
                        </div>
                    </div>

                    <dl class="mt-4 grid grid-cols-1 gap-4 text-xs sm:grid-cols-2 lg:grid-cols-4">
                        <div>
                            <dt class="font-medium text-slate-500">Jurnal / Konferensi</dt>
                            <dd class="mt-0.5 font-semibold text-slate-900">{{ pub.venue_name }}</dd>
                            <dd v-if="pub.publisher" class="text-slate-500">{{ pub.publisher }}</dd>
                        </div>
                        <div>
                            <dt class="font-medium text-slate-500">Klaim Indeksasi / Akreditasi</dt>
                            <dd class="mt-0.5 font-semibold text-slate-900">{{ pub.claimed_indexation || 'Belum dicatat' }}</dd>
                            <dd class="text-[11px] text-slate-400">Verifikasi formal mengikuti pedoman Universitas</dd>
                        </div>
                        <div>
                            <dt class="font-medium text-slate-500">Kepengarangan &amp; Kemiripan</dt>
                            <dd class="mt-0.5 flex flex-wrap items-center gap-1.5">
                                <StatusBadge :label="pub.authorship_role_label" :color="pub.authorship_role === 'first_author' ? 'emerald' : 'amber'" :dot="false" />
                                <StatusBadge
                                    v-if="pub.similarity_percentage !== null"
                                    :label="`Kemiripan ${pub.similarity_percentage}%`"
                                    :color="Number(pub.similarity_percentage) <= 25 ? 'emerald' : 'rose'"
                                    :dot="false"
                                />
                            </dd>
                        </div>
                        <div>
                            <dt class="font-medium text-slate-500">Target &amp; Tanggal Aktual</dt>
                            <dd class="mt-0.5 text-slate-700">Target: <strong>{{ pub.target_date || '—' }}</strong></dd>
                            <dd class="text-[11px] text-slate-500">
                                Submit: {{ pub.submitted_at || '—' }} · Accept: {{ pub.accepted_at || '—' }}
                            </dd>
                        </div>
                    </dl>

                    <div v-if="pub.documents.length > 0" class="mt-4 border-t border-slate-100 pt-4">
                        <p class="mb-2 text-xs font-semibold text-slate-600">Versi Dokumen &amp; Bukti Progres Internal</p>
                        <div class="flex flex-wrap gap-2">
                            <template v-for="doc in pub.documents" :key="doc.id">
                                <a
                                    v-if="doc.download_url"
                                    :href="doc.download_url"
                                    class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-semibold text-indigo-700 hover:bg-indigo-50"
                                >
                                    <Download class="h-3.5 w-3.5" aria-hidden="true" />
                                    <span>v{{ doc.version_number }} · {{ doc.title }}</span>
                                </a>
                                <a
                                    v-else-if="doc.external_url"
                                    :href="doc.external_url"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="inline-flex items-center gap-1.5 rounded-lg border border-sky-200 bg-sky-50 px-3 py-1.5 text-xs font-semibold text-sky-700 hover:bg-sky-100"
                                >
                                    <ExternalLink class="h-3.5 w-3.5" aria-hidden="true" />
                                    <span>v{{ doc.version_number }} · {{ doc.title }}</span>
                                </a>
                            </template>
                        </div>
                    </div>
                </article>
            </div>

            <div v-if="publications.data.length > 0" class="rounded-2xl border border-slate-200/80 bg-white">
                <Pagination :links="publications.links" :from="publications.from" :to="publications.to" :total="publications.total" />
            </div>
        </div>

        <!-- Create / Edit Publication Modal -->
        <ModalDialog :open="pubModalOpen" :title="editingPub ? 'Ubah Data Karya Ilmiah' : 'Tambah Karya Ilmiah / Publikasi'" max-width="max-w-2xl" @close="pubModalOpen = false">
            <form id="pub-form" class="space-y-4" @submit.prevent="submitPub">
                <div v-if="!editingPub">
                    <label for="pf-part" class="mb-1 block text-sm font-medium text-slate-700">Peserta / Periode *</label>
                    <select id="pf-part" v-model="pubForm.participant_id" required class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                        <option v-for="p in participantOptions" :key="p.id" :value="p.id">{{ p.label }}</option>
                    </select>
                </div>

                <div>
                    <label for="pf-title" class="mb-1 block text-sm font-medium text-slate-700">Judul Artikel / Karya Ilmiah *</label>
                    <input id="pf-title" v-model="pubForm.title" type="text" required class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm" />
                    <p v-if="pubForm.errors.title" role="alert" class="mt-1 text-xs text-rose-600">{{ pubForm.errors.title }}</p>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="pf-venue" class="mb-1 block text-sm font-medium text-slate-700">Nama Jurnal / Konferensi *</label>
                        <input id="pf-venue" v-model="pubForm.venue_name" type="text" required placeholder="Contoh: Jurnal RESTI" class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm" />
                    </div>
                    <div>
                        <label for="pf-vtype" class="mb-1 block text-sm font-medium text-slate-700">Jenis Publikasi *</label>
                        <select id="pf-vtype" v-model="pubForm.venue_type" class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                            <option value="jurnal_nasional">Jurnal Nasional Terakreditasi</option>
                            <option value="jurnal_internasional">Jurnal Internasional</option>
                            <option value="konferensi">Konferensi / Prosiding</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="pf-pub" class="mb-1 block text-sm font-medium text-slate-700">Penerbit</label>
                        <input id="pf-pub" v-model="pubForm.publisher" type="text" placeholder="Contoh: IAII / IEEE / Elsevier" class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm" />
                    </div>
                    <div>
                        <label for="pf-idx" class="mb-1 block text-sm font-medium text-slate-700">Indeksasi / Akreditasi Diklaim</label>
                        <input id="pf-idx" v-model="pubForm.claimed_indexation" type="text" placeholder="Contoh: Sinta 2 / Scopus Q3" class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm" />
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div>
                        <label for="pf-role" class="mb-1 block text-sm font-medium text-slate-700">Peran Kepengarangan *</label>
                        <select id="pf-role" v-model="pubForm.authorship_role" class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                            <option v-for="r in authorshipRoles" :key="r.value" :value="r.value">{{ r.label }}</option>
                        </select>
                    </div>
                    <div>
                        <label for="pf-sim" class="mb-1 block text-sm font-medium text-slate-700">Uji Kemiripan (%)</label>
                        <input id="pf-sim" v-model="pubForm.similarity_percentage" type="number" step="0.01" min="0" max="100" placeholder="Maks. 25%" class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm" />
                    </div>
                    <div>
                        <label for="pf-target" class="mb-1 block text-sm font-medium text-slate-700">Tanggal Target</label>
                        <input id="pf-target" v-model="pubForm.target_date" type="date" class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm" />
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="pf-vurl" class="mb-1 block text-sm font-medium text-slate-700">Tautan Situs Jurnal</label>
                        <input id="pf-vurl" v-model="pubForm.venue_url" type="url" placeholder="https://..." class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm" />
                    </div>
                    <div v-if="!editingPub">
                        <label for="pf-st" class="mb-1 block text-sm font-medium text-slate-700">Status Awal *</label>
                        <select id="pf-st" v-model="pubForm.publication_status_id" class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                            <option v-for="s in statuses" :key="s.id" :value="s.id">{{ s.name }}</option>
                        </select>
                    </div>
                </div>

                <div v-if="!editingPub">
                    <label for="pf-file" class="mb-1 block text-sm font-medium text-slate-700">Unggah Bukti / Draft Awal Privat (Opsional)</label>
                    <input id="pf-file" type="file" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png" class="block w-full text-xs text-slate-600" @change="(e) => (pubForm.evidence_file = e.target.files?.[0] ?? null)" />
                </div>
            </form>
            <template #footer>
                <button type="button" class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700" @click="pubModalOpen = false">Batal</button>
                <button type="submit" form="pub-form" :disabled="pubForm.processing" class="rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white">Simpan Publikasi</button>
            </template>
        </ModalDialog>

        <!-- Update Status Modal -->
        <ModalDialog :open="Boolean(statusTarget)" title="Perbarui Status Publikasi" :subtitle="statusTarget ? statusTarget.title : ''" @close="statusTarget = null">
            <form id="pub-status-form" class="space-y-4" @submit.prevent="submitStatus">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="ps-to" class="mb-1 block text-sm font-medium text-slate-700">Status Baru *</label>
                        <select id="ps-to" v-model="statusForm.publication_status_id" required class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                            <option v-for="s in statuses" :key="s.id" :value="s.id">{{ s.name }}</option>
                        </select>
                    </div>
                    <div>
                        <label for="ps-date" class="mb-1 block text-sm font-medium text-slate-700">Tanggal Aktual</label>
                        <input id="ps-date" v-model="statusForm.actual_date" type="date" class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm" />
                    </div>
                </div>
                <div>
                    <label for="ps-notes" class="mb-1 block text-sm font-medium text-slate-700">Catatan Perkembangan / Arahan *</label>
                    <textarea id="ps-notes" v-model="statusForm.notes" rows="3" required placeholder="Jelaskan progres atau catatan perubahan status..." class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm" />
                    <p v-if="statusForm.errors.notes" role="alert" class="mt-1 text-xs text-rose-600">{{ statusForm.errors.notes }}</p>
                </div>
                <div>
                    <label for="ps-file" class="mb-1 block text-sm font-medium text-slate-700">Unggah Bukti Progres Privat (LoA / Screenshot OJS / Naskah)</label>
                    <input id="ps-file" type="file" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png" class="block w-full text-xs text-slate-600" @change="(e) => (statusForm.evidence_file = e.target.files?.[0] ?? null)" />
                </div>
                <div>
                    <label for="ps-url" class="mb-1 block text-sm font-medium text-slate-700">Atau Tautan Bukti / OJS</label>
                    <input id="ps-url" v-model="statusForm.external_url" type="url" placeholder="https://..." class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm" />
                </div>
            </form>
            <template #footer>
                <button type="button" class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700" @click="statusTarget = null">Batal</button>
                <button type="submit" form="pub-status-form" :disabled="statusForm.processing" class="rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white">Simpan Status</button>
            </template>
        </ModalDialog>

        <!-- Upload Document Version Modal -->
        <ModalDialog :open="Boolean(docTarget)" title="Tambah Versi Dokumen / Bukti Progres" :subtitle="docTarget ? docTarget.title : ''" @close="docTarget = null">
            <form id="pub-doc-form" class="space-y-4" @submit.prevent="submitDoc">
                <div>
                    <label for="pd-title" class="mb-1 block text-sm font-medium text-slate-700">Judul Dokumen *</label>
                    <input id="pd-title" v-model="docForm.title" type="text" required placeholder="Contoh: Bukti Submit OJS / LoA / Hasil Turnitin" class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm" />
                </div>
                <div>
                    <label for="pd-file" class="mb-1 block text-sm font-medium text-slate-700">Unggah Berkas Privat (PDF/DOCX/JPG/PNG)</label>
                    <div class="flex items-center gap-3 rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 py-3">
                        <Upload class="h-4 w-4 shrink-0 text-slate-500" aria-hidden="true" />
                        <input id="pd-file" type="file" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png" class="block w-full text-xs text-slate-600" @change="(e) => (docForm.file = e.target.files?.[0] ?? null)" />
                    </div>
                </div>
                <div>
                    <label for="pd-url" class="mb-1 block text-sm font-medium text-slate-700">Atau Tautan Eksternal</label>
                    <input id="pd-url" v-model="docForm.external_url" type="url" placeholder="https://..." class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm" />
                </div>
            </form>
            <template #footer>
                <button type="button" class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700" @click="docTarget = null">Batal</button>
                <button type="submit" form="pub-doc-form" :disabled="docForm.processing" class="rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white">Unggah Versi</button>
            </template>
        </ModalDialog>

        <!-- Timeline Status History Modal -->
        <ModalDialog :open="Boolean(historyTarget)" title="Riwayat Perubahan Status Publikasi" :subtitle="historyTarget ? historyTarget.title : ''" max-width="max-w-2xl" @close="historyTarget = null">
            <ol v-if="historyTarget" class="space-y-3 border-l-2 border-indigo-200 pl-4">
                <li v-for="h in historyTarget.histories" :key="h.id" class="relative rounded-xl border border-slate-100 bg-slate-50/70 p-3.5 text-xs">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-1.5">
                            <span v-if="h.from_status" class="text-slate-500">{{ h.from_status }} &rarr;</span>
                            <StatusBadge :label="h.to_status" :color="h.to_color" />
                        </div>
                        <span class="text-[11px] text-slate-400">{{ formatDateTime(h.changed_at) }}</span>
                    </div>
                    <p class="mt-1.5 text-slate-700">{{ h.notes || '—' }}</p>
                    <p class="mt-1 text-[11px] text-slate-500">Oleh: {{ h.actor_name }}</p>
                    <a v-if="h.evidence_download_url" :href="h.evidence_download_url" class="mt-2 inline-flex items-center gap-1 font-semibold text-indigo-700 underline">
                        <Download class="h-3.5 w-3.5" aria-hidden="true" />
                        <span>Unduh {{ h.evidence_title }}</span>
                    </a>
                </li>
            </ol>
            <template #footer>
                <button type="button" class="rounded-xl bg-slate-900 px-4 py-2 text-xs font-semibold text-white" @click="historyTarget = null">Tutup</button>
            </template>
        </ModalDialog>

        <!-- Research Profile Modal (Mahasiswa) -->
        <ModalDialog :open="researchModalOpen" title="Profil Riset &amp; Rencana Karya" max-width="max-w-xl" @close="researchModalOpen = false">
            <form id="rp-form" class="space-y-4" @submit.prevent="submitResearchProfile">
                <div>
                    <label for="rp-topic" class="mb-1 block text-sm font-medium text-slate-700">Topik Penelitian Utama *</label>
                    <input id="rp-topic" v-model="researchForm.research_topic" type="text" required class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm" />
                </div>
                <div>
                    <label for="rp-field" class="mb-1 block text-sm font-medium text-slate-700">Bidang Riset</label>
                    <input id="rp-field" v-model="researchForm.research_field" type="text" placeholder="Contoh: Computer Vision / NLP / RPL" class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm" />
                </div>
                <div>
                    <label for="rp-abs" class="mb-1 block text-sm font-medium text-slate-700">Ringkasan Rencana Penelitian</label>
                    <textarea id="rp-abs" v-model="researchForm.abstract_summary" rows="3" class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm" />
                </div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="rp-sub" class="mb-1 block text-sm font-medium text-slate-700">Target Tanggal Submit</label>
                        <input id="rp-sub" v-model="researchForm.target_submission_date" type="date" class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm" />
                    </div>
                    <div>
                        <label for="rp-acc" class="mb-1 block text-sm font-medium text-slate-700">Target Tanggal Accepted</label>
                        <input id="rp-acc" v-model="researchForm.target_acceptance_date" type="date" class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm" />
                    </div>
                </div>
            </form>
            <template #footer>
                <button type="button" class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700" @click="researchModalOpen = false">Batal</button>
                <button type="submit" form="rp-form" :disabled="researchForm.processing" class="rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white">Simpan Profil Riset</button>
            </template>
        </ModalDialog>
    </AppLayout>
</template>
