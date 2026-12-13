<script setup>
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { Eye, RotateCcw, Search } from 'lucide-vue-next';
import AppLayout from '@/Layouts/AppLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { useAuth } from '@/Composables/useAuth';

const props = defineProps({
    participants: { type: Object, required: true },
    periods: { type: Array, required: true },
    statusOptions: { type: Array, required: true },
    isLecturer: { type: Boolean, default: false },
    filters: { type: Object, required: true },
});

const { formatDateTime } = useAuth();

const search = ref(props.filters.search ?? '');
const periodId = ref(props.filters.period_id ?? '');
const status = ref(props.filters.status ?? '');
const angkatan = ref(props.filters.angkatan ?? '');

const applyFilters = () => {
    router.get(
        route('participants.index'),
        {
            search: search.value || undefined,
            period_id: periodId.value || undefined,
            status: status.value || undefined,
            angkatan: angkatan.value || undefined,
        },
        { preserveState: true, replace: true },
    );
};

const resetFilters = () => {
    search.value = '';
    periodId.value = '';
    status.value = '';
    angkatan.value = '';
    router.get(route('participants.index'), {}, { preserveState: true, replace: true });
};
</script>

<template>
    <Head :title="isLecturer ? 'Mahasiswa Bimbingan' : 'Peserta GASPOL'" />

    <AppLayout :title="isLecturer ? 'Mahasiswa Bimbingan Saya' : 'Daftar Peserta GASPOL'">
        <div class="space-y-6">
            <section class="rounded-2xl border border-slate-200/80 bg-white shadow-xs">
                <div class="border-b border-slate-200/80 p-5">
                    <search>
                        <form class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-12" @submit.prevent="applyFilters">
                            <div class="lg:col-span-4">
                                <label for="part-search" class="mb-1 block text-xs font-medium text-slate-600">Cari Mahasiswa / NIM / Topik</label>
                                <div class="relative">
                                    <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" aria-hidden="true" />
                                    <input id="part-search" v-model="search" type="search" placeholder="Nama, NIM, atau topik..." class="block w-full rounded-xl border border-slate-300 py-2 pl-9 pr-3 text-sm" />
                                </div>
                            </div>
                            <div class="lg:col-span-3">
                                <label for="part-period" class="mb-1 block text-xs font-medium text-slate-600">Periode</label>
                                <select id="part-period" v-model="periodId" class="block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                                    <option value="">Semua Periode</option>
                                    <option v-for="p in periods" :key="p.id" :value="String(p.id)">{{ p.name }}</option>
                                </select>
                            </div>
                            <div class="lg:col-span-2">
                                <label for="part-status" class="mb-1 block text-xs font-medium text-slate-600">Status</label>
                                <select id="part-status" v-model="status" class="block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                                    <option value="">Semua Status</option>
                                    <option v-for="opt in statusOptions" :key="opt.value" :value="opt.value">{{ opt.label }}</option>
                                </select>
                            </div>
                            <div class="lg:col-span-1">
                                <label for="part-angk" class="mb-1 block text-xs font-medium text-slate-600">Angkatan</label>
                                <input id="part-angk" v-model="angkatan" type="number" placeholder="2022" class="block w-full rounded-xl border border-slate-300 px-2.5 py-2 text-sm" />
                            </div>
                            <div class="flex items-end gap-2 lg:col-span-2">
                                <button type="submit" class="inline-flex flex-1 items-center justify-center rounded-xl bg-slate-900 px-3 py-2 text-xs font-semibold text-white">Filter</button>
                                <button type="button" class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-slate-300 text-slate-600" aria-label="Reset filter peserta" @click="resetFilters">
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
                                <th scope="col" class="px-6 py-3.5">Mahasiswa</th>
                                <th scope="col" class="px-6 py-3.5">Periode &amp; Topik</th>
                                <th scope="col" class="px-6 py-3.5">Pembimbing &amp; Bimbingan</th>
                                <th scope="col" class="px-6 py-3.5">Status Peserta</th>
                                <th scope="col" class="px-6 py-3.5 text-right">Detail</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            <tr v-if="participants.data.length === 0">
                                <td colspan="5" class="px-6 py-12 text-center text-sm text-slate-500">
                                    Belum ada data peserta GASPOL yang sesuai.
                                </td>
                            </tr>
                            <tr v-for="p in participants.data" :key="p.id" class="hover:bg-slate-50/70">
                                <td class="px-6 py-4">
                                    <p class="font-semibold text-slate-900">{{ p.student_name }}</p>
                                    <p class="text-xs text-slate-500">
                                        NIM {{ p.student_nim }} · Angk. {{ p.student_angkatan }}
                                        <span v-if="p.student_kelas"> · {{ p.student_kelas }}</span>
                                    </p>
                                </td>
                                <td class="max-w-md px-6 py-4">
                                    <p class="text-xs font-semibold text-indigo-700">{{ p.period_name }}</p>
                                    <p class="mt-0.5 line-clamp-2 text-xs text-slate-700">{{ p.research_topic }}</p>
                                </td>
                                <td class="px-6 py-4 text-xs text-slate-600">
                                    <div v-if="p.supervisors && p.supervisors.length > 0" class="space-y-0.5">
                                        <p v-for="sup in p.supervisors" :key="sup" class="font-medium text-slate-800">{{ sup }}</p>
                                    </div>
                                    <p v-else class="text-amber-700">Belum ditetapkan</p>
                                    <p class="mt-1 text-[11px] text-slate-400">{{ p.supervision_logs_count ?? 0 }} catatan bimbingan</p>
                                </td>
                                <td class="whitespace-nowrap px-6 py-4">
                                    <StatusBadge :label="p.status_label" :color="p.status_color" />
                                    <p class="mt-1 text-[11px] text-slate-400">{{ formatDateTime(p.enrolled_at) }}</p>
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 text-right">
                                    <Link
                                        :href="route('participants.show', p.id)"
                                        class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:border-indigo-300 hover:bg-indigo-50 hover:text-indigo-700"
                                    >
                                        <Eye class="h-3.5 w-3.5" aria-hidden="true" />
                                        <span>Detail</span>
                                    </Link>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <Pagination :links="participants.links" :from="participants.from" :to="participants.to" :total="participants.total" />
            </section>
        </div>
    </AppLayout>
</template>
