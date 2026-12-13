<script setup>
import { ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import { Eye, RotateCcw, Search } from 'lucide-vue-next';
import AppLayout from '@/Layouts/AppLayout.vue';
import ModalDialog from '@/Components/ModalDialog.vue';
import Pagination from '@/Components/Pagination.vue';
import { useAuth } from '@/Composables/useAuth';

const props = defineProps({
    logs: {
        type: Object,
        required: true,
    },
    modules: {
        type: Array,
        required: true,
    },
    filters: {
        type: Object,
        required: true,
    },
});

const { formatDateTime } = useAuth();

const search = ref(props.filters.search ?? '');
const moduleFilter = ref(props.filters.module ?? '');
const selectedLog = ref(null);

const applyFilters = () => {
    router.get(
        route('admin.audit-logs.index'),
        {
            search: search.value || undefined,
            module: moduleFilter.value || undefined,
        },
        { preserveState: true, preserveScroll: true, replace: true },
    );
};

const resetFilters = () => {
    search.value = '';
    moduleFilter.value = '';
    router.get(route('admin.audit-logs.index'), {}, { preserveState: true, replace: true });
};
</script>

<template>
    <Head title="Audit Trail" />

    <AppLayout title="Audit Trail Aktivitas Sistem">
        <div class="space-y-6">
            <section class="rounded-2xl border border-slate-200/80 bg-white shadow-xs">
                <div class="border-b border-slate-200/80 p-5">
                    <search>
                        <form class="grid grid-cols-1 gap-3 sm:grid-cols-12" @submit.prevent="applyFilters">
                            <div class="sm:col-span-6">
                                <label for="audit-search" class="mb-1 block text-xs font-medium text-slate-600">
                                    Cari Aktivitas / Aktor / IP
                                </label>
                                <div class="relative">
                                    <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" aria-hidden="true" />
                                    <input
                                        id="audit-search"
                                        v-model="search"
                                        type="search"
                                        placeholder="Cari deskripsi, aksi, nama aktor, atau IP..."
                                        class="block w-full rounded-xl border border-slate-300 py-2 pl-9 pr-3 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                                    />
                                </div>
                            </div>

                            <div class="sm:col-span-3">
                                <label for="audit-module" class="mb-1 block text-xs font-medium text-slate-600">
                                    Modul
                                </label>
                                <select
                                    id="audit-module"
                                    v-model="moduleFilter"
                                    class="block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                                >
                                    <option value="">Semua Modul</option>
                                    <option v-for="mod in modules" :key="mod" :value="mod">
                                        {{ mod }}
                                    </option>
                                </select>
                            </div>

                            <div class="flex items-end gap-2 sm:col-span-3">
                                <button
                                    type="submit"
                                    class="inline-flex flex-1 items-center justify-center rounded-xl bg-slate-900 px-4 py-2 text-xs font-semibold text-white hover:bg-slate-800"
                                >
                                    Filter
                                </button>
                                <button
                                    type="button"
                                    class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-slate-300 text-slate-600 hover:bg-slate-50"
                                    aria-label="Reset filter audit"
                                    @click="resetFilters"
                                >
                                    <RotateCcw class="h-4 w-4" aria-hidden="true" />
                                </button>
                            </div>
                        </form>
                    </search>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                        <thead class="bg-slate-50/80 text-xs font-semibold tracking-wide text-slate-500 uppercase">
                            <tr>
                                <th scope="col" class="px-6 py-3.5">Waktu</th>
                                <th scope="col" class="px-6 py-3.5">Aktor</th>
                                <th scope="col" class="px-6 py-3.5">Modul &amp; Aksi</th>
                                <th scope="col" class="px-6 py-3.5">Deskripsi</th>
                                <th scope="col" class="px-6 py-3.5 text-right">Detail</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            <tr v-if="logs.data.length === 0">
                                <td colspan="5" class="px-6 py-12 text-center text-sm text-slate-500">
                                    Belum ada rekaman audit yang sesuai.
                                </td>
                            </tr>
                            <tr v-for="log in logs.data" :key="log.id" class="hover:bg-slate-50/70">
                                <td class="whitespace-nowrap px-6 py-4 text-xs text-slate-500">
                                    {{ formatDateTime(log.created_at) }}
                                </td>
                                <td class="px-6 py-4">
                                    <p class="text-xs font-semibold text-slate-900">{{ log.actor_name }}</p>
                                    <p v-if="log.actor_email" class="text-[11px] text-slate-500">{{ log.actor_email }}</p>
                                </td>
                                <td class="whitespace-nowrap px-6 py-4">
                                    <span class="rounded-md bg-indigo-50 px-2 py-0.5 font-mono text-[11px] font-semibold text-indigo-700">
                                        {{ log.module }}
                                    </span>
                                    <p class="mt-1 font-mono text-xs text-slate-600">{{ log.action }}</p>
                                </td>
                                <td class="max-w-md px-6 py-4 text-xs text-slate-700">
                                    {{ log.description || '—' }}
                                    <p v-if="log.ip_address" class="mt-0.5 font-mono text-[11px] text-slate-400">
                                        IP: {{ log.ip_address }}
                                    </p>
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 text-right">
                                    <button
                                        type="button"
                                        class="inline-flex items-center gap-1 rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50"
                                        @click="selectedLog = log"
                                    >
                                        <Eye class="h-3.5 w-3.5" aria-hidden="true" />
                                        <span>Lihat</span>
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <Pagination
                    :links="logs.links"
                    :from="logs.from"
                    :to="logs.to"
                    :total="logs.total"
                />
            </section>
        </div>

        <ModalDialog
            :open="Boolean(selectedLog)"
            title="Detail Log Aktivitas"
            :subtitle="selectedLog ? `${selectedLog.action} · ${formatDateTime(selectedLog.created_at)}` : ''"
            max-width="max-w-2xl"
            @close="selectedLog = null"
        >
            <div v-if="selectedLog" class="space-y-4 text-xs">
                <dl class="grid grid-cols-1 gap-3 rounded-xl bg-slate-50 p-4 sm:grid-cols-2">
                    <div>
                        <dt class="font-medium text-slate-500">Aktor</dt>
                        <dd class="mt-0.5 font-semibold text-slate-900">{{ selectedLog.actor_name }}</dd>
                    </div>
                    <div>
                        <dt class="font-medium text-slate-500">Alamat IP</dt>
                        <dd class="mt-0.5 font-mono text-slate-800">{{ selectedLog.ip_address || '—' }}</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="font-medium text-slate-500">Deskripsi</dt>
                        <dd class="mt-0.5 text-slate-800">{{ selectedLog.description || '—' }}</dd>
                    </div>
                </dl>

                <div v-if="selectedLog.old_values" class="space-y-1">
                    <p class="font-semibold text-slate-700">Nilai Sebelumnya</p>
                    <pre class="overflow-x-auto rounded-xl bg-slate-900 p-3.5 font-mono text-[11px] text-slate-100">{{ JSON.stringify(selectedLog.old_values, null, 2) }}</pre>
                </div>

                <div v-if="selectedLog.new_values" class="space-y-1">
                    <p class="font-semibold text-slate-700">Nilai Baru</p>
                    <pre class="overflow-x-auto rounded-xl bg-slate-900 p-3.5 font-mono text-[11px] text-emerald-200">{{ JSON.stringify(selectedLog.new_values, null, 2) }}</pre>
                </div>
            </div>

            <template #footer>
                <button
                    type="button"
                    class="rounded-xl bg-slate-900 px-4 py-2 text-xs font-semibold text-white hover:bg-slate-800"
                    @click="selectedLog = null"
                >
                    Tutup
                </button>
            </template>
        </ModalDialog>
    </AppLayout>
</template>
