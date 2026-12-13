<script setup>
import { ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import {
    AlertTriangle,
    CheckCircle2,
    ClipboardCheck,
    ClipboardList,
    Clock,
    Download,
    Edit3,
    FileCheck2,
    Plus,
    RotateCcw,
    Search,
    Upload,
} from 'lucide-vue-next';
import AppLayout from '@/Layouts/AppLayout.vue';
import ModalDialog from '@/Components/ModalDialog.vue';
import Pagination from '@/Components/Pagination.vue';
import StatCard from '@/Components/StatCard.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { useAuth } from '@/Composables/useAuth';

const props = defineProps({
    registrations: { type: Object, required: true },
    openPeriods: { type: Array, required: true },
    periods: { type: Array, required: true },
    statusOptions: { type: Array, required: true },
    isStudent: { type: Boolean, default: false },
    hasStudentProfile: { type: Boolean, default: false },
    filters: { type: Object, required: true },
    summary: { type: Object, required: true },
});

const { can, formatDateTime } = useAuth();
const canReview = can('registrations.review');
const canApprove = can('participants.approve');

const search = ref(props.filters.search ?? '');
const periodId = ref(props.filters.period_id ?? '');
const status = ref(props.filters.status ?? '');

const applyFilters = () => {
    router.get(
        route('registrations.index'),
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
    router.get(route('registrations.index'), {}, { preserveState: true, replace: true });
};

// Create / Revise Registration Modal (Mahasiswa)
const registerModalOpen = ref(false);
const revisingItem = ref(null);

const registerForm = useForm({
    period_id: props.openPeriods[0]?.id ?? '',
    research_topic: '',
    publication_plan: '',
    target_venue: '',
    document: null,
});

const openRegisterModal = () => {
    revisingItem.value = null;
    registerForm.reset();
    registerForm.clearErrors();
    registerForm.period_id = props.openPeriods[0]?.id ?? '';
    registerModalOpen.value = true;
};

const openReviseModal = (reg) => {
    revisingItem.value = reg;
    registerForm.clearErrors();
    registerForm.period_id = reg.period_id;
    registerForm.research_topic = reg.research_topic;
    registerForm.publication_plan = reg.publication_plan;
    registerForm.target_venue = reg.target_venue ?? '';
    registerForm.document = null;
    registerModalOpen.value = true;
};

const closeRegisterModal = () => {
    registerModalOpen.value = false;
    revisingItem.value = null;
};

const handleFileChange = (event) => {
    registerForm.document = event.target.files?.[0] ?? null;
};

const submitRegistration = () => {
    if (revisingItem.value) {
        registerForm.post(route('registrations.update', revisingItem.value.id), {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => closeRegisterModal(),
        });
    } else {
        registerForm.post(route('registrations.store'), {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => closeRegisterModal(),
        });
    }
};

// Review Modal (Admin Prodi)
const reviewTarget = ref(null);
const reviewForm = useForm({
    status: 'under_review',
    admin_notes: '',
});

const openReviewModal = (reg) => {
    reviewTarget.value = reg;
    reviewForm.clearErrors();
    reviewForm.status = reg.status === 'revision_needed' ? 'revision_needed' : 'under_review';
    reviewForm.admin_notes = reg.admin_notes ?? '';
};

const submitReview = () => {
    if (!reviewTarget.value) return;
    reviewForm.patch(route('registrations.review', reviewTarget.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            reviewTarget.value = null;
        },
    });
};

// Decide Modal (Kaprodi / Admin berwenang)
const decideTarget = ref(null);
const decideForm = useForm({
    decision: 'accepted',
    notes: '',
});

const openDecideModal = (reg) => {
    decideTarget.value = reg;
    decideForm.clearErrors();
    decideForm.decision = 'accepted';
    decideForm.notes = reg.admin_notes ?? '';
};

const submitDecision = () => {
    if (!decideTarget.value) return;
    decideForm.patch(route('registrations.decide', decideTarget.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            decideTarget.value = null;
        },
    });
};
</script>

<template>
    <Head title="Pendaftaran Internal GASPOL" />

    <AppLayout title="Pendaftaran & Seleksi Internal GASPOL">
        <div class="space-y-6">
            <!-- Profile warning for Mahasiswa -->
            <div
                v-if="isStudent && !hasStudentProfile"
                role="alert"
                class="flex flex-col gap-3 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-amber-900 sm:flex-row sm:items-center sm:justify-between"
            >
                <div class="flex items-start gap-3">
                    <AlertTriangle class="mt-0.5 h-5 w-5 shrink-0 text-amber-600" aria-hidden="true" />
                    <div class="text-xs sm:text-sm">
                        <p class="font-semibold">Profil Akademik Belum Dilengkapi</p>
                        <p class="mt-0.5 text-amber-800">Lengkapi NIM, angkatan, semester, dan IPK Anda terlebih dahulu sebelum mendaftar periode GASPOL.</p>
                    </div>
                </div>
                <Link :href="route('student.profile.edit')" class="inline-flex shrink-0 items-center justify-center rounded-xl bg-amber-600 px-4 py-2 text-xs font-semibold text-white hover:bg-amber-700">
                    Lengkapi Profil
                </Link>
            </div>

            <!-- Summary Stats -->
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <StatCard :title="isStudent ? 'Total Pendaftaran Saya' : 'Total Pendaftar'" :value="summary.total" tone="indigo">
                    <template #icon><ClipboardList class="h-5 w-5" /></template>
                </StatCard>
                <StatCard title="Menunggu / Pemeriksaan" :value="summary.pending" tone="amber">
                    <template #icon><Clock class="h-5 w-5" /></template>
                </StatCard>
                <StatCard title="Ditetapkan Diterima" :value="summary.accepted" tone="emerald">
                    <template #icon><CheckCircle2 class="h-5 w-5" /></template>
                </StatCard>
            </div>

            <!-- Main Card -->
            <section class="rounded-2xl border border-slate-200/80 bg-white shadow-xs">
                <div class="flex flex-col gap-4 border-b border-slate-200/80 p-5 lg:flex-row lg:items-end lg:justify-between">
                    <search class="flex-1">
                        <form class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-12" @submit.prevent="applyFilters">
                            <div class="lg:col-span-5">
                                <label for="reg-search" class="mb-1 block text-xs font-medium text-slate-600">Cari Kode / Topik / Mahasiswa</label>
                                <div class="relative">
                                    <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" aria-hidden="true" />
                                    <input id="reg-search" v-model="search" type="search" placeholder="Kode pendaftaran, NIM, nama, topik..." class="block w-full rounded-xl border border-slate-300 py-2 pl-9 pr-3 text-sm" />
                                </div>
                            </div>
                            <div class="lg:col-span-3">
                                <label for="reg-period" class="mb-1 block text-xs font-medium text-slate-600">Periode</label>
                                <select id="reg-period" v-model="periodId" class="block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                                    <option value="">Semua Periode</option>
                                    <option v-for="p in periods" :key="p.id" :value="String(p.id)">{{ p.name }}</option>
                                </select>
                            </div>
                            <div class="lg:col-span-2">
                                <label for="reg-status" class="mb-1 block text-xs font-medium text-slate-600">Status</label>
                                <select id="reg-status" v-model="status" class="block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                                    <option value="">Semua</option>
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

                    <div v-if="isStudent" class="shrink-0">
                        <button
                            type="button"
                            :disabled="!hasStudentProfile || openPeriods.length === 0"
                            class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-xs hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-50 lg:w-auto"
                            @click="openRegisterModal"
                        >
                            <Plus class="h-4 w-4" aria-hidden="true" />
                            <span>{{ openPeriods.length > 0 ? 'Daftar Periode GASPOL' : 'Belum Ada Periode Dibuka' }}</span>
                        </button>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                        <thead class="bg-slate-50/80 text-xs font-semibold tracking-wide text-slate-500 uppercase">
                            <tr>
                                <th scope="col" class="px-6 py-3.5">Pendaftaran &amp; Mahasiswa</th>
                                <th scope="col" class="px-6 py-3.5">Topik &amp; Rencana Publikasi</th>
                                <th scope="col" class="px-6 py-3.5">Dokumen Awal (Privat)</th>
                                <th scope="col" class="px-6 py-3.5">Status</th>
                                <th scope="col" class="px-6 py-3.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            <tr v-if="registrations.data.length === 0">
                                <td colspan="5" class="px-6 py-12 text-center text-sm text-slate-500">
                                    Belum ada data pendaftaran internal GASPOL.
                                </td>
                            </tr>
                            <tr v-for="reg in registrations.data" :key="reg.id" class="hover:bg-slate-50/70">
                                <td class="px-6 py-4 align-top">
                                    <p class="font-mono text-xs font-semibold text-indigo-700">{{ reg.registration_code }}</p>
                                    <p class="mt-1 font-semibold text-slate-900">{{ reg.student_name }}</p>
                                    <p class="text-xs text-slate-500">
                                        NIM {{ reg.student_nim }} · Angk. {{ reg.student_angkatan }} · Sem {{ reg.student_semester }}
                                        <span v-if="reg.student_gpa"> · IPK {{ reg.student_gpa }}</span>
                                    </p>
                                    <p class="mt-1 text-[11px] text-slate-400">{{ reg.period_name }}</p>
                                </td>
                                <td class="max-w-md px-6 py-4 align-top">
                                    <p class="font-medium text-slate-900">{{ reg.research_topic }}</p>
                                    <p class="mt-1 line-clamp-2 text-xs text-slate-600">{{ reg.publication_plan }}</p>
                                    <p v-if="reg.target_venue" class="mt-1 text-[11px] text-slate-500">Target Jurnal/Konferensi: {{ reg.target_venue }}</p>
                                    <div v-if="reg.admin_notes" class="mt-2 rounded-lg bg-amber-50 px-2.5 py-1.5 text-xs text-amber-900">
                                        <strong>Catatan Prodi:</strong> {{ reg.admin_notes }}
                                    </div>
                                </td>
                                <td class="px-6 py-4 align-top">
                                    <div v-if="reg.documents.length === 0" class="text-xs text-slate-400">Tidak ada berkas</div>
                                    <ul v-else class="space-y-1.5">
                                        <li v-for="doc in reg.documents" :key="doc.id">
                                            <a
                                                :href="doc.download_url"
                                                class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1 text-xs font-medium text-indigo-700 hover:bg-indigo-50"
                                            >
                                                <Download class="h-3.5 w-3.5 shrink-0" aria-hidden="true" />
                                                <span class="max-w-36 truncate">v{{ doc.version_number }} · {{ doc.original_filename }}</span>
                                            </a>
                                        </li>
                                    </ul>
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 align-top">
                                    <StatusBadge :label="reg.status_label" :color="reg.status_color" />
                                    <p class="mt-1.5 text-[11px] text-slate-400">{{ formatDateTime(reg.created_at) }}</p>
                                    <Link
                                        v-if="reg.participant_id"
                                        :href="route('participants.show', reg.participant_id)"
                                        class="mt-1.5 inline-block text-xs font-semibold text-emerald-700 underline"
                                    >
                                        Lihat Data Peserta
                                    </Link>
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 align-top text-right">
                                    <div class="inline-flex flex-wrap justify-end gap-1.5">
                                        <button
                                            v-if="isStudent && reg.can_revise"
                                            type="button"
                                            class="inline-flex items-center gap-1 rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-medium text-slate-700 hover:bg-indigo-50 hover:text-indigo-700"
                                            @click="openReviseModal(reg)"
                                        >
                                            <Edit3 class="h-3.5 w-3.5" aria-hidden="true" />
                                            <span>Perbaiki</span>
                                        </button>
                                        <button
                                            v-if="canReview && reg.status !== 'accepted' && reg.status !== 'rejected'"
                                            type="button"
                                            class="inline-flex items-center gap-1 rounded-lg border border-indigo-200 bg-indigo-50 px-2.5 py-1.5 text-xs font-semibold text-indigo-700 hover:bg-indigo-100"
                                            @click="openReviewModal(reg)"
                                        >
                                            <FileCheck2 class="h-3.5 w-3.5" aria-hidden="true" />
                                            <span>Periksa</span>
                                        </button>
                                        <button
                                            v-if="canApprove && reg.status !== 'accepted' && reg.status !== 'rejected'"
                                            type="button"
                                            class="inline-flex items-center gap-1 rounded-lg bg-emerald-600 px-2.5 py-1.5 text-xs font-semibold text-white hover:bg-emerald-700"
                                            @click="openDecideModal(reg)"
                                        >
                                            <ClipboardCheck class="h-3.5 w-3.5" aria-hidden="true" />
                                            <span>Tetapkan</span>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <Pagination :links="registrations.links" :from="registrations.from" :to="registrations.to" :total="registrations.total" />
            </section>
        </div>

        <!-- Mahasiswa Registration / Revise Modal -->
        <ModalDialog
            :open="registerModalOpen"
            :title="revisingItem ? 'Perbaiki Pendaftaran Internal' : 'Form Pendaftaran Internal GASPOL'"
            subtitle="Dokumen yang diunggah disimpan pada private storage internal Program Studi."
            max-width="max-w-2xl"
            @close="closeRegisterModal"
        >
            <form id="register-form" class="space-y-4" @submit.prevent="submitRegistration">
                <div v-if="!revisingItem">
                    <label for="rf-period" class="mb-1 block text-sm font-medium text-slate-700">Periode GASPOL *</label>
                    <select id="rf-period" v-model="registerForm.period_id" required class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                        <option v-for="p in openPeriods" :key="p.id" :value="p.id">
                            {{ p.name }} ({{ p.code }})
                        </option>
                    </select>
                    <p v-if="registerForm.errors.period_id" role="alert" class="mt-1 text-xs text-rose-600">{{ registerForm.errors.period_id }}</p>
                </div>

                <div>
                    <label for="rf-topic" class="mb-1 block text-sm font-medium text-slate-700">Topik / Minat Penelitian *</label>
                    <input id="rf-topic" v-model="registerForm.research_topic" type="text" required placeholder="Contoh: Deteksi Penyakit Daun Padi Menggunakan Vision Transformer" class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm" />
                    <p v-if="registerForm.errors.research_topic" role="alert" class="mt-1 text-xs text-rose-600">{{ registerForm.errors.research_topic }}</p>
                </div>

                <div>
                    <label for="rf-plan" class="mb-1 block text-sm font-medium text-slate-700">Rencana Karya / Potensi Publikasi *</label>
                    <textarea id="rf-plan" v-model="registerForm.publication_plan" rows="4" required placeholder="Jelaskan ringkasan gagasan penelitian, metode, dan kesiapan draft artikel..." class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm" />
                    <p v-if="registerForm.errors.publication_plan" role="alert" class="mt-1 text-xs text-rose-600">{{ registerForm.errors.publication_plan }}</p>
                </div>

                <div>
                    <label for="rf-venue" class="mb-1 block text-sm font-medium text-slate-700">Target Jurnal / Konferensi (Opsional)</label>
                    <input id="rf-venue" v-model="registerForm.target_venue" type="text" placeholder="Contoh: Jurnal Nasional Terakreditasi Sinta 2" class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm" />
                </div>

                <div>
                    <label for="rf-doc" class="mb-1 block text-sm font-medium text-slate-700">Dokumen Awal Internal (PDF/DOCX/JPG/PNG, Maks. 10 MB)</label>
                    <div class="flex items-center gap-3 rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 py-3">
                        <Upload class="h-4 w-4 shrink-0 text-slate-500" aria-hidden="true" />
                        <input id="rf-doc" type="file" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png" class="block w-full text-xs text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-indigo-600 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white hover:file:bg-indigo-700" @change="handleFileChange" />
                    </div>
                    <p v-if="registerForm.errors.document" role="alert" class="mt-1 text-xs text-rose-600">{{ registerForm.errors.document }}</p>
                </div>
            </form>

            <template #footer>
                <button type="button" class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700" @click="closeRegisterModal">Batal</button>
                <button type="submit" form="register-form" :disabled="registerForm.processing" class="rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                    {{ registerForm.processing ? 'Mengirim...' : revisingItem ? 'Simpan Perbaikan' : 'Kirim Pendaftaran' }}
                </button>
            </template>
        </ModalDialog>

        <!-- Admin Review Modal -->
        <ModalDialog :open="Boolean(reviewTarget)" title="Pemeriksaan Kelengkapan Pendaftaran" :subtitle="reviewTarget ? `${reviewTarget.registration_code} · ${reviewTarget.student_name}` : ''" @close="reviewTarget = null">
            <form id="review-form" class="space-y-4" @submit.prevent="submitReview">
                <div>
                    <label for="rv-status" class="mb-1 block text-sm font-medium text-slate-700">Status Pemeriksaan *</label>
                    <select id="rv-status" v-model="reviewForm.status" class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                        <option value="under_review">Sedang Diperiksa (Lengkap / Siap Diputuskan)</option>
                        <option value="revision_needed">Perlu Perbaikan oleh Mahasiswa</option>
                    </select>
                </div>
                <div>
                    <label for="rv-notes" class="mb-1 block text-sm font-medium text-slate-700">Catatan Pemeriksaan</label>
                    <textarea id="rv-notes" v-model="reviewForm.admin_notes" rows="4" placeholder="Tuliskan catatan kelengkapan atau poin yang perlu diperbaiki mahasiswa..." class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm" />
                </div>
            </form>
            <template #footer>
                <button type="button" class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700" @click="reviewTarget = null">Batal</button>
                <button type="submit" form="review-form" :disabled="reviewForm.processing" class="rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white">Simpan Pemeriksaan</button>
            </template>
        </ModalDialog>

        <!-- Kaprodi / Admin Approval Modal -->
        <ModalDialog :open="Boolean(decideTarget)" title="Penetapan Peserta GASPOL" :subtitle="decideTarget ? `${decideTarget.registration_code} · ${decideTarget.student_name}` : ''" @close="decideTarget = null">
            <form id="decide-form" class="space-y-4" @submit.prevent="submitDecision">
                <fieldset class="space-y-2">
                    <legend class="text-sm font-medium text-slate-700">Keputusan Seleksi Internal *</legend>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <label class="flex cursor-pointer items-center gap-2.5 rounded-xl border border-emerald-200 bg-emerald-50/60 p-3 text-sm font-medium text-emerald-900">
                            <input v-model="decideForm.decision" type="radio" value="accepted" class="accent-emerald-600" />
                            <span>Tetapkan Diterima</span>
                        </label>
                        <label class="flex cursor-pointer items-center gap-2.5 rounded-xl border border-rose-200 bg-rose-50/60 p-3 text-sm font-medium text-rose-900">
                            <input v-model="decideForm.decision" type="radio" value="rejected" class="accent-rose-600" />
                            <span>Tidak Diterima</span>
                        </label>
                    </div>
                    <p v-if="decideForm.errors.decision" role="alert" class="text-xs text-rose-600">{{ decideForm.errors.decision }}</p>
                </fieldset>
                <div>
                    <label for="dc-notes" class="mb-1 block text-sm font-medium text-slate-700">Catatan Keputusan</label>
                    <textarea id="dc-notes" v-model="decideForm.notes" rows="3" placeholder="Opsional: alasan penetapan atau rekomendasi awal..." class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm" />
                </div>
            </form>
            <template #footer>
                <button type="button" class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700" @click="decideTarget = null">Batal</button>
                <button type="submit" form="decide-form" :disabled="decideForm.processing" class="rounded-xl bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700">
                    Simpan Keputusan
                </button>
            </template>
        </ModalDialog>
    </AppLayout>
</template>
