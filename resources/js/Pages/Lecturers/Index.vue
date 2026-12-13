<script setup>
import { ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { Edit3, Plus, RotateCcw, Search, UserCheck, UserCog, Users } from 'lucide-vue-next';
import AppLayout from '@/Layouts/AppLayout.vue';
import ModalDialog from '@/Components/ModalDialog.vue';
import Pagination from '@/Components/Pagination.vue';
import StatCard from '@/Components/StatCard.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { useAuth } from '@/Composables/useAuth';

const props = defineProps({
    lecturers: { type: Object, required: true },
    unlinkedUsers: { type: Array, default: () => [] },
    filters: { type: Object, required: true },
    summary: { type: Object, required: true },
});

const { can } = useAuth();
const canManage = can('lecturers.manage');

const search = ref(props.filters.search ?? '');
const status = ref(props.filters.status ?? '');

const applyFilters = () => {
    router.get(
        route('lecturers.index'),
        { search: search.value || undefined, status: status.value || undefined },
        { preserveState: true, replace: true },
    );
};

const resetFilters = () => {
    search.value = '';
    status.value = '';
    router.get(route('lecturers.index'), {}, { preserveState: true, replace: true });
};

const modalOpen = ref(false);
const editingLecturer = ref(null);

const form = useForm({
    user_id: '',
    name: '',
    email: '',
    password: '',
    nidn: '',
    nip: '',
    academic_title: '',
    expertise: '',
    max_supervisees: 10,
    phone: '',
    is_active: true,
});

const openCreate = () => {
    editingLecturer.value = null;
    form.reset();
    form.clearErrors();
    form.max_supervisees = 10;
    form.is_active = true;
    modalOpen.value = true;
};

const openEdit = (item) => {
    editingLecturer.value = item;
    form.clearErrors();
    form.user_id = item.user_id;
    form.name = item.name;
    form.email = item.email;
    form.nidn = item.nidn;
    form.nip = item.nip ?? '';
    form.academic_title = item.academic_title ?? '';
    form.expertise = item.expertise ?? '';
    form.max_supervisees = item.max_supervisees;
    form.phone = item.phone ?? '';
    form.is_active = Boolean(item.is_active);
    modalOpen.value = true;
};

const closeModal = () => {
    modalOpen.value = false;
    editingLecturer.value = null;
};

const submitLecturer = () => {
    if (editingLecturer.value) {
        form.put(route('lecturers.update', editingLecturer.value.id), {
            preserveScroll: true,
            onSuccess: () => closeModal(),
        });
    } else {
        form.transform((data) => ({
            ...data,
            user_id: data.user_id === '' ? null : Number(data.user_id),
        })).post(route('lecturers.store'), {
            preserveScroll: true,
            onSuccess: () => closeModal(),
        });
    }
};
</script>

<template>
    <Head title="Dosen Pembimbing" />

    <AppLayout title="Manajemen Dosen Pembimbing">
        <div class="space-y-6">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <StatCard title="Total Dosen Terdaftar" :value="summary.total" tone="indigo">
                    <template #icon><UserCog class="h-5 w-5" /></template>
                </StatCard>
                <StatCard title="Dosen Aktif Membimbing" :value="summary.active" tone="emerald">
                    <template #icon><UserCheck class="h-5 w-5" /></template>
                </StatCard>
                <StatCard title="Total Kapasitas Kuota" :value="summary.total_capacity" subtitle="Akumulasi kuota bimbingan aktif" tone="sky">
                    <template #icon><Users class="h-5 w-5" /></template>
                </StatCard>
            </div>

            <section class="rounded-2xl border border-slate-200/80 bg-white shadow-xs">
                <div class="flex flex-col gap-4 border-b border-slate-200/80 p-5 lg:flex-row lg:items-end lg:justify-between">
                    <search class="flex-1">
                        <form class="grid grid-cols-1 gap-3 sm:grid-cols-12" @submit.prevent="applyFilters">
                            <div class="sm:col-span-6">
                                <label for="lec-search" class="mb-1 block text-xs font-medium text-slate-600">Cari Nama / NIDN / Keahlian</label>
                                <div class="relative">
                                    <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" aria-hidden="true" />
                                    <input id="lec-search" v-model="search" type="search" placeholder="Nama dosen, NIDN, atau bidang keahlian..." class="block w-full rounded-xl border border-slate-300 py-2 pl-9 pr-3 text-sm" />
                                </div>
                            </div>
                            <div class="sm:col-span-3">
                                <label for="lec-status" class="mb-1 block text-xs font-medium text-slate-600">Status</label>
                                <select id="lec-status" v-model="status" class="block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                                    <option value="">Semua</option>
                                    <option value="active">Aktif</option>
                                    <option value="inactive">Nonaktif</option>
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
                        v-if="canManage"
                        type="button"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700"
                        @click="openCreate"
                    >
                        <Plus class="h-4 w-4" aria-hidden="true" />
                        <span>Tambah Dosen</span>
                    </button>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                        <thead class="bg-slate-50/80 text-xs font-semibold tracking-wide text-slate-500 uppercase">
                            <tr>
                                <th scope="col" class="px-6 py-3.5">Dosen &amp; NIDN</th>
                                <th scope="col" class="px-6 py-3.5">Bidang Keahlian</th>
                                <th scope="col" class="px-6 py-3.5">Beban Bimbingan</th>
                                <th scope="col" class="px-6 py-3.5">Aktivitas Logbook</th>
                                <th scope="col" class="px-6 py-3.5">Status</th>
                                <th v-if="canManage" scope="col" class="px-6 py-3.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            <tr v-if="lecturers.data.length === 0">
                                <td :colspan="canManage ? 6 : 5" class="px-6 py-12 text-center text-sm text-slate-500">
                                    Belum ada data dosen pembimbing.
                                </td>
                            </tr>
                            <tr v-for="l in lecturers.data" :key="l.id" class="hover:bg-slate-50/70">
                                <td class="px-6 py-4">
                                    <p class="font-semibold text-slate-900">{{ l.name }}</p>
                                    <p class="font-mono text-xs text-indigo-600">NIDN {{ l.nidn }}</p>
                                    <p class="text-xs text-slate-500">{{ l.email }} <span v-if="l.academic_title">· {{ l.academic_title }}</span></p>
                                </td>
                                <td class="max-w-xs px-6 py-4 text-xs text-slate-600">
                                    {{ l.expertise || '—' }}
                                </td>
                                <td class="whitespace-nowrap px-6 py-4">
                                    <p class="text-xs font-semibold text-slate-800">
                                        {{ l.active_supervisees_count }} / {{ l.max_supervisees }} mahasiswa
                                    </p>
                                    <div class="mt-1.5 h-2 w-28 overflow-hidden rounded-full bg-slate-100">
                                        <div
                                            class="h-full rounded-full transition-all"
                                            :class="l.active_supervisees_count >= l.max_supervisees ? 'bg-rose-500' : 'bg-indigo-600'"
                                            :style="{ width: `${Math.min(100, Math.round((l.active_supervisees_count / Math.max(1, l.max_supervisees)) * 100))}%` }"
                                        />
                                    </div>
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 text-xs text-slate-600">
                                    <strong>{{ l.supervision_logs_count }}</strong> catatan
                                </td>
                                <td class="whitespace-nowrap px-6 py-4">
                                    <StatusBadge :label="l.is_active ? 'Aktif' : 'Nonaktif'" :color="l.is_active ? 'emerald' : 'rose'" />
                                </td>
                                <td v-if="canManage" class="whitespace-nowrap px-6 py-4 text-right">
                                    <button
                                        type="button"
                                        class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 text-slate-600 hover:border-indigo-300 hover:bg-indigo-50 hover:text-indigo-700"
                                        :aria-label="`Ubah data ${l.name}`"
                                        @click="openEdit(l)"
                                    >
                                        <Edit3 class="h-4 w-4" aria-hidden="true" />
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <Pagination :links="lecturers.links" :from="lecturers.from" :to="lecturers.to" :total="lecturers.total" />
            </section>
        </div>

        <ModalDialog :open="modalOpen" :title="editingLecturer ? 'Ubah Data Dosen Pembimbing' : 'Tambah Dosen Pembimbing'" max-width="max-w-2xl" @close="closeModal">
            <form id="lecturer-form" class="space-y-4" @submit.prevent="submitLecturer">
                <div v-if="!editingLecturer && unlinkedUsers.length > 0">
                    <label for="l-uid" class="mb-1 block text-sm font-medium text-slate-700">Tautkan Akun Dosen yang Sudah Ada (Opsional)</label>
                    <select id="l-uid" v-model="form.user_id" class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                        <option value="">-- Buat Akun Baru --</option>
                        <option v-for="u in unlinkedUsers" :key="u.id" :value="u.id">{{ u.name }} ({{ u.email }})</option>
                    </select>
                </div>

                <div v-if="editingLecturer || !form.user_id" class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="l-name" class="mb-1 block text-sm font-medium text-slate-700">Nama Lengkap &amp; Gelar *</label>
                        <input id="l-name" v-model="form.name" type="text" required class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm" />
                        <p v-if="form.errors.name" role="alert" class="mt-1 text-xs text-rose-600">{{ form.errors.name }}</p>
                    </div>
                    <div v-if="!editingLecturer">
                        <label for="l-email" class="mb-1 block text-sm font-medium text-slate-700">Email Institusi *</label>
                        <input id="l-email" v-model="form.email" type="email" required class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm" />
                        <p v-if="form.errors.email" role="alert" class="mt-1 text-xs text-rose-600">{{ form.errors.email }}</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="l-nidn" class="mb-1 block text-sm font-medium text-slate-700">NIDN *</label>
                        <input id="l-nidn" v-model="form.nidn" type="text" required class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm" />
                        <p v-if="form.errors.nidn" role="alert" class="mt-1 text-xs text-rose-600">{{ form.errors.nidn }}</p>
                    </div>
                    <div>
                        <label for="l-nip" class="mb-1 block text-sm font-medium text-slate-700">NIP / NIK (Opsional)</label>
                        <input id="l-nip" v-model="form.nip" type="text" class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm" />
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div>
                        <label for="l-title" class="mb-1 block text-sm font-medium text-slate-700">Jabatan Fungsional</label>
                        <input id="l-title" v-model="form.academic_title" type="text" placeholder="Lektor / Asisten Ahli" class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm" />
                    </div>
                    <div>
                        <label for="l-quota" class="mb-1 block text-sm font-medium text-slate-700">Kuota Maksimal *</label>
                        <input id="l-quota" v-model="form.max_supervisees" type="number" min="1" max="100" required class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm" />
                    </div>
                    <div>
                        <label for="l-phone" class="mb-1 block text-sm font-medium text-slate-700">Nomor Kontak</label>
                        <input id="l-phone" v-model="form.phone" type="tel" class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm" />
                    </div>
                </div>

                <div>
                    <label for="l-exp" class="mb-1 block text-sm font-medium text-slate-700">Bidang Keahlian / Riset</label>
                    <input id="l-exp" v-model="form.expertise" type="text" placeholder="Contoh: Machine Learning, Sistem Informasi, Keamanan Jaringan" class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm" />
                </div>

                <label class="inline-flex cursor-pointer items-center gap-2 text-sm text-slate-700">
                    <input v-model="form.is_active" type="checkbox" class="h-4 w-4 rounded accent-indigo-600" />
                    <span>Dosen aktif menerima mahasiswa bimbingan</span>
                </label>
            </form>

            <template #footer>
                <button type="button" class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700" @click="closeModal">Batal</button>
                <button type="submit" form="lecturer-form" :disabled="form.processing" class="rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white">Simpan Data Dosen</button>
            </template>
        </ModalDialog>
    </AppLayout>
</template>
