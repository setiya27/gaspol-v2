<script setup>
import { ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { Edit3, Megaphone, Pin, Plus, RotateCcw, Search, Trash2 } from 'lucide-vue-next';
import AppLayout from '@/Layouts/AppLayout.vue';
import ModalDialog from '@/Components/ModalDialog.vue';
import Pagination from '@/Components/Pagination.vue';
import { useAuth } from '@/Composables/useAuth';
import { confirmDanger } from '@/utils/swal';

const props = defineProps({
    announcements: { type: Object, required: true },
    periods: { type: Array, required: true },
    roles: { type: Array, required: true },
    filters: { type: Object, required: true },
});

const { can, formatDateTime } = useAuth();
const canManage = can('announcements.manage');

const search = ref(props.filters.search ?? '');
const periodId = ref(props.filters.period_id ?? '');

const applyFilters = () => {
    router.get(
        route('announcements.index'),
        {
            search: search.value || undefined,
            period_id: periodId.value || undefined,
        },
        { preserveState: true, replace: true },
    );
};

const resetFilters = () => {
    search.value = '';
    periodId.value = '';
    router.get(route('announcements.index'), {}, { preserveState: true, replace: true });
};

const modalOpen = ref(false);
const editingItem = ref(null);

const form = useForm({
    period_id: '',
    title: '',
    content: '',
    target_roles: [],
    is_pinned: false,
    published_at: '',
    expires_at: '',
});

const openCreate = () => {
    editingItem.value = null;
    form.reset();
    form.clearErrors();
    modalOpen.value = true;
};

const openEdit = (item) => {
    editingItem.value = item;
    form.clearErrors();
    form.period_id = item.period_id ?? '';
    form.title = item.title;
    form.content = item.content;
    form.target_roles = [...(item.target_roles ?? [])];
    form.is_pinned = Boolean(item.is_pinned);
    form.published_at = item.published_at_input ?? '';
    form.expires_at = item.expires_at_input ?? '';
    modalOpen.value = true;
};

const closeModal = () => {
    modalOpen.value = false;
    editingItem.value = null;
};

const submitAnnouncement = () => {
    const transform = (data) => ({
        ...data,
        period_id: data.period_id === '' ? null : Number(data.period_id),
        published_at: data.published_at || null,
        expires_at: data.expires_at || null,
    });

    if (editingItem.value) {
        form.transform(transform).put(route('announcements.update', editingItem.value.id), {
            preserveScroll: true,
            onSuccess: () => closeModal(),
        });
    } else {
        form.transform(transform).post(route('announcements.store'), {
            preserveScroll: true,
            onSuccess: () => closeModal(),
        });
    }
};

const handleDelete = async (item) => {
    const ok = await confirmDanger({
        title: 'Hapus Pengumuman?',
        text: `Pengumuman "${item.title}" akan dihapus dari sistem.`,
    });

    if (ok) {
        router.delete(route('announcements.destroy', item.id), { preserveScroll: true });
    }
};
</script>

<template>
    <Head title="Pengumuman Program" />

    <AppLayout title="Pengumuman & Informasi Program">
        <div class="space-y-6">
            <section class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs">
                <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
                    <search class="flex-1">
                        <form class="grid grid-cols-1 gap-3 sm:grid-cols-12" @submit.prevent="applyFilters">
                            <div class="sm:col-span-6">
                                <label for="ann-search" class="mb-1 block text-xs font-medium text-slate-600">Cari Pengumuman</label>
                                <div class="relative">
                                    <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" aria-hidden="true" />
                                    <input id="ann-search" v-model="search" type="search" placeholder="Judul atau isi pengumuman..." class="block w-full rounded-xl border border-slate-300 py-2 pl-9 pr-3 text-sm" />
                                </div>
                            </div>
                            <div class="sm:col-span-4">
                                <label for="ann-period" class="mb-1 block text-xs font-medium text-slate-600">Periode</label>
                                <select id="ann-period" v-model="periodId" class="block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                                    <option value="">Semua Periode</option>
                                    <option v-for="p in periods" :key="p.id" :value="String(p.id)">{{ p.name }}</option>
                                </select>
                            </div>
                            <div class="flex items-end gap-2 sm:col-span-2">
                                <button type="submit" class="inline-flex flex-1 items-center justify-center rounded-xl bg-slate-900 px-3 py-2 text-xs font-semibold text-white">Filter</button>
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
                        <span>Terbitkan Pengumuman</span>
                    </button>
                </div>
            </section>

            <div v-if="announcements.data.length === 0" class="rounded-2xl border border-slate-200/80 bg-white p-12 text-center text-sm text-slate-500">
                Belum ada pengumuman yang tersedia saat ini.
            </div>

            <div v-else class="space-y-4">
                <article
                    v-for="item in announcements.data"
                    :key="item.id"
                    class="rounded-2xl border bg-white p-6 shadow-xs"
                    :class="item.is_pinned ? 'border-indigo-300 ring-1 ring-indigo-100' : 'border-slate-200/80'"
                >
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                        <div class="flex items-start gap-3">
                            <div class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600">
                                <Pin v-if="item.is_pinned" class="h-4 w-4" aria-hidden="true" />
                                <Megaphone v-else class="h-4 w-4" aria-hidden="true" />
                            </div>
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <h2 class="text-base font-bold text-slate-900">{{ item.title }}</h2>
                                    <span v-if="item.is_pinned" class="rounded-full bg-indigo-100 px-2 py-0.5 text-[10px] font-semibold text-indigo-700">Disematkan</span>
                                    <span v-if="item.period_name" class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-600">{{ item.period_name }}</span>
                                </div>
                                <p class="mt-1 text-xs text-slate-500">
                                    Oleh {{ item.creator_name }} · {{ formatDateTime(item.published_at) }}
                                </p>
                            </div>
                        </div>

                        <div v-if="canManage" class="flex items-center gap-1.5">
                            <button type="button" class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 text-slate-600 hover:bg-indigo-50 hover:text-indigo-700" aria-label="Ubah pengumuman" @click="openEdit(item)">
                                <Edit3 class="h-4 w-4" aria-hidden="true" />
                            </button>
                            <button type="button" class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 text-slate-600 hover:bg-rose-50 hover:text-rose-700" aria-label="Hapus pengumuman" @click="handleDelete(item)">
                                <Trash2 class="h-4 w-4" aria-hidden="true" />
                            </button>
                        </div>
                    </div>

                    <p class="mt-4 whitespace-pre-line text-sm leading-relaxed text-slate-700">
                        {{ item.content }}
                    </p>
                </article>
            </div>

            <div v-if="announcements.data.length > 0" class="rounded-2xl border border-slate-200/80 bg-white">
                <Pagination :links="announcements.links" :from="announcements.from" :to="announcements.to" :total="announcements.total" />
            </div>
        </div>

        <ModalDialog :open="modalOpen" :title="editingItem ? 'Ubah Pengumuman' : 'Terbitkan Pengumuman Baru'" max-width="max-w-2xl" @close="closeModal">
            <form id="ann-form" class="space-y-4" @submit.prevent="submitAnnouncement">
                <div>
                    <label for="ann-title" class="mb-1 block text-sm font-medium text-slate-700">Judul Pengumuman *</label>
                    <input id="ann-title" v-model="form.title" type="text" required class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm" />
                    <p v-if="form.errors.title" role="alert" class="mt-1 text-xs text-rose-600">{{ form.errors.title }}</p>
                </div>

                <div>
                    <label for="ann-period-select" class="mb-1 block text-sm font-medium text-slate-700">Terkait Periode (Opsional)</label>
                    <select id="ann-period-select" v-model="form.period_id" class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                        <option value="">Umum (Semua Periode)</option>
                        <option v-for="p in periods" :key="p.id" :value="p.id">{{ p.name }}</option>
                    </select>
                </div>

                <div>
                    <label for="ann-content" class="mb-1 block text-sm font-medium text-slate-700">Isi Pengumuman *</label>
                    <textarea id="ann-content" v-model="form.content" rows="5" required class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm" />
                    <p v-if="form.errors.content" role="alert" class="mt-1 text-xs text-rose-600">{{ form.errors.content }}</p>
                </div>

                <fieldset class="space-y-2 rounded-xl border border-slate-200 p-3.5">
                    <legend class="px-1 text-xs font-semibold text-slate-600">Target Peran (Kosongkan untuk Semua Peran)</legend>
                    <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                        <label v-for="r in roles" :key="r.value" class="inline-flex cursor-pointer items-center gap-2 text-xs text-slate-700">
                            <input v-model="form.target_roles" type="checkbox" :value="r.value" class="h-4 w-4 rounded accent-indigo-600" />
                            <span>{{ r.label }}</span>
                        </label>
                    </div>
                </fieldset>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="ann-pub" class="mb-1 block text-sm font-medium text-slate-700">Tanggal Terbit</label>
                        <input id="ann-pub" v-model="form.published_at" type="datetime-local" class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm" />
                    </div>
                    <div>
                        <label for="ann-exp" class="mb-1 block text-sm font-medium text-slate-700">Tanggal Kedaluwarsa</label>
                        <input id="ann-exp" v-model="form.expires_at" type="datetime-local" class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm" />
                    </div>
                </div>

                <label class="inline-flex cursor-pointer items-center gap-2 text-sm text-slate-700">
                    <input v-model="form.is_pinned" type="checkbox" class="h-4 w-4 rounded accent-indigo-600" />
                    <span>Sematkan di bagian atas daftar pengumuman</span>
                </label>
            </form>

            <template #footer>
                <button type="button" class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700" @click="closeModal">Batal</button>
                <button type="submit" form="ann-form" :disabled="form.processing" class="rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                    {{ form.processing ? 'Menyimpan...' : 'Simpan Pengumuman' }}
                </button>
            </template>
        </ModalDialog>
    </AppLayout>
</template>
