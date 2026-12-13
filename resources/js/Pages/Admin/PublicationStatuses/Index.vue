<script setup>
import { ref } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import { Edit3, Plus } from 'lucide-vue-next';
import AppLayout from '@/Layouts/AppLayout.vue';
import ModalDialog from '@/Components/ModalDialog.vue';
import StatusBadge from '@/Components/StatusBadge.vue';

const props = defineProps({
    statuses: { type: Array, required: true },
    colorOptions: { type: Array, required: true },
});

const modalOpen = ref(false);
const editing = ref(null);
const form = useForm({
    code: '',
    name: '',
    sort_order: props.statuses.length + 1,
    color_badge: 'indigo',
    is_terminal: false,
    is_active: true,
});

const openCreate = () => {
    editing.value = null;
    form.reset();
    form.clearErrors();
    form.sort_order = props.statuses.length + 1;
    form.color_badge = 'indigo';
    form.is_active = true;
    modalOpen.value = true;
};

const openEdit = (item) => {
    editing.value = item;
    form.clearErrors();
    form.code = item.code;
    form.name = item.name;
    form.sort_order = item.sort_order;
    form.color_badge = item.color_badge;
    form.is_terminal = Boolean(item.is_terminal);
    form.is_active = Boolean(item.is_active);
    modalOpen.value = true;
};

const submit = () => {
    if (editing.value) {
        form.put(route('admin.publication-statuses.update', editing.value.id), {
            preserveScroll: true,
            onSuccess: () => {
                modalOpen.value = false;
            },
        });
    } else {
        form.post(route('admin.publication-statuses.store'), {
            preserveScroll: true,
            onSuccess: () => {
                modalOpen.value = false;
            },
        });
    }
};
</script>

<template>
    <Head title="Master Status Publikasi" />

    <AppLayout title="Konfigurasi Master Status Publikasi">
        <div class="space-y-6">
            <section class="rounded-2xl border border-slate-200/80 bg-white shadow-xs">
                <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-200/80 p-5">
                    <div>
                        <h2 class="text-base font-semibold text-slate-900">Daftar Status Publikasi ({{ statuses.length }})</h2>
                        <p class="text-xs text-slate-500">Default mencakup 13 status publikasi PRD dan dapat disesuaikan oleh Admin Prodi.</p>
                    </div>
                    <button type="button" class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-xs font-semibold text-white hover:bg-indigo-700" @click="openCreate">
                        <Plus class="h-4 w-4" aria-hidden="true" />
                        <span>Tambah Status</span>
                    </button>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                        <thead class="bg-slate-50/80 text-xs font-semibold tracking-wide text-slate-500 uppercase">
                            <tr>
                                <th scope="col" class="px-6 py-3.5">Urutan</th>
                                <th scope="col" class="px-6 py-3.5">Kode &amp; Label</th>
                                <th scope="col" class="px-6 py-3.5">Status Akhir</th>
                                <th scope="col" class="px-6 py-3.5">Digunakan</th>
                                <th scope="col" class="px-6 py-3.5">Aktif</th>
                                <th scope="col" class="px-6 py-3.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            <tr v-for="s in statuses" :key="s.id" class="hover:bg-slate-50/70">
                                <td class="px-6 py-3.5 font-mono text-xs text-slate-500">{{ s.sort_order }}</td>
                                <td class="px-6 py-3.5">
                                    <StatusBadge :label="s.name" :color="s.color_badge" />
                                    <p class="mt-1 font-mono text-[11px] text-slate-400">{{ s.code }}</p>
                                </td>
                                <td class="px-6 py-3.5 text-xs text-slate-600">{{ s.is_terminal ? 'Ya (Terminal)' : 'Tidak' }}</td>
                                <td class="px-6 py-3.5 text-xs font-semibold text-slate-700">{{ s.publications_count }} artikel</td>
                                <td class="px-6 py-3.5">
                                    <StatusBadge :label="s.is_active ? 'Aktif' : 'Nonaktif'" :color="s.is_active ? 'emerald' : 'slate'" />
                                </td>
                                <td class="px-6 py-3.5 text-right">
                                    <button type="button" class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 text-slate-600 hover:bg-indigo-50 hover:text-indigo-700" :aria-label="`Ubah status ${s.name}`" @click="openEdit(s)">
                                        <Edit3 class="h-4 w-4" aria-hidden="true" />
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>

        <ModalDialog :open="modalOpen" :title="editing ? 'Ubah Status Publikasi' : 'Tambah Status Publikasi'" @close="modalOpen = false">
            <form id="ps-master-form" class="space-y-4" @submit.prevent="submit">
                <div v-if="!editing">
                    <label for="psm-code" class="mb-1 block text-sm font-medium text-slate-700">Kode Unik *</label>
                    <input id="psm-code" v-model="form.code" type="text" required placeholder="contoh: camera_ready" class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm lowercase" />
                    <p v-if="form.errors.code" role="alert" class="mt-1 text-xs text-rose-600">{{ form.errors.code }}</p>
                </div>
                <div>
                    <label for="psm-name" class="mb-1 block text-sm font-medium text-slate-700">Nama Status *</label>
                    <input id="psm-name" v-model="form.name" type="text" required class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm" />
                </div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="psm-order" class="mb-1 block text-sm font-medium text-slate-700">Urutan *</label>
                        <input id="psm-order" v-model="form.sort_order" type="number" min="1" max="250" required class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm" />
                    </div>
                    <div>
                        <label for="psm-color" class="mb-1 block text-sm font-medium text-slate-700">Warna Badge *</label>
                        <select id="psm-color" v-model="form.color_badge" class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                            <option v-for="c in colorOptions" :key="c" :value="c">{{ c }}</option>
                        </select>
                    </div>
                </div>
                <div class="flex flex-wrap gap-5">
                    <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                        <input v-model="form.is_terminal" type="checkbox" class="h-4 w-4 rounded accent-indigo-600" />
                        <span>Status akhir (terminal)</span>
                    </label>
                    <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                        <input v-model="form.is_active" type="checkbox" class="h-4 w-4 rounded accent-indigo-600" />
                        <span>Status aktif</span>
                    </label>
                </div>
            </form>
            <template #footer>
                <button type="button" class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700" @click="modalOpen = false">Batal</button>
                <button type="submit" form="ps-master-form" :disabled="form.processing" class="rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white">Simpan</button>
            </template>
        </ModalDialog>
    </AppLayout>
</template>
