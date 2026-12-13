<script setup>
import { ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import {
    Download,
    Edit3,
    ExternalLink,
    NotebookPen,
    Plus,
    RotateCcw,
    Search,
    Send,
    Upload,
} from 'lucide-vue-next';
import AppLayout from '@/Layouts/AppLayout.vue';
import ModalDialog from '@/Components/ModalDialog.vue';
import Pagination from '@/Components/Pagination.vue';
import StatusBadge from '@/Components/StatusBadge.vue';

const props = defineProps({
    logs: { type: Object, required: true },
    supervisees: { type: Array, default: () => [] },
    followUpOptions: { type: Array, required: true },
    canCreateLog: { type: Boolean, default: false },
    isStudent: { type: Boolean, default: false },
    isLecturer: { type: Boolean, default: false },
    filters: { type: Object, required: true },
});

const search = ref(props.filters.search ?? '');
const followUpStatus = ref(props.filters.follow_up_status ?? '');

const applyFilters = () => {
    router.get(
        route('supervision-logs.index'),
        {
            search: search.value || undefined,
            follow_up_status: followUpStatus.value || undefined,
        },
        { preserveState: true, replace: true },
    );
};

const resetFilters = () => {
    search.value = '';
    followUpStatus.value = '';
    router.get(route('supervision-logs.index'), {}, { preserveState: true, replace: true });
};

// Create / Edit Supervision Log Modal (Lecturer)
const logModalOpen = ref(false);
const editingLog = ref(null);
const logForm = useForm({
    participant_id: props.supervisees[0]?.participant_id ?? '',
    consultation_date: new Date().toISOString().slice(0, 10),
    media_or_location: '',
    topic: '',
    supervisor_notes: '',
    action_items: '',
    target_completion_date: '',
    follow_up_status: 'pending',
});

const openCreateLog = () => {
    editingLog.value = null;
    logForm.reset();
    logForm.clearErrors();
    logForm.participant_id = props.supervisees[0]?.participant_id ?? '';
    logForm.consultation_date = new Date().toISOString().slice(0, 10);
    logForm.follow_up_status = 'pending';
    logModalOpen.value = true;
};

const openEditLog = (item) => {
    editingLog.value = item;
    logForm.clearErrors();
    logForm.participant_id = item.participant_id;
    logForm.consultation_date = item.consultation_date ?? '';
    logForm.media_or_location = item.media_or_location;
    logForm.topic = item.topic;
    logForm.supervisor_notes = item.supervisor_notes;
    logForm.action_items = item.action_items;
    logForm.target_completion_date = item.target_completion_date ?? '';
    logForm.follow_up_status = item.follow_up_status;
    logModalOpen.value = true;
};

const submitLog = () => {
    if (editingLog.value) {
        logForm.put(route('supervision-logs.update', editingLog.value.id), {
            preserveScroll: true,
            onSuccess: () => {
                logModalOpen.value = false;
            },
        });
    } else {
        logForm.post(route('supervision-logs.store'), {
            preserveScroll: true,
            onSuccess: () => {
                logModalOpen.value = false;
            },
        });
    }
};

// Student Follow-up & Manuscript Upload Modal
const followUpTarget = ref(null);
const followUpForm = useForm({
    student_follow_up_note: '',
    follow_up_status: 'in_progress',
    document_title: '',
    manuscript: null,
    external_url: '',
});

const openFollowUp = (item) => {
    followUpTarget.value = item;
    followUpForm.reset();
    followUpForm.clearErrors();
    followUpForm.student_follow_up_note = item.student_follow_up_note ?? '';
    followUpForm.follow_up_status = item.follow_up_status === 'completed' ? 'completed' : 'in_progress';
};

const handleManuscriptChange = (event) => {
    followUpForm.manuscript = event.target.files?.[0] ?? null;
};

const submitFollowUp = () => {
    if (!followUpTarget.value) return;
    followUpForm.post(route('supervision-logs.follow-up', followUpTarget.value.id), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            followUpTarget.value = null;
        },
    });
};
</script>

<template>
    <Head title="Logbook Bimbingan" />

    <AppLayout title="Catatan & Logbook Bimbingan Akademik">
        <div class="space-y-6">
            <section class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs">
                <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
                    <search class="flex-1">
                        <form class="grid grid-cols-1 gap-3 sm:grid-cols-12" @submit.prevent="applyFilters">
                            <div class="sm:col-span-6">
                                <label for="log-search" class="mb-1 block text-xs font-medium text-slate-600">Cari Pokok Bahasan / Catatan / Mahasiswa</label>
                                <div class="relative">
                                    <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" aria-hidden="true" />
                                    <input id="log-search" v-model="search" type="search" placeholder="Topik bimbingan, arahan revisi, nama mahasiswa..." class="block w-full rounded-xl border border-slate-300 py-2 pl-9 pr-3 text-sm" />
                                </div>
                            </div>
                            <div class="sm:col-span-3">
                                <label for="log-status" class="mb-1 block text-xs font-medium text-slate-600">Status Tindak Lanjut</label>
                                <select id="log-status" v-model="followUpStatus" class="block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                                    <option value="">Semua Status</option>
                                    <option v-for="opt in followUpOptions" :key="opt.value" :value="opt.value">{{ opt.label }}</option>
                                </select>
                            </div>
                            <div class="flex items-end gap-2 sm:col-span-3">
                                <button type="submit" class="inline-flex flex-1 items-center justify-center rounded-xl bg-slate-900 px-3.5 py-2 text-xs font-semibold text-white">Filter</button>
                                <button type="button" class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-slate-300 text-slate-600" aria-label="Reset filter" @click="resetFilters">
                                    <RotateCcw class="h-4 w-4" aria-hidden="true" />
                                </button>
                            </div>
                        </form>
                    </search>

                    <button
                        v-if="canCreateLog"
                        type="button"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700"
                        @click="openCreateLog"
                    >
                        <Plus class="h-4 w-4" aria-hidden="true" />
                        <span>Catat Hasil Bimbingan</span>
                    </button>
                </div>
            </section>

            <div v-if="logs.data.length === 0" class="rounded-2xl border border-slate-200/80 bg-white p-12 text-center text-sm text-slate-500">
                Belum ada catatan logbook bimbingan yang tersedia.
            </div>

            <div v-else class="space-y-4">
                <article v-for="log in logs.data" :key="log.id" class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs">
                    <div class="flex flex-col gap-3 border-b border-slate-100 pb-4 sm:flex-row sm:items-start sm:justify-between">
                        <div class="flex items-start gap-3">
                            <div class="mt-0.5 flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600">
                                <NotebookPen class="h-5 w-5" aria-hidden="true" />
                            </div>
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <h2 class="text-base font-bold text-slate-900">{{ log.topic }}</h2>
                                    <StatusBadge :label="log.follow_up_status_label" :color="log.follow_up_status_color" />
                                </div>
                                <p class="mt-1 text-xs text-slate-500">
                                    <strong>{{ log.student_name }}</strong> ({{ log.student_nim }}) · Pembimbing: {{ log.lecturer_name }} · {{ log.consultation_date }} · {{ log.media_or_location }}
                                </p>
                            </div>
                        </div>

                        <div class="flex items-center gap-2">
                            <button
                                v-if="isLecturer"
                                type="button"
                                class="inline-flex items-center gap-1 rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-indigo-50 hover:text-indigo-700"
                                @click="openEditLog(log)"
                            >
                                <Edit3 class="h-3.5 w-3.5" aria-hidden="true" />
                                <span>Ubah</span>
                            </button>
                            <button
                                v-if="isStudent"
                                type="button"
                                class="inline-flex items-center gap-1 rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-indigo-700"
                                @click="openFollowUp(log)"
                            >
                                <Send class="h-3.5 w-3.5" aria-hidden="true" />
                                <span>Tindak Lanjut &amp; Unggah Revisi</span>
                            </button>
                        </div>
                    </div>

                    <div class="mt-4 grid grid-cols-1 gap-4 text-sm md:grid-cols-2">
                        <div class="rounded-xl bg-slate-50 p-4">
                            <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">Catatan Pembimbing</p>
                            <p class="mt-1.5 whitespace-pre-line text-slate-800">{{ log.supervisor_notes }}</p>
                        </div>
                        <div class="rounded-xl bg-amber-50/70 p-4">
                            <p class="text-xs font-semibold tracking-wide text-amber-800 uppercase">Arahan Tindak Lanjut / Revisi</p>
                            <p class="mt-1.5 whitespace-pre-line text-amber-950">{{ log.action_items }}</p>
                            <p v-if="log.target_completion_date" class="mt-2 text-xs font-medium text-amber-800">
                                Target Penyelesaian: {{ log.target_completion_date }}
                            </p>
                        </div>
                    </div>

                    <div v-if="log.student_follow_up_note" class="mt-4 rounded-xl border border-emerald-200 bg-emerald-50/50 p-4 text-sm">
                        <p class="text-xs font-semibold tracking-wide text-emerald-800 uppercase">Laporan Tindak Lanjut Mahasiswa</p>
                        <p class="mt-1 whitespace-pre-line text-emerald-950">{{ log.student_follow_up_note }}</p>
                    </div>

                    <div v-if="log.documents.length > 0" class="mt-4 border-t border-slate-100 pt-4">
                        <p class="mb-2 text-xs font-semibold text-slate-600">Versi Naskah / Lampiran Revisi (Privat)</p>
                        <div class="flex flex-wrap gap-2">
                            <template v-for="doc in log.documents" :key="doc.id">
                                <a
                                    v-if="doc.download_url"
                                    :href="doc.download_url"
                                    class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-semibold text-indigo-700 hover:bg-indigo-50"
                                >
                                    <Download class="h-3.5 w-3.5" aria-hidden="true" />
                                    <span>v{{ doc.version_number }} · {{ doc.original_filename }}</span>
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

            <div v-if="logs.data.length > 0" class="rounded-2xl border border-slate-200/80 bg-white">
                <Pagination :links="logs.links" :from="logs.from" :to="logs.to" :total="logs.total" />
            </div>
        </div>

        <!-- Lecturer Create/Edit Log Modal -->
        <ModalDialog :open="logModalOpen" :title="editingLog ? 'Ubah Catatan Bimbingan' : 'Catat Hasil Bimbingan Baru'" max-width="max-w-2xl" @close="logModalOpen = false">
            <form id="log-form" class="space-y-4" @submit.prevent="submitLog">
                <div v-if="!editingLog">
                    <label for="lf-part" class="mb-1 block text-sm font-medium text-slate-700">Mahasiswa Bimbingan *</label>
                    <select id="lf-part" v-model="logForm.participant_id" required class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                        <option v-for="s in supervisees" :key="s.participant_id" :value="s.participant_id">{{ s.label }}</option>
                    </select>
                </div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="lf-date" class="mb-1 block text-sm font-medium text-slate-700">Tanggal Bimbingan *</label>
                        <input id="lf-date" v-model="logForm.consultation_date" type="date" required class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm" />
                    </div>
                    <div>
                        <label for="lf-loc" class="mb-1 block text-sm font-medium text-slate-700">Media / Lokasi *</label>
                        <input id="lf-loc" v-model="logForm.media_or_location" type="text" required placeholder="Ruang Dosen / Zoom / Google Meet" class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm" />
                    </div>
                </div>
                <div>
                    <label for="lf-topic" class="mb-1 block text-sm font-medium text-slate-700">Pokok Bahasan *</label>
                    <input id="lf-topic" v-model="logForm.topic" type="text" required class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm" />
                </div>
                <div>
                    <label for="lf-notes" class="mb-1 block text-sm font-medium text-slate-700">Catatan Pembimbing *</label>
                    <textarea id="lf-notes" v-model="logForm.supervisor_notes" rows="3" required class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm" />
                </div>
                <div>
                    <label for="lf-action" class="mb-1 block text-sm font-medium text-slate-700">Tindak Lanjut / Arahan Revisi *</label>
                    <textarea id="lf-action" v-model="logForm.action_items" rows="3" required class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm" />
                </div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="lf-target" class="mb-1 block text-sm font-medium text-slate-700">Target Penyelesaian</label>
                        <input id="lf-target" v-model="logForm.target_completion_date" type="date" class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm" />
                    </div>
                    <div>
                        <label for="lf-status" class="mb-1 block text-sm font-medium text-slate-700">Status Tindak Lanjut *</label>
                        <select id="lf-status" v-model="logForm.follow_up_status" class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                            <option v-for="opt in followUpOptions" :key="opt.value" :value="opt.value">{{ opt.label }}</option>
                        </select>
                    </div>
                </div>
            </form>
            <template #footer>
                <button type="button" class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700" @click="logModalOpen = false">Batal</button>
                <button type="submit" form="log-form" :disabled="logForm.processing" class="rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white">Simpan Catatan</button>
            </template>
        </ModalDialog>

        <!-- Student Follow-up & Manuscript Upload Modal -->
        <ModalDialog :open="Boolean(followUpTarget)" title="Laporkan Tindak Lanjut &amp; Unggah Revisi" :subtitle="followUpTarget ? followUpTarget.topic : ''" max-width="max-w-xl" @close="followUpTarget = null">
            <form id="followup-form" class="space-y-4" @submit.prevent="submitFollowUp">
                <div>
                    <label for="fu-status" class="mb-1 block text-sm font-medium text-slate-700">Progres Tindak Lanjut *</label>
                    <select id="fu-status" v-model="followUpForm.follow_up_status" class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                        <option value="in_progress">Dalam Proses</option>
                        <option value="completed">Selesai Dikerjakan (Siap Ditinjau Dosen)</option>
                    </select>
                </div>
                <div>
                    <label for="fu-note" class="mb-1 block text-sm font-medium text-slate-700">Ringkasan Perbaikan yang Dilakukan *</label>
                    <textarea id="fu-note" v-model="followUpForm.student_follow_up_note" rows="3" required class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm" />
                    <p v-if="followUpForm.errors.student_follow_up_note" role="alert" class="mt-1 text-xs text-rose-600">{{ followUpForm.errors.student_follow_up_note }}</p>
                </div>
                <div>
                    <label for="fu-title" class="mb-1 block text-sm font-medium text-slate-700">Judul Versi Naskah (Opsional)</label>
                    <input id="fu-title" v-model="followUpForm.document_title" type="text" placeholder="Contoh: Draft Revisi Metodologi v2" class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm" />
                </div>
                <div>
                    <label for="fu-file" class="mb-1 block text-sm font-medium text-slate-700">Unggah Berkas Revisi Privat (PDF/DOCX, Maks. 10 MB)</label>
                    <div class="flex items-center gap-3 rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 py-3">
                        <Upload class="h-4 w-4 shrink-0 text-slate-500" aria-hidden="true" />
                        <input id="fu-file" type="file" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png" class="block w-full text-xs text-slate-600" @change="handleManuscriptChange" />
                    </div>
                    <p v-if="followUpForm.errors.manuscript" role="alert" class="mt-1 text-xs text-rose-600">{{ followUpForm.errors.manuscript }}</p>
                </div>
                <div>
                    <label for="fu-url" class="mb-1 block text-sm font-medium text-slate-700">Atau Tautan Dokumen (Google Docs / Drive)</label>
                    <input id="fu-url" v-model="followUpForm.external_url" type="url" placeholder="https://docs.google.com/..." class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm" />
                    <p v-if="followUpForm.errors.external_url" role="alert" class="mt-1 text-xs text-rose-600">{{ followUpForm.errors.external_url }}</p>
                </div>
            </form>
            <template #footer>
                <button type="button" class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700" @click="followUpTarget = null">Batal</button>
                <button type="submit" form="followup-form" :disabled="followUpForm.processing" class="rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white">Kirim Tindak Lanjut</button>
            </template>
        </ModalDialog>
    </AppLayout>
</template>
