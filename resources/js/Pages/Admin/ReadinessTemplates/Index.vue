<script setup>
import { ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { Plus, Power, Trash2 } from 'lucide-vue-next';
import AppLayout from '@/Layouts/AppLayout.vue';
import ModalDialog from '@/Components/ModalDialog.vue';
import StatusBadge from '@/Components/StatusBadge.vue';

defineProps({
    templates: { type: Array, required: true },
});

const modalOpen = ref(false);
const form = useForm({
    code: '',
    name: '',
    policy_reference: 'Form/Unimma/STD/04.01-03.01',
    version: '2026.1',
    category: 'publikasi_ilmiah',
    description: '',
    is_active: true,
    items: [
        { code: 'CHK-01', label: '', description: '', is_required: true },
    ],
});

const addItemRow = () => {
    const nextNum = String(form.items.length + 1).padStart(2, '0');
    form.items.push({ code: `CHK-${nextNum}`, label: '', description: '', is_required: true });
};

const removeItemRow = (idx) => {
    if (form.items.length > 1) {
        form.items.splice(idx, 1);
    }
};

const submitTemplate = () => {
    form.post(route('admin.readiness-templates.store'), {
        preserveScroll: true,
        onSuccess: () => {
            modalOpen.value = false;
            form.reset();
        },
    });
};

const toggleActive = (tpl) => {
    router.patch(route('admin.readiness-templates.toggle', tpl.id), {}, { preserveScroll: true });
};
</script>

<template>
    <Head title="Template Checklist Kesiapan" />

    <AppLayout title="Template Checklist Kesiapan Terversi">
        <div class="space-y-6">
            <section class="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">Versi Pedoman Checklist Kesiapan</h2>
                    <p class="mt-0.5 text-xs text-slate-500">
                        Redaksi butir wajib mengikuti Pedoman Penyetaraan Akademik Universitas yang berlaku. Pembuatan versi baru tidak mengubah riwayat checklist peserta terdahulu.
                    </p>
                </div>
                <button type="button" class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-xs font-semibold text-white hover:bg-indigo-700" @click="modalOpen = true">
                    <Plus class="h-4 w-4" aria-hidden="true" />
                    <span>Buat Versi Template Baru</span>
                </button>
            </section>

            <div class="space-y-4">
                <article v-for="tpl in templates" :key="tpl.id" class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs">
                    <div class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 pb-4">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="text-base font-bold text-slate-900">{{ tpl.name }}</h3>
                                <StatusBadge :label="tpl.is_active ? 'Aktif' : 'Nonaktif'" :color="tpl.is_active ? 'emerald' : 'slate'" />
                            </div>
                            <p class="mt-1 text-xs text-slate-500">
                                Kode: <span class="font-mono">{{ tpl.code }}</span> · Acuan: <span class="font-mono font-semibold text-indigo-700">{{ tpl.policy_reference }}</span> · Versi {{ tpl.version }} · Digunakan pada {{ tpl.checklists_count }} checklist
                            </p>
                        </div>
                        <button type="button" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50" @click="toggleActive(tpl)">
                            <Power class="h-3.5 w-3.5" aria-hidden="true" />
                            <span>{{ tpl.is_active ? 'Nonaktifkan' : 'Aktifkan' }}</span>
                        </button>
                    </div>

                    <ol class="mt-4 space-y-2 text-xs">
                        <li v-for="it in tpl.items" :key="it.id" class="rounded-xl bg-slate-50 p-3">
                            <p class="font-semibold text-slate-900">
                                <span class="font-mono text-indigo-700">{{ it.code }}</span> — {{ it.label }}
                                <span v-if="it.is_required" class="ml-1 text-rose-600">(Wajib)</span>
                            </p>
                            <p v-if="it.description" class="mt-0.5 text-slate-600">{{ it.description }}</p>
                        </li>
                    </ol>
                </article>
            </div>
        </div>

        <ModalDialog :open="modalOpen" title="Buat Template Checklist Versi Baru" max-width="max-w-3xl" @close="modalOpen = false">
            <form id="tpl-form" class="space-y-4" @submit.prevent="submitTemplate">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="t-code" class="mb-1 block text-sm font-medium text-slate-700">Kode Template *</label>
                        <input id="t-code" v-model="form.code" type="text" required placeholder="UNIMMA-PUB-2026-V1" class="block w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm uppercase" />
                        <p v-if="form.errors.code" role="alert" class="mt-1 text-xs text-rose-600">{{ form.errors.code }}</p>
                    </div>
                    <div>
                        <label for="t-ver" class="mb-1 block text-sm font-medium text-slate-700">Versi *</label>
                        <input id="t-ver" v-model="form.version" type="text" required class="block w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm" />
                    </div>
                </div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="t-name" class="mb-1 block text-sm font-medium text-slate-700">Nama Template *</label>
                        <input id="t-name" v-model="form.name" type="text" required class="block w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm" />
                    </div>
                    <div>
                        <label for="t-ref" class="mb-1 block text-sm font-medium text-slate-700">Nomor Pedoman Universitas *</label>
                        <input id="t-ref" v-model="form.policy_reference" type="text" required class="block w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm" />
                    </div>
                </div>

                <div class="space-y-3 border-t border-slate-100 pt-4">
                    <div class="flex items-center justify-between">
                        <p class="text-sm font-semibold text-slate-800">Daftar Butir Checklist</p>
                        <button type="button" class="text-xs font-semibold text-indigo-600 hover:text-indigo-700" @click="addItemRow">+ Tambah Butir</button>
                    </div>
                    <div v-for="(it, idx) in form.items" :key="idx" class="space-y-2 rounded-xl border border-slate-200 p-3">
                        <div class="flex items-center gap-2">
                            <input v-model="it.code" type="text" required class="w-24 rounded-lg border border-slate-300 px-2.5 py-1.5 font-mono text-xs" />
                            <input v-model="it.label" type="text" required placeholder="Judul persyaratan sesuai pedoman..." class="flex-1 rounded-lg border border-slate-300 px-3 py-1.5 text-xs" />
                            <button v-if="form.items.length > 1" type="button" class="text-rose-600 hover:text-rose-700" aria-label="Hapus butir" @click="removeItemRow(idx)">
                                <Trash2 class="h-4 w-4" aria-hidden="true" />
                            </button>
                        </div>
                        <input v-model="it.description" type="text" placeholder="Penjelasan singkat (opsional)..." class="block w-full rounded-lg border border-slate-200 px-3 py-1.5 text-xs" />
                    </div>
                </div>
            </form>
            <template #footer>
                <button type="button" class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700" @click="modalOpen = false">Batal</button>
                <button type="submit" form="tpl-form" :disabled="form.processing" class="rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white">Simpan Template</button>
            </template>
        </ModalDialog>
    </AppLayout>
</template>
