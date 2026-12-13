<script setup>
import { ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import {
    Edit3,
    Plus,
    Power,
    RotateCcw,
    Search,
    Trash2,
    UserCheck,
    Users,
    UserX,
} from 'lucide-vue-next';
import AppLayout from '@/Layouts/AppLayout.vue';
import ModalDialog from '@/Components/ModalDialog.vue';
import Pagination from '@/Components/Pagination.vue';
import StatCard from '@/Components/StatCard.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { useAuth } from '@/Composables/useAuth';
import { confirmAction, confirmDanger } from '@/utils/swal';

const props = defineProps({
    users: {
        type: Object,
        required: true,
    },
    roles: {
        type: Array,
        required: true,
    },
    filters: {
        type: Object,
        required: true,
    },
    summary: {
        type: Object,
        required: true,
    },
});

const { user: currentUser, formatDateTime } = useAuth();

const filterSearch = ref(props.filters.search ?? '');
const filterRole = ref(props.filters.role ?? '');
const filterStatus = ref(props.filters.status ?? '');

const applyFilters = () => {
    router.get(
        route('admin.users.index'),
        {
            search: filterSearch.value || undefined,
            role: filterRole.value || undefined,
            status: filterStatus.value || undefined,
        },
        { preserveState: true, preserveScroll: true, replace: true },
    );
};

const resetFilters = () => {
    filterSearch.value = '';
    filterRole.value = '';
    filterStatus.value = '';
    router.get(route('admin.users.index'), {}, { preserveState: true, replace: true });
};

const modalOpen = ref(false);
const editingUser = ref(null);

const form = useForm({
    name: '',
    email: '',
    phone: '',
    role: 'mahasiswa',
    is_active: true,
    password: '',
    password_confirmation: '',
});

const openCreateModal = () => {
    editingUser.value = null;
    form.reset();
    form.clearErrors();
    form.role = 'mahasiswa';
    form.is_active = true;
    modalOpen.value = true;
};

const openEditModal = (target) => {
    editingUser.value = target;
    form.clearErrors();
    form.name = target.name;
    form.email = target.email;
    form.phone = target.phone ?? '';
    form.role = target.role ?? 'mahasiswa';
    form.is_active = Boolean(target.is_active);
    form.password = '';
    form.password_confirmation = '';
    modalOpen.value = true;
};

const closeModal = () => {
    modalOpen.value = false;
    editingUser.value = null;
    form.clearErrors();
};

const submitUser = () => {
    if (editingUser.value) {
        form.put(route('admin.users.update', editingUser.value.id), {
            preserveScroll: true,
            onSuccess: () => closeModal(),
        });
    } else {
        form.post(route('admin.users.store'), {
            preserveScroll: true,
            onSuccess: () => closeModal(),
        });
    }
};

const handleToggleActive = async (target) => {
    const actionLabel = target.is_active ? 'Nonaktifkan' : 'Aktifkan';
    const confirmed = await confirmAction({
        title: `${actionLabel} Akun?`,
        text: `Akun ${target.name} (${target.email}) akan di-${actionLabel.toLowerCase()}.`,
        confirmButtonText: `Ya, ${actionLabel}`,
        icon: target.is_active ? 'warning' : 'question',
        confirmButtonColor: target.is_active ? '#d97706' : '#059669',
    });

    if (confirmed) {
        router.patch(route('admin.users.toggle-active', target.id), {}, { preserveScroll: true });
    }
};

const handleDelete = async (target) => {
    const confirmed = await confirmDanger({
        title: 'Hapus Akun Pengguna?',
        text: `Akun ${target.name} (${target.email}) akan dihapus permanen dari sistem.`,
        confirmButtonText: 'Ya, Hapus Akun',
    });

    if (confirmed) {
        router.delete(route('admin.users.destroy', target.id), { preserveScroll: true });
    }
};
</script>

<template>
    <Head title="Manajemen Pengguna" />

    <AppLayout title="Manajemen Pengguna">
        <div class="space-y-6">
            <!-- Summary Cards -->
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <StatCard title="Total Pengguna" :value="summary.total" tone="indigo">
                    <template #icon><Users class="h-5 w-5" /></template>
                </StatCard>
                <StatCard title="Pengguna Aktif" :value="summary.active" tone="emerald">
                    <template #icon><UserCheck class="h-5 w-5" /></template>
                </StatCard>
                <StatCard title="Pengguna Nonaktif" :value="summary.inactive" tone="rose">
                    <template #icon><UserX class="h-5 w-5" /></template>
                </StatCard>
            </div>

            <!-- Filter & Action Toolbar -->
            <section class="rounded-2xl border border-slate-200/80 bg-white shadow-xs">
                <div class="flex flex-col gap-4 border-b border-slate-200/80 p-5 lg:flex-row lg:items-end lg:justify-between">
                    <search class="flex-1">
                        <form class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-12" @submit.prevent="applyFilters">
                            <div class="lg:col-span-5">
                                <label for="filter-search" class="mb-1 block text-xs font-medium text-slate-600">
                                    Cari Nama / Email / Kontak
                                </label>
                                <div class="relative">
                                    <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" aria-hidden="true" />
                                    <input
                                        id="filter-search"
                                        v-model="filterSearch"
                                        type="search"
                                        placeholder="Ketik nama atau email..."
                                        class="block w-full rounded-xl border border-slate-300 py-2 pl-9 pr-3 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                                    />
                                </div>
                            </div>

                            <div class="lg:col-span-3">
                                <label for="filter-role" class="mb-1 block text-xs font-medium text-slate-600">
                                    Peran RBAC
                                </label>
                                <select
                                    id="filter-role"
                                    v-model="filterRole"
                                    class="block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                                >
                                    <option value="">Semua Peran</option>
                                    <option v-for="r in roles" :key="r.value" :value="r.value">
                                        {{ r.label }}
                                    </option>
                                </select>
                            </div>

                            <div class="lg:col-span-2">
                                <label for="filter-status" class="mb-1 block text-xs font-medium text-slate-600">
                                    Status
                                </label>
                                <select
                                    id="filter-status"
                                    v-model="filterStatus"
                                    class="block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                                >
                                    <option value="">Semua</option>
                                    <option value="active">Aktif</option>
                                    <option value="inactive">Nonaktif</option>
                                </select>
                            </div>

                            <div class="flex items-end gap-2 lg:col-span-2">
                                <button
                                    type="submit"
                                    class="inline-flex flex-1 items-center justify-center rounded-xl bg-slate-900 px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-slate-800"
                                >
                                    Terapkan
                                </button>
                                <button
                                    type="button"
                                    class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-slate-300 text-slate-600 transition hover:bg-slate-50"
                                    aria-label="Reset filter"
                                    @click="resetFilters"
                                >
                                    <RotateCcw class="h-4 w-4" aria-hidden="true" />
                                </button>
                            </div>
                        </form>
                    </search>

                    <div class="shrink-0">
                        <button
                            type="button"
                            class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-indigo-700 lg:w-auto"
                            @click="openCreateModal"
                        >
                            <Plus class="h-4 w-4" aria-hidden="true" />
                            <span>Tambah Pengguna</span>
                        </button>
                    </div>
                </div>

                <!-- Responsive Table -->
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                        <thead class="bg-slate-50/80 text-xs font-semibold tracking-wide text-slate-500 uppercase">
                            <tr>
                                <th scope="col" class="px-6 py-3.5">Pengguna</th>
                                <th scope="col" class="px-6 py-3.5">Peran</th>
                                <th scope="col" class="px-6 py-3.5">Status</th>
                                <th scope="col" class="hidden px-6 py-3.5 md:table-cell">Login Terakhir</th>
                                <th scope="col" class="px-6 py-3.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            <tr v-if="users.data.length === 0">
                                <td colspan="5" class="px-6 py-12 text-center text-sm text-slate-500">
                                    Tidak ada data pengguna yang sesuai dengan filter.
                                </td>
                            </tr>
                            <tr
                                v-for="item in users.data"
                                :key="item.id"
                                class="transition hover:bg-slate-50/70"
                            >
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-3">
                                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-indigo-50 text-xs font-bold text-indigo-700">
                                            {{ item.name.slice(0, 2).toUpperCase() }}
                                        </span>
                                        <div class="min-w-0">
                                            <p class="truncate font-semibold text-slate-900">
                                                {{ item.name }}
                                                <span
                                                    v-if="item.id === currentUser?.id"
                                                    class="ml-1 rounded bg-indigo-100 px-1.5 py-0.5 text-[10px] font-semibold text-indigo-700"
                                                >
                                                    Anda
                                                </span>
                                            </p>
                                            <p class="truncate text-xs text-slate-500">{{ item.email }}</p>
                                            <p v-if="item.phone" class="text-[11px] text-slate-400">{{ item.phone }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="whitespace-nowrap px-6 py-4">
                                    <StatusBadge :label="item.role_label" :color="item.role_color" />
                                </td>
                                <td class="whitespace-nowrap px-6 py-4">
                                    <StatusBadge
                                        :label="item.is_active ? 'Aktif' : 'Nonaktif'"
                                        :color="item.is_active ? 'emerald' : 'rose'"
                                    />
                                </td>
                                <td class="hidden whitespace-nowrap px-6 py-4 text-xs text-slate-500 md:table-cell">
                                    {{ formatDateTime(item.last_login_at) }}
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 text-right">
                                    <div class="inline-flex items-center gap-1.5">
                                        <button
                                            type="button"
                                            class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 text-slate-600 transition hover:border-indigo-300 hover:bg-indigo-50 hover:text-indigo-700"
                                            :aria-label="`Ubah pengguna ${item.name}`"
                                            @click="openEditModal(item)"
                                        >
                                            <Edit3 class="h-4 w-4" aria-hidden="true" />
                                        </button>

                                        <button
                                            v-if="item.id !== currentUser?.id"
                                            type="button"
                                            class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 text-slate-600 transition hover:border-amber-300 hover:bg-amber-50 hover:text-amber-700"
                                            :aria-label="item.is_active ? `Nonaktifkan ${item.name}` : `Aktifkan ${item.name}`"
                                            @click="handleToggleActive(item)"
                                        >
                                            <Power class="h-4 w-4" aria-hidden="true" />
                                        </button>

                                        <button
                                            v-if="item.id !== currentUser?.id"
                                            type="button"
                                            class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 text-slate-600 transition hover:border-rose-300 hover:bg-rose-50 hover:text-rose-700"
                                            :aria-label="`Hapus pengguna ${item.name}`"
                                            @click="handleDelete(item)"
                                        >
                                            <Trash2 class="h-4 w-4" aria-hidden="true" />
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <Pagination
                    :links="users.links"
                    :from="users.from"
                    :to="users.to"
                    :total="users.total"
                />
            </section>
        </div>

        <!-- Create / Edit User Native <dialog> Modal -->
        <ModalDialog
            :open="modalOpen"
            :title="editingUser ? 'Ubah Data Pengguna' : 'Tambah Pengguna Baru'"
            :subtitle="editingUser ? 'Perbarui informasi akun, peran, atau kata sandi pengguna.' : 'Buat akun baru dan tetapkan peran RBAC sesuai kebutuhan.'"
            @close="closeModal"
        >
            <form id="user-modal-form" class="space-y-4" @submit.prevent="submitUser">
                <div>
                    <label for="user-name" class="mb-1 block text-sm font-medium text-slate-700">
                        Nama Lengkap <span class="text-rose-600" aria-hidden="true">*</span>
                    </label>
                    <input
                        id="user-name"
                        v-model="form.name"
                        type="text"
                        required
                        autofocus
                        class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                    />
                    <p v-if="form.errors.name" role="alert" class="mt-1 text-xs font-medium text-rose-600">
                        {{ form.errors.name }}
                    </p>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="user-email" class="mb-1 block text-sm font-medium text-slate-700">
                            Alamat Email <span class="text-rose-600" aria-hidden="true">*</span>
                        </label>
                        <input
                            id="user-email"
                            v-model="form.email"
                            type="email"
                            required
                            autocorrect="off"
                            autocapitalize="none"
                            spellcheck="false"
                            class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                        />
                        <p v-if="form.errors.email" role="alert" class="mt-1 text-xs font-medium text-rose-600">
                            {{ form.errors.email }}
                        </p>
                    </div>

                    <div>
                        <label for="user-phone" class="mb-1 block text-sm font-medium text-slate-700">
                            Nomor Kontak
                        </label>
                        <input
                            id="user-phone"
                            v-model="form.phone"
                            type="tel"
                            inputmode="tel"
                            placeholder="08xxxxxxxxxx"
                            class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                        />
                        <p v-if="form.errors.phone" role="alert" class="mt-1 text-xs font-medium text-rose-600">
                            {{ form.errors.phone }}
                        </p>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="user-role" class="mb-1 block text-sm font-medium text-slate-700">
                            Peran RBAC <span class="text-rose-600" aria-hidden="true">*</span>
                        </label>
                        <select
                            id="user-role"
                            v-model="form.role"
                            required
                            class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                        >
                            <option v-for="r in roles" :key="r.value" :value="r.value">
                                {{ r.label }}
                            </option>
                        </select>
                        <p v-if="form.errors.role" role="alert" class="mt-1 text-xs font-medium text-rose-600">
                            {{ form.errors.role }}
                        </p>
                    </div>

                    <div class="flex items-end pb-2">
                        <label for="user-active" class="inline-flex cursor-pointer items-center gap-2.5 text-sm font-medium text-slate-700">
                            <input
                                id="user-active"
                                v-model="form.is_active"
                                type="checkbox"
                                class="h-4 w-4 rounded border-slate-300 accent-indigo-600"
                            />
                            <span>Akun dalam status aktif</span>
                        </label>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 border-t border-slate-100 pt-4 sm:grid-cols-2">
                    <div>
                        <label for="user-password" class="mb-1 block text-sm font-medium text-slate-700">
                            {{ editingUser ? 'Kata Sandi Baru (Opsional)' : 'Kata Sandi *' }}
                        </label>
                        <input
                            id="user-password"
                            v-model="form.password"
                            type="password"
                            :required="!editingUser"
                            minlength="8"
                            autocomplete="new-password"
                            placeholder="Min. 8 karakter, huruf & angka"
                            class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                        />
                        <p v-if="form.errors.password" role="alert" class="mt-1 text-xs font-medium text-rose-600">
                            {{ form.errors.password }}
                        </p>
                    </div>

                    <div>
                        <label for="user-password-confirm" class="mb-1 block text-sm font-medium text-slate-700">
                            Konfirmasi Kata Sandi
                        </label>
                        <input
                            id="user-password-confirm"
                            v-model="form.password_confirmation"
                            type="password"
                            :required="!editingUser || Boolean(form.password)"
                            minlength="8"
                            autocomplete="new-password"
                            class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                        />
                    </div>
                </div>
            </form>

            <template #footer>
                <button
                    type="button"
                    class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
                    @click="closeModal"
                >
                    Batal
                </button>
                <button
                    type="submit"
                    form="user-modal-form"
                    :disabled="form.processing"
                    class="rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-xs hover:bg-indigo-700 disabled:opacity-60"
                >
                    {{ form.processing ? 'Menyimpan...' : editingUser ? 'Simpan Perubahan' : 'Buat Akun' }}
                </button>
            </template>
        </ModalDialog>
    </AppLayout>
</template>
