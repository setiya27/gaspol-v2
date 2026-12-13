<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import {
    CheckCircle2,
    CircleDashed,
    ClipboardCheck,
    Download,
    ExternalLink,
    FileCheck2,
    Plus,
    RotateCcw,
    Search,
    Send,
    Settings2,
    Upload,
} from 'lucide-vue-next';
import AppLayout from '@/Layouts/AppLayout.vue';
import MbkmDisclaimerBanner from '@/Components/MbkmDisclaimerBanner.vue';
import ModalDialog from '@/Components/ModalDialog.vue';
import Pagination from '@/Components/Pagination.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { useAuth } from '@/Composables/useAuth';

const props = defineProps({
    checklists: { type: Object, required: true },
    templates: { type: Array, required: true },
    participantOptions: { type: Array, default: () => [] },
    periods: { type: Array, required: true },
    statusOptions: { type: Array, required: true },
    canInitialize: { type: Boolean, default: false },
    canManageTemplates: { type: Boolean, default: false },
    filters: { type: Object, required: true },
});

const { appConfig, formatDateTime } = useAuth();

const search = ref(props.filters.search ?? '');
const periodId = ref(props.filters.period_id ?? '');
const status = ref(props.filters.status ?? '');

const applyFilters = () => {
    router.get(
        route('readiness.index'),
        {
            search: search.value || undefined,
            period_id: periodId.value || undefined,
            status: status.value || undefined,
        },
        { preserveState: true, replace: true },
    );
};

const resetFilters = () => {
    search.value = '';
    periodId.value = '';
    status.value = '';
    router.get(route('readiness.index'), {}, { preserveState: true, replace: true });
};

// Initialize Checklist Modal
const initOpen = ref(false);
const selectedParticipantId = ref(props.participantOptions[0]?.id ?? '');
const initForm = useForm({
    template_id: props.templates[0]?.id ?? '',
    publication_id: '',
});

const selectedParticipantPublications = computed(() => {
    const found = props.participantOptions.find((p) => p.id === selectedParticipantId.value);
    return found?.publications ?? [];
});

const openInitModal = () => {
    selectedParticipantId.value = props.participantOptions[0]?.id ?? '';
    initForm.reset();
    initForm.clearErrors();
    initForm.template_id = props.templates[0]?.id ?? '';
    initForm.publication_id = selectedParticipantPublications.value[0]?.id ?? '';
    initOpen.value = true;
};

const submitInit = () => {
    if (!selectedParticipantId.value) return;
    initForm
        .transform((data) => ({
            ...data,
            publication_id: data.publication_id === '' ? null : Number(data.publication_id),
        }))
        .post(route('readiness.initialize', selectedParticipantId.value), {
            preserveScroll: true,
            onSuccess: () => {
                initOpen.value = false;
            },
        });
};

// Item Evidence Modal (Mahasiswa / Admin)
const evidenceTarget = ref(null);
const evidenceForm = useForm({
    student_evidence_note: '',
    evidence_file: null,
    external_url: '',
});

const openEvidenceModal = (item) => {
    evidenceTarget.value = item;
    evidenceForm.reset();
    evidenceForm.clearErrors();
    evidenceForm.student_evidence_note = item.student_evidence_note ?? '';
    evidenceForm.external_url = item.document_external_url ?? '';
};

const submitEvidence = () => {
    if (!evidenceTarget.value) return;
    evidenceForm.post(route('readiness.item.evidence', evidenceTarget.value.id), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            evidenceTarget.value = null;
        },
    });
};

// Evaluate Checklist Modal (Lecturer / Admin)
const evalTarget = ref(null);
const evalForm = useForm({
    status: 'needs_improvement',
    recommendation_notes: '',
    items: [],
});

const openEvaluateModal = (chk) => {
    evalTarget.value = chk;
    evalForm.clearErrors();
    evalForm.status = chk.status === 'not_evaluated' ? 'needs_improvement' : chk.status;
    evalForm.recommendation_notes = chk.recommendation_notes ?? '';
    evalForm.items = chk.items.map((it) => ({
        id: it.id,
        code: it.code,
        label: it.label,
        is_required: it.is_required,
        is_fulfilled: Boolean(it.is_fulfilled),
        reviewer_note: it.reviewer_note ?? '',
    }));
};

const submitEvaluate = () => {
    if (!evalTarget.value) return;
    evalForm.patch(route('readiness.evaluate', evalTarget.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            evalTarget.value = null;
        },
    });
};

// Report MBKM Monitoring Modal
const mbkmTarget = ref(null);
const mbkmForm = useForm({
    mbkm_reported_at: new Date().toISOString().slice(0, 10),
    mbkm_notes: '',
});

const openMbkmModal = (chk) => {
    mbkmTarget.value = chk;
    mbkmForm.clearErrors();
    mbkmForm.mbkm_reported_at = new Date().toISOString().slice(0, 10);
    mbkmForm.mbkm_notes = chk.mbkm_notes ?? '';
};

const submitMbkmReport = () => {
    if (!mbkmTarget.value) return;
    mbkmForm.patch(route('readiness.report-mbkm', mbkmTarget.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            mbkmTarget.value = null;
        },
    });
};
</script>

<template>
    <Head title="Kesiapan Rekognisi Internal" />

    <AppLayout title="Pemeriksaan Kesiapan Rekognisi Internal">
        <div class="space-y-6">
            <!-- Mandatory Guardrail Banner -->
            <MbkmDisclaimerBanner />

            <!-- Filter & Actions -->
            <section class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs">
                <div class="flex flex-col gap-4 xl:flex-row xl:items-end xl:justify-between">
                    <search class="flex-1">
                        <form class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-12" @submit.prevent="applyFilters">
                            <div class="lg:col-span-5">
                                <label for="rd-search" class="mb-1 block text-xs font-medium text-slate-600">Cari Mahasiswa / NIM</label>
                                <div class="relative">
                                    <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" aria-hidden="true" />
                                    <input id="rd-search" v-model="search" type="search" placeholder="Nama mahasiswa atau NIM..." class="block w-full rounded-xl border border-slate-300 py-2 pl-9 pr-3 text-sm" />
                                </div>
                            </div>
                            <div class="lg:col-span-3">
                                <label for="rd-period" class="mb-1 block text-xs font-medium text-slate-600">Periode</label>
                                <select id="rd-period" v-model="periodId" class="block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                                    <option value="">Semua Periode</option>
                                    <option v-for="p in periods" :key="p.id" :value="String(p.id)">{{ p.name }}</option>
                                </select>
                            </div>
                            <div class="lg:col-span-2">
                                <label for="rd-status" class="mb-1 block text-xs font-medium text-slate-600">Status Internal</label>
                                <select id="rd-status" v-model="status" class="block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                                    <option value="">Semua Status</option>
                                    <option v-for="opt in statusOptions" :key="opt.value" :value="opt.value">{{ opt.label }}</option>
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
                        <Link
                            v-if="canManageTemplates"
                            :href="route('admin.readiness-templates.index')"
                            class="inline-flex items-center gap-1.5 rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                        >
                            <Settings2 class="h-4 w-4" aria-hidden="true" />
                            <span>Template Checklist</span>
                        </Link>
                        <button
                            v-if="canInitialize && templates.length > 0"
                            type="button"
                            class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700"
                            @click="openInitModal"
                        >
                            <Plus class="h-4 w-4" aria-hidden="true" />
                            <span>Buat Checklist Kesiapan</span>
                        </button>
                    </div>
                </div>
            </section>

            <!-- Checklists Feed -->
            <div v-if="checklists.data.length === 0" class="rounded-2xl border border-slate-200/80 bg-white p-12 text-center text-sm text-slate-500">
                Belum ada pemeriksaan checklist kesiapan rekognisi yang dibuat.
            </div>

            <div v-else class="space-y-6">
                <article v-for="chk in checklists.data" :key="chk.id" class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs">
                    <!-- Header -->
                    <div class="flex flex-col gap-4 border-b border-slate-100 pb-4 lg:flex-row lg:items-start lg:justify-between">
                        <div class="flex items-start gap-3">
                            <div class="mt-0.5 flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600">
                                <ClipboardCheck class="h-5 w-5" aria-hidden="true" />
                            </div>
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <h2 class="text-base font-bold text-slate-900">{{ chk.student_name }} ({{ chk.student_nim }})</h2>
                                    <StatusBadge :label="chk.status_label" :color="chk.status_color" />
                                </div>
                                <p class="mt-1 text-xs text-slate-500">
                                    {{ chk.period_name }} · Acuan: <span class="font-mono font-medium text-indigo-700">{{ chk.policy_reference }}</span> (v{{ chk.template_version }})
                                </p>
                                <p v-if="chk.publication_title" class="mt-1 text-xs text-slate-700">
                                    <strong>Karya:</strong> {{ chk.publication_title }}
                                    <span v-if="chk.publication_venue" class="text-slate-500"> ({{ chk.publication_venue }})</span>
                                </p>
                            </div>
                        </div>

                        <div class="flex flex-wrap gap-2">
                            <button
                                v-if="chk.can_evaluate"
                                type="button"
                                class="inline-flex items-center gap-1.5 rounded-xl bg-indigo-600 px-3.5 py-2 text-xs font-semibold text-white hover:bg-indigo-700"
                                @click="openEvaluateModal(chk)"
                            >
                                <FileCheck2 class="h-3.5 w-3.5" aria-hidden="true" />
                                <span>Evaluasi Checklist</span>
                            </button>
                            <button
                                v-if="chk.can_report_mbkm"
                                type="button"
                                class="inline-flex items-center gap-1.5 rounded-xl bg-violet-600 px-3.5 py-2 text-xs font-semibold text-white hover:bg-violet-700"
                                @click="openMbkmModal(chk)"
                            >
                                <Send class="h-3.5 w-3.5" aria-hidden="true" />
                                <span>Lapor Pengajuan di MBKM</span>
                            </button>
                        </div>
                    </div>

                    <!-- Progress & Ready CTA -->
                    <div class="mt-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <div class="flex-1">
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-medium text-slate-600">Kelengkapan Butir Wajib Terverifikasi</span>
                                <span class="font-bold text-slate-900">{{ chk.fulfilled_required }} / {{ chk.total_required }} butir</span>
                            </div>
                            <div class="mt-1.5 h-2.5 w-full overflow-hidden rounded-full bg-slate-100">
                                <div
                                    class="h-full rounded-full bg-emerald-500 transition-all"
                                    :style="{ width: `${Math.round((chk.fulfilled_required / Math.max(1, chk.total_required)) * 100)}%` }"
                                />
                            </div>
                        </div>

                        <a
                            v-if="chk.status === 'ready_to_apply' || chk.status === 'reported_to_mbkm'"
                            :href="appConfig.mbkm_url || 'https://mbkm.unimma.ac.id/'"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex shrink-0 items-center justify-center gap-1.5 rounded-xl bg-emerald-600 px-4 py-2.5 text-xs font-semibold text-white shadow-xs hover:bg-emerald-700"
                        >
                            <span>Ajukan Formal di MBKM UNIMMA</span>
                            <ExternalLink class="h-3.5 w-3.5" aria-hidden="true" />
                        </a>
                    </div>

                    <!-- Explicit Non-Official Disclaimer if Ready or Reported -->
                    <div
                        v-if="chk.status === 'ready_to_apply'"
                        class="mt-4 rounded-xl border border-emerald-200 bg-emerald-50/70 p-3.5 text-xs text-emerald-950"
                    >
                        <strong>Catatan Penting:</strong> Pernyataan <em>"Siap mengajukan (Internal)"</em> merupakan hasil pemeriksaan persiapan internal Prodi dan <strong>bukan</strong> persetujuan resmi rekognisi Universitas. Silakan lanjutkan pengajuan formal melalui <strong>https://mbkm.unimma.ac.id/</strong>.
                    </div>

                    <div
                        v-if="chk.mbkm_reported_at"
                        class="mt-4 rounded-xl border border-violet-200 bg-violet-50/70 p-3.5 text-xs text-violet-950"
                    >
                        <strong>Monitoring Pelaporan MBKM (Internal):</strong> Dilaporkan pada {{ formatDateTime(chk.mbkm_reported_at) }}.
                        <span v-if="chk.mbkm_notes"> Catatan: {{ chk.mbkm_notes }}</span>
                    </div>

                    <div v-if="chk.recommendation_notes" class="mt-4 rounded-xl bg-slate-50 p-3.5 text-xs text-slate-700">
                        <strong>Rekomendasi Evaluator ({{ chk.evaluator_name || 'Pembimbing/Admin' }}):</strong> {{ chk.recommendation_notes }}
                    </div>

                    <!-- Checklist Items -->
                    <ul class="mt-5 divide-y divide-slate-100 rounded-xl border border-slate-200/80">
                        <li v-for="item in chk.items" :key="item.id" class="flex flex-col gap-3 p-4 sm:flex-row sm:items-start sm:justify-between">
                            <div class="flex items-start gap-3">
                                <CheckCircle2 v-if="item.is_fulfilled" class="mt-0.5 h-5 w-5 shrink-0 text-emerald-600" aria-hidden="true" />
                                <CircleDashed v-else class="mt-0.5 h-5 w-5 shrink-0 text-amber-500" aria-hidden="true" />
                                <div class="text-xs">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="font-mono font-semibold text-indigo-700">{{ item.code }}</span>
                                        <span class="font-semibold text-slate-900">{{ item.label }}</span>
                                        <span v-if="item.is_required" class="rounded bg-rose-50 px-1.5 py-0.5 text-[10px] font-semibold text-rose-700">Wajib</span>
                                        <StatusBadge :label="item.is_fulfilled ? 'Terpenuhi' : 'Belum Terpenuhi'" :color="item.is_fulfilled ? 'emerald' : 'amber'" :dot="false" />
                                    </div>
                                    <p v-if="item.description" class="mt-1 text-slate-500">{{ item.description }}</p>
                                    <p v-if="item.student_evidence_note" class="mt-1.5 text-slate-700">
                                        <strong>Bukti Mahasiswa:</strong> {{ item.student_evidence_note }}
                                    </p>
                                    <div v-if="item.document_download_url || item.document_external_url" class="mt-1.5 flex flex-wrap gap-2">
                                        <a v-if="item.document_download_url" :href="item.document_download_url" class="inline-flex items-center gap-1 font-semibold text-indigo-700 underline">
                                            <Download class="h-3.5 w-3.5" aria-hidden="true" />
                                            <span>Unduh {{ item.document_filename }}</span>
                                        </a>
                                        <a v-if="item.document_external_url" :href="item.document_external_url" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 font-semibold text-sky-700 underline">
                                            <ExternalLink class="h-3.5 w-3.5" aria-hidden="true" />
                                            <span>Buka Tautan Bukti</span>
                                        </a>
                                    </div>
                                    <p v-if="item.reviewer_note" class="mt-1.5 rounded bg-amber-50 px-2 py-1 text-amber-900">
                                        <strong>Catatan Perbaikan ({{ item.verifier_name || 'Evaluator' }}):</strong> {{ item.reviewer_note }}
                                    </p>
                                </div>
                            </div>

                            <button
                                v-if="chk.can_upload_evidence"
                                type="button"
                                class="inline-flex shrink-0 items-center gap-1 rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-indigo-50 hover:text-indigo-700"
                                @click="openEvidenceModal(item)"
                            >
                                <Upload class="h-3.5 w-3.5" aria-hidden="true" />
                                <span>Lengkapi Bukti</span>
                            </button>
                        </li>
                    </ul>
                </article>
            </div>

            <div v-if="checklists.data.length > 0" class="rounded-2xl border border-slate-200/80 bg-white">
                <Pagination :links="checklists.links" :from="checklists.from" :to="checklists.to" :total="checklists.total" />
            </div>
        </div>

        <!-- Initialize Checklist Modal -->
        <ModalDialog :open="initOpen" title="Buat Checklist Kesiapan Rekognisi" subtitle="Checklist dibuat sebagai snapshot dari versi pedoman Universitas yang aktif." @close="initOpen = false">
            <form id="init-chk-form" class="space-y-4" @submit.prevent="submitInit">
                <div>
                    <label for="ic-part" class="mb-1 block text-sm font-medium text-slate-700">Peserta / Periode *</label>
                    <select id="ic-part" v-model="selectedParticipantId" required class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                        <option v-for="p in participantOptions" :key="p.id" :value="p.id">{{ p.label }}</option>
                    </select>
                </div>
                <div>
                    <label for="ic-tpl" class="mb-1 block text-sm font-medium text-slate-700">Template Pedoman *</label>
                    <select id="ic-tpl" v-model="initForm.template_id" required class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                        <option v-for="t in templates" :key="t.id" :value="t.id">{{ t.name }} ({{ t.policy_reference }} v{{ t.version }})</option>
                    </select>
                </div>
                <div v-if="selectedParticipantPublications.length > 0">
                    <label for="ic-pub" class="mb-1 block text-sm font-medium text-slate-700">Tautkan Karya Ilmiah (Opsional)</label>
                    <select id="ic-pub" v-model="initForm.publication_id" class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                        <option value="">-- Tidak ditautkan --</option>
                        <option v-for="pub in selectedParticipantPublications" :key="pub.id" :value="pub.id">{{ pub.title }}</option>
                    </select>
                </div>
            </form>
            <template #footer>
                <button type="button" class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700" @click="initOpen = false">Batal</button>
                <button type="submit" form="init-chk-form" :disabled="initForm.processing" class="rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white">Buat Checklist</button>
            </template>
        </ModalDialog>

        <!-- Upload Item Evidence Modal -->
        <ModalDialog :open="Boolean(evidenceTarget)" title="Lengkapi Bukti Butir Checklist" :subtitle="evidenceTarget ? `${evidenceTarget.code} — ${evidenceTarget.label}` : ''" @close="evidenceTarget = null">
            <form id="ev-form" class="space-y-4" @submit.prevent="submitEvidence">
                <div>
                    <label for="ev-note" class="mb-1 block text-sm font-medium text-slate-700">Keterangan / Ringkasan Bukti *</label>
                    <textarea id="ev-note" v-model="evidenceForm.student_evidence_note" rows="3" required placeholder="Contoh: Skor kemiripan Turnitin 14%, KRS TA semester 7 telah disetujui..." class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm" />
                    <p v-if="evidenceForm.errors.student_evidence_note" role="alert" class="mt-1 text-xs text-rose-600">{{ evidenceForm.errors.student_evidence_note }}</p>
                </div>
                <div>
                    <label for="ev-file" class="mb-1 block text-sm font-medium text-slate-700">Unggah Berkas Bukti Privat (PDF/DOCX/JPG/PNG, Maks. 10 MB)</label>
                    <input id="ev-file" type="file" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png" class="block w-full text-xs text-slate-600" @change="(e) => (evidenceForm.evidence_file = e.target.files?.[0] ?? null)" />
                </div>
                <div>
                    <label for="ev-url" class="mb-1 block text-sm font-medium text-slate-700">Atau Tautan Bukti (Opsional)</label>
                    <input id="ev-url" v-model="evidenceForm.external_url" type="url" placeholder="https://..." class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm" />
                </div>
            </form>
            <template #footer>
                <button type="button" class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700" @click="evidenceTarget = null">Batal</button>
                <button type="submit" form="ev-form" :disabled="evidenceForm.processing" class="rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white">Simpan Bukti</button>
            </template>
        </ModalDialog>

        <!-- Evaluate Checklist Modal -->
        <ModalDialog :open="Boolean(evalTarget)" title="Evaluasi Kesiapan Rekognisi Internal" :subtitle="evalTarget ? `${evalTarget.student_name} (${evalTarget.student_nim})` : ''" max-width="max-w-3xl" @close="evalTarget = null">
            <form id="eval-form" class="space-y-4" @submit.prevent="submitEvaluate">
                <div class="space-y-3">
                    <div v-for="(it, idx) in evalForm.items" :key="it.id" class="rounded-xl border border-slate-200 p-3.5">
                        <label class="flex cursor-pointer items-start gap-2.5 text-xs font-semibold text-slate-900">
                            <input v-model="evalForm.items[idx].is_fulfilled" type="checkbox" class="mt-0.5 h-4 w-4 rounded accent-emerald-600" />
                            <span>{{ it.code }} — {{ it.label }} <span v-if="it.is_required" class="text-rose-600">*</span></span>
                        </label>
                        <input
                            v-model="evalForm.items[idx].reviewer_note"
                            type="text"
                            placeholder="Catatan evaluasi / arahan perbaikan (opsional)..."
                            class="mt-2 block w-full rounded-lg border border-slate-200 px-3 py-1.5 text-xs"
                        />
                    </div>
                </div>

                <div>
                    <label for="ev-status" class="mb-1 block text-sm font-medium text-slate-700">Rekomendasi Status Kesiapan Internal *</label>
                    <select id="ev-status" v-model="evalForm.status" class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                        <option value="not_ready">Belum siap</option>
                        <option value="needs_improvement">Perlu perbaikan</option>
                        <option value="ready_to_apply">Siap mengajukan (Internal — Diarahkan ke MBKM UNIMMA)</option>
                        <option value="completed">Pendampingan GASPOL selesai</option>
                    </select>
                    <p v-if="evalForm.errors.status" role="alert" class="mt-1 text-xs font-medium text-rose-600">{{ evalForm.errors.status }}</p>
                </div>

                <div>
                    <label for="ev-rec" class="mb-1 block text-sm font-medium text-slate-700">Catatan Rekomendasi Evaluator</label>
                    <textarea id="ev-rec" v-model="evalForm.recommendation_notes" rows="3" class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm" />
                </div>
            </form>
            <template #footer>
                <button type="button" class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700" @click="evalTarget = null">Batal</button>
                <button type="submit" form="eval-form" :disabled="evalForm.processing" class="rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white">Simpan Evaluasi</button>
            </template>
        </ModalDialog>

        <!-- Report MBKM Modal -->
        <ModalDialog :open="Boolean(mbkmTarget)" title="Catat Pelaporan Pengajuan di MBKM UNIMMA" subtitle="Informasi ini murni untuk monitoring internal Prodi, bukan status resmi Universitas." @close="mbkmTarget = null">
            <form id="mbkm-form" class="space-y-4" @submit.prevent="submitMbkmReport">
                <div>
                    <label for="mb-date" class="mb-1 block text-sm font-medium text-slate-700">Tanggal Pengajuan di MBKM UNIMMA</label>
                    <input id="mb-date" v-model="mbkmForm.mbkm_reported_at" type="date" class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm" />
                </div>
                <div>
                    <label for="mb-notes" class="mb-1 block text-sm font-medium text-slate-700">Keterangan / Nomor Referensi Internal *</label>
                    <textarea id="mb-notes" v-model="mbkmForm.mbkm_notes" rows="3" required placeholder="Contoh: Telah mengunggah berkas pengajuan penyetaraan TA melalui https://mbkm.unimma.ac.id/ pada tanggal tersebut." class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm" />
                    <p v-if="mbkmForm.errors.mbkm_notes" role="alert" class="mt-1 text-xs text-rose-600">{{ mbkmForm.errors.mbkm_notes }}</p>
                </div>
            </form>
            <template #footer>
                <button type="button" class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700" @click="mbkmTarget = null">Batal</button>
                <button type="submit" form="mbkm-form" :disabled="mbkmForm.processing" class="rounded-xl bg-violet-600 px-4 py-2 text-sm font-semibold text-white">Simpan Laporan Monitoring</button>
            </template>
        </ModalDialog>
    </AppLayout>
</template>
