<script setup>
import { ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import {
    Archive,
    CalendarCheck2,
    CalendarRange,
    Clock,
    Edit3,
    Plus,
    RotateCcw,
    Search,
} from 'lucide-vue-next';
import AppLayout from '@/Layouts/AppLayout.vue';
import ModalDialog from '@/Components/ModalDialog.vue';
import Pagination from '@/Components/Pagination.vue';
import StatCard from '@/Components/StatCard.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { useAuth } from '@/Composables/useAuth';
import { confirmAction } from '@/utils/swal';

const props = defineProps({
    periods: { type: Object, required: true },
    statusOptions: { type: Array, required: true },
    filters: { type: Object, required: true },
    summary: { type: Object, required: true },
});

const { can, formatDateTime } = useAuth();
const canManage = can('periods.manage');

const search = ref(props.filters.search ?? '');
const status = ref(props.filters.status ?? '');
const archived = ref(props.filters.archived ?? 'active');

const applyFilters = () => {
    router.get(
        route('periods.index'),
        {
            search: search.value || undefined,
            status: status.value || undefined,
            archived: archived.value || undefined,
        },
        { preserveState: true, preserveScroll: true, replace: true },
    );
};

const resetFilters = () => {
    search.value = '';
    status.value = '';
    archived.value = 'active';
    router.get(route('periods.index'), {}, { preserveState: true, replace: true });
};

const modalOpen = ref(false);
const editingPeriod = ref(null);

const form = useForm({
    code: '',
    name: '',
    academic_year: '2026/2027',
    semester_type: 'ganjil',
    registration_open_at: '',
    registration_close_at: '',
    start_date: '',
    end_date: '',
    quota: '',
    min_semester: '',
    min_gpa: '',
    status: 'draft',
    description: '',
});

const openCreateModal = () => {
    editingPeriod.value = null;
    form.reset();
    form.clearErrors();
    form.academic_year = '2026/2027';
    form.semester_type = 'ganjil';
    form.status = 'draft';
    modalOpen.value = true;
};

const openEditModal = (period) => {
    editingPeriod.value = period;
    form.clearErrors();
    form.code = period.code;
    form.name = period.name;
    form.academic_year = period.academic_year;
    form.semester_type = period.semester_type;
    form.registration_open_at = period.registration_open_at ?? '';
    form.registration_close_at = period.registration_close_at ?? '';
    form.start_date = period.start_date ?? '';
    form.end_date = period.end_date ?? '';
    form.quota = period.quota ?? '';
    form.min_semester = period.min_semester ?? '';
    form.min_gpa = period.min_gpa ?? '';
    form.status = period.status;
    form.description = period.description ?? '';
    modalOpen.value = true;
};

const closeModal = () => {
    modalOpen.value = false;
    editingPeriod.value = null;
    form.clearErrors();
};

const submitPeriod = () => {
    const payload = (data) => ({
        ...data,
        quota: data.quota === '' ? null : Number(data.quota),
        min_semester: data.min_semester === '' ? null : Number(data.min_semester),
        min_gpa: data.min_gpa === '' ? null : Number(data.min_gpa),
    });

    if (editingPeriod.value) {
        form.transform(payload).put(route('periods.update', editingPeriod.value.id), {
            preserveScroll: true,
            onSuccess: () => closeModal(),
        });
    } else {
        form.transform(payload).post(route('periods.store'), {
            preserveScroll: true,
            onSuccess: () => closeModal(),
        });
    }
};

const handleToggleArchive = async (period) => {
    const action = period.is_archived ? 'Pulihkan' : 'Arsipkan';
    const ok = await confirmAction({
        title: `${action} Periode?`,
        text: `Periode ${period.name} (${period.code}) akan di-${action.toLowerCase()}.`,
        confirmButtonText: `Ya, ${action}`,
        icon: period.is_archived ? 'question' : 'warning',
    });

    if (ok) {
        router.patch(route('periods.archive', period.id), {}, { preserveScroll: true });
    }
};
</script>

<template>
    <Head title="Periode GASPOL" />

    <AppLayout title="Periode & Batch GASPOL">
        <div class="space-y-6">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <StatCard title="Total Periode" :value="summary.total" tone="indigo">
                    <template #icon><CalendarRange class="h-5 w-5" /></template>
                </StatCard>
                <StatCard title="Pendaftaran Dibuka" :value="summary.open" tone="emerald">
                    <template #icon><CalendarCheck2 class="h-5 w-5" /></template>
                </StatCard>
                <StatCard title="Sedang Berjalan" :value="summary.ongoing" tone="sky">
                    <template #icon><Clock class="h-5 w-5" /></template>
                </StatCard>
                <StatCard title="Diarsipkan" :value="summary.archived" tone="amber">
                    <template #icon><Archive class="h-5 w-5" /></template>
                </StatCard>
            </div>

            <section class="rounded-2xl border border-slate-200/80 bg-white shadow-xs">
                <div class="flex flex-col gap-4 border-b border-slate-200/80 p-5 lg:flex-row lg:items-end lg:justify-between">
                    <search class="flex-1">
                        <form class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-12" @submit.prevent="applyFilters">
                            <div class="lg:col-span-5">
                                <label for="period-search" class="mb-1 block text-xs font-medium text-slate-600">Cari Kode / Nama Periode</label>
                                <div class="relative">
                                    <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" aria-hidden="true" />
                                    <input
                                        id="period-search"
                                        v-model="search"
                                        type="search"
                                        placeholder="Contoh: GASPOL-2026..."
                                        class="block w-full rounded-xl border border-slate-300 py-2 pl-9 pr-3 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                                    />
                                </div>
                            </div>

                            <div class="lg:col-span-3">
                                <label for="period-status" class="mb-1 block text-xs font-medium text-slate-600">Status</label>
                                <select
                                    id="period-status"
                                    v-model="status"
                                    class="block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                                >
                                    <option value="">Semua Status</option>
                                    <option v-for="opt in statusOptions" :key="opt.value" :value="opt.value">{{ opt.label }}</option>
                                </select>
                            </div>

                            <div class="lg:col-span-2">
                                <label for="period-archived" class="mb-1 block text-xs font-medium text-slate-600">Arsip</label>
                                <select
                                    id="period-archived"
                                    v-model="archived"
                                    class="block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                                >
                                    <option value="active">Aktif</option>
                                    <option value="archived">Diarsipkan</option>
                                    <option value="all">Semua</option>
                                </select>
                            </div>

                            <div class="flex items-end gap-2 lg:col-span-2">
                                <button type="submit" class="inline-flex flex-1 items-center justify-center rounded-xl bg-slate-900 px-3.5 py-2 text-xs font-semibold text-white hover:bg-slate-800">
                                    Filter
                                </button>
                                <button
                                    type="button"
                                    class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-slate-300 text-slate-600 hover:bg-slate-50"
                                    aria-label="Reset filter periode"
                                    @click="resetFilters"
                                >
                                    <RotateCcw class="h-4 w-4" aria-hidden="true" />
                                </button>
                            </div>
                        </form>
                    </search>

                    <div v-if="canManage" class="shrink-0">
                        <button
                            type="button"
                            class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-xs hover:bg-indigo-700 lg:w-auto"
                            @click="openCreateModal"
                        >
                            <Plus class="h-4 w-4" aria-hidden="true" />
                            <span>Buat Periode Baru</span>
                        </button>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                        <thead class="bg-slate-50/80 text-xs font-semibold tracking-wide text-slate-500 uppercase">
                            <tr>
                                <th scope="col" class="px-6 py-3.5">Periode</th>
                                <th scope="col" class="px-6 py-3.5">Jadwal Pendaftaran</th>
                                <th scope="col" class="px-6 py-3.5">Prasyarat &amp; Kuota</th>
                                <th scope="col" class="px-6 py-3.5">Pendaftar / Peserta</th>
                                <th scope="col" class="px-6 py-3.5">Status</th>
                                <th v-if="canManage" scope="col" class="px-6 py-3.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            <tr v-if="periods.data.length === 0">
                                <td :colspan="canManage ? 6 : 5" class="px-6 py-12 text-center text-sm text-slate-500">
                                    Belum ada data periode GASPOL yang sesuai.
                                </td>
                            </tr>
                            <tr v-for="period in periods.data" :key="period.id" class="hover:bg-slate-50/70">
                                <td class="px-6 py-4">
                                    <p class="font-semibold text-slate-900">{{ period.name }}</p>
                                    <p class="mt-0.5 font-mono text-xs text-indigo-600">{{ period.code }}</p>
                                    <p class="mt-0.5 text-xs text-slate-500">TA {{ period.academic_year }} · Semester {{ period.semester_type }}</p>
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 text-xs text-slate-600">
                                    <p><span class="text-slate-400">Buka:</span> {{ formatDateTime(period.registration_open_label) }}</p>
                                    <p class="mt-0.5"><span class="text-slate-400">Tutup:</span> {{ formatDateTime(period.registration_close_label) }}</p>
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 text-xs text-slate-600">
                                    <p>Kuota: <strong class="text-slate-800">{{ period.quota ?? 'Tidak dibatasi' }}</strong></p>
                                    <p class="mt-0.5">
                                        Min. Sem: <strong>{{ period.min_semester ?? '—' }}</strong> · Min. IPK: <strong>{{ period.min_gpa ?? '—' }}</strong>
                                    </p>
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 text-xs">
                                    <span class="font-semibold text-slate-900">{{ period.registrations_count }}</span> pendaftar /
                                    <span class="font-semibold text-emerald-700">{{ period.participants_count }}</span> peserta
                                </td>
                                <td class="whitespace-nowrap px-6 py-4">
                                    <div class="flex flex-col items-start gap-1">
                                        <StatusBadge :label="period.status_label" :color="period.status_color" />
                                        <span v-if="period.is_archived" class="rounded bg-slate-200 px-1.5 py-0.5 text-[10px] font-semibold text-slate-700">
                                            Arsip
                                        </span>
                                    </div>
                                </td>
                                <td v-if="canManage" class="whitespace-nowrap px-6 py-4 text-right">
                                    <div class="inline-flex items-center gap-1.5">
                                        <button
                                            type="button"
                                            class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 text-slate-600 hover:border-indigo-300 hover:bg-indigo-50 hover:text-indigo-700"
                                            :aria-label="`Ubah periode ${period.name}`"
                                            @click="openEditModal(period)"
                                        >
                                            <Edit3 class="h-4 w-4" aria-hidden="true" />
                                        </button>
                                        <button
                                            type="button"
                                            class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 text-slate-600 hover:border-amber-300 hover:bg-amber-50 hover:text-amber-700"
                                            :aria-label="period.is_archived ? `Pulihkan ${period.name}` : `Arsipkan ${period.name}`"
                                            @click="handleToggleArchive(period)"
                                        >
                                            <Archive class="h-4 w-4" aria-hidden="true" />
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <Pagination :links="periods.links" :from="periods.from" :to="periods.to" :total="periods.total" />
            </section>
        </div>

        <ModalDialog
            :open="modalOpen"
            :title="editingPeriod ? 'Ubah Periode GASPOL' : 'Buat Periode GASPOL Baru'"
            subtitle="Atur jadwal pendaftaran internal, kuota, dan prasyarat minimum (opsional)."
            max-width="max-w-2xl"
            @close="closeModal"
        >
            <form id="period-form" class="space-y-4" @submit.prevent="submitPeriod">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="p-code" class="mb-1 block text-sm font-medium text-slate-700">Kode Periode *</label>
                        <input id="p-code" v-model="form.code" type="text" required placeholder="GASPOL-2026-GJL" class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm uppercase" />
                        <p v-if="form.errors.code" role="alert" class="mt-1 text-xs text-rose-600">{{ form.errors.code }}</p>
                    </div>
                    <div>
                        <label for="p-name" class="mb-1 block text-sm font-medium text-slate-700">Nama Periode *</label>
                        <input id="p-name" v-model="form.name" type="text" required placeholder="GASPOL Batch Ganjil 2026/2027" class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm" />
                        <p v-if="form.errors.name" role="alert" class="mt-1 text-xs text-rose-600">{{ form.errors.name }}</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div>
                        <label for="p-ay" class="mb-1 block text-sm font-medium text-slate-700">Tahun Akademik *</label>
                        <input id="p-ay" v-model="form.academic_year" type="text" required placeholder="2026/2027" class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm" />
                    </div>
                    <div>
                        <label for="p-sem" class="mb-1 block text-sm font-medium text-slate-700">Semester *</label>
                        <select id="p-sem" v-model="form.semester_type" class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                            <option value="ganjil">Ganjil</option>
                            <option value="genap">Genap</option>
                        </select>
                    </div>
                    <div>
                        <label for="p-status" class="mb-1 block text-sm font-medium text-slate-700">Status *</label>
                        <select id="p-status" v-model="form.status" class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                            <option v-for="opt in statusOptions" :key="opt.value" :value="opt.value">{{ opt.label }}</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="p-reg-open" class="mb-1 block text-sm font-medium text-slate-700">Buka Pendaftaran *</label>
                        <input id="p-reg-open" v-model="form.registration_open_at" type="datetime-local" required class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm" />
                        <p v-if="form.errors.registration_open_at" role="alert" class="mt-1 text-xs text-rose-600">{{ form.errors.registration_open_at }}</p>
                    </div>
                    <div>
                        <label for="p-reg-close" class="mb-1 block text-sm font-medium text-slate-700">Tutup Pendaftaran *</label>
                        <input id="p-reg-close" v-model="form.registration_close_at" type="datetime-local" required class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm" />
                        <p v-if="form.errors.registration_close_at" role="alert" class="mt-1 text-xs text-rose-600">{{ form.errors.registration_close_at }}</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="p-start" class="mb-1 block text-sm font-medium text-slate-700">Tanggal Mulai Program *</label>
                        <input id="p-start" v-model="form.start_date" type="date" required class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm" />
                    </div>
                    <div>
                        <label for="p-end" class="mb-1 block text-sm font-medium text-slate-700">Tanggal Selesai Program *</label>
                        <input id="p-end" v-model="form.end_date" type="date" required class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm" />
                        <p v-if="form.errors.end_date" role="alert" class="mt-1 text-xs text-rose-600">{{ form.errors.end_date }}</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div>
                        <label for="p-quota" class="mb-1 block text-sm font-medium text-slate-700">Kuota Peserta</label>
                        <input id="p-quota" v-model="form.quota" type="number" min="1" placeholder="Opsional" class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm" />
                    </div>
                    <div>
                        <label for="p-min-sem" class="mb-1 block text-sm font-medium text-slate-700">Min. Semester</label>
                        <input id="p-min-sem" v-model="form.min_semester" type="number" min="1" max="14" placeholder="Contoh: 5" class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm" />
                    </div>
                    <div>
                        <label for="p-min-gpa" class="mb-1 block text-sm font-medium text-slate-700">Min. IPK</label>
                        <input id="p-min-gpa" v-model="form.min_gpa" type="number" step="0.01" min="0" max="4" placeholder="Contoh: 3.00" class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm" />
                    </div>
                </div>

                <div>
                    <label for="p-desc" class="mb-1 block text-sm font-medium text-slate-700">Keterangan Periode</label>
                    <textarea id="p-desc" v-model="form.description" rows="3" class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm" />
                </div>
            </form>

            <template #footer>
                <button type="button" class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700" @click="closeModal">Batal</button>
                <button type="submit" form="period-form" :disabled="form.processing" class="rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700 disabled:opacity-60">
                    {{ form.processing ? 'Menyimpan...' : editingPeriod ? 'Simpan Perubahan' : 'Buat Periode' }}
                </button>
            </template>
        </ModalDialog>
    </AppLayout>
</template>
