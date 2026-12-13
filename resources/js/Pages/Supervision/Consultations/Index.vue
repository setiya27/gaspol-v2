<script setup>
import { ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { CalendarClock, CheckCircle2, MapPin, Plus, RotateCcw, Search, Video } from 'lucide-vue-next';
import AppLayout from '@/Layouts/AppLayout.vue';
import ModalDialog from '@/Components/ModalDialog.vue';
import Pagination from '@/Components/Pagination.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { useAuth } from '@/Composables/useAuth';

const props = defineProps({
    consultations: { type: Object, required: true },
    proposableTargets: { type: Array, default: () => [] },
    statusOptions: { type: Array, required: true },
    canPropose: { type: Boolean, default: false },
    canRespond: { type: Boolean, default: false },
    filters: { type: Object, required: true },
});

const { formatDateTime } = useAuth();

const search = ref(props.filters.search ?? '');
const status = ref(props.filters.status ?? '');

const applyFilters = () => {
    router.get(
        route('consultations.index'),
        { search: search.value || undefined, status: status.value || undefined },
        { preserveState: true, replace: true },
    );
};

const resetFilters = () => {
    search.value = '';
    status.value = '';
    router.get(route('consultations.index'), {}, { preserveState: true, replace: true });
};

// Propose modal
const proposeOpen = ref(false);
const selectedTargetIndex = ref(0);
const proposeForm = useForm({
    participant_id: '',
    lecturer_id: '',
    scheduled_at: '',
    mode: 'offline',
    location_or_link: '',
    topic: '',
});

const openPropose = () => {
    selectedTargetIndex.value = 0;
    proposeForm.reset();
    proposeForm.clearErrors();
    proposeForm.mode = 'offline';
    proposeOpen.value = true;
};

const submitPropose = () => {
    const target = props.proposableTargets[selectedTargetIndex.value];
    if (!target) return;

    proposeForm.participant_id = target.participant_id;
    proposeForm.lecturer_id = target.lecturer_id;

    proposeForm.post(route('consultations.store'), {
        preserveScroll: true,
        onSuccess: () => {
            proposeOpen.value = false;
        },
    });
};

// Respond modal (Lecturer)
const respondTarget = ref(null);
const respondForm = useForm({
    status: 'approved',
    scheduled_at: '',
    reschedule_reason: '',
    lecturer_notes: '',
});

const openRespond = (item) => {
    respondTarget.value = item;
    respondForm.clearErrors();
    respondForm.status = 'approved';
    respondForm.scheduled_at = item.scheduled_at_input ?? '';
    respondForm.reschedule_reason = item.reschedule_reason ?? '';
    respondForm.lecturer_notes = item.lecturer_notes ?? '';
};

const submitRespond = () => {
    if (!respondTarget.value) return;
    respondForm.patch(route('consultations.respond', respondTarget.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            respondTarget.value = null;
        },
    });
};
</script>

<template>
    <Head title="Jadwal Konsultasi" />

    <AppLayout title="Jadwal Konsultasi & Bimbingan">
        <div class="space-y-6">
            <section class="rounded-2xl border border-slate-200/80 bg-white shadow-xs">
                <div class="flex flex-col gap-4 border-b border-slate-200/80 p-5 lg:flex-row lg:items-end lg:justify-between">
                    <search class="flex-1">
                        <form class="grid grid-cols-1 gap-3 sm:grid-cols-12" @submit.prevent="applyFilters">
                            <div class="sm:col-span-6">
                                <label for="c-search" class="mb-1 block text-xs font-medium text-slate-600">Cari Topik / Mahasiswa / Dosen</label>
                                <div class="relative">
                                    <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" aria-hidden="true" />
                                    <input id="c-search" v-model="search" type="search" placeholder="Pokok bahasan, nama mahasiswa, atau dosen..." class="block w-full rounded-xl border border-slate-300 py-2 pl-9 pr-3 text-sm" />
                                </div>
                            </div>
                            <div class="sm:col-span-3">
                                <label for="c-status" class="mb-1 block text-xs font-medium text-slate-600">Status</label>
                                <select id="c-status" v-model="status" class="block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                                    <option value="">Semua Status</option>
                                    <option v-for="opt in statusOptions" :key="opt.value" :value="opt.value">{{ opt.label }}</option>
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
                        v-if="canPropose"
                        type="button"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700"
                        @click="openPropose"
                    >
                        <Plus class="h-4 w-4" aria-hidden="true" />
                        <span>Ajukan Jadwal Konsultasi</span>
                    </button>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                        <thead class="bg-slate-50/80 text-xs font-semibold tracking-wide text-slate-500 uppercase">
                            <tr>
                                <th scope="col" class="px-6 py-3.5">Waktu &amp; Media</th>
                                <th scope="col" class="px-6 py-3.5">Mahasiswa &amp; Pembimbing</th>
                                <th scope="col" class="px-6 py-3.5">Pokok Bahasan</th>
                                <th scope="col" class="px-6 py-3.5">Status</th>
                                <th v-if="canRespond" scope="col" class="px-6 py-3.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            <tr v-if="consultations.data.length === 0">
                                <td :colspan="canRespond ? 5 : 4" class="px-6 py-12 text-center text-sm text-slate-500">
                                    Belum ada jadwal konsultasi yang tercatat.
                                </td>
                            </tr>
                            <tr v-for="item in consultations.data" :key="item.id" class="hover:bg-slate-50/70">
                                <td class="whitespace-nowrap px-6 py-4 align-top">
                                    <div class="flex items-center gap-1.5 text-xs font-semibold text-slate-900">
                                        <CalendarClock class="h-3.5 w-3.5 text-indigo-600" aria-hidden="true" />
                                        <span>{{ formatDateTime(item.scheduled_at) }}</span>
                                    </div>
                                    <div class="mt-1 flex items-center gap-1 text-xs text-slate-500">
                                        <Video v-if="item.mode === 'online'" class="h-3.5 w-3.5 text-sky-600" aria-hidden="true" />
                                        <MapPin v-else class="h-3.5 w-3.5 text-emerald-600" aria-hidden="true" />
                                        <span class="max-w-44 truncate">{{ item.location_or_link }}</span>
                                    </div>
                                </td>
                                <td class="px-6 py-4 align-top text-xs">
                                    <p class="font-semibold text-slate-900">{{ item.student_name }} ({{ item.student_nim }})</p>
                                    <p class="mt-0.5 text-slate-600">Pembimbing: {{ item.lecturer_name }}</p>
                                    <p class="mt-0.5 text-[11px] text-slate-400">{{ item.period_name }}</p>
                                </td>
                                <td class="max-w-md px-6 py-4 align-top text-xs">
                                    <p class="font-medium text-slate-900">{{ item.topic }}</p>
                                    <p v-if="item.reschedule_reason" class="mt-1 rounded bg-amber-50 px-2 py-1 text-amber-900">
                                        <strong>Alasan Reschedule:</strong> {{ item.reschedule_reason }}
                                    </p>
                                    <p v-if="item.lecturer_notes" class="mt-1 text-slate-500">
                                        <strong>Catatan Dosen:</strong> {{ item.lecturer_notes }}
                                    </p>
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 align-top">
                                    <StatusBadge :label="item.status_label" :color="item.status_color" />
                                </td>
                                <td v-if="canRespond" class="whitespace-nowrap px-6 py-4 align-top text-right">
                                    <button
                                        type="button"
                                        class="inline-flex items-center gap-1 rounded-lg border border-indigo-200 bg-indigo-50 px-3 py-1.5 text-xs font-semibold text-indigo-700 hover:bg-indigo-100"
                                        @click="openRespond(item)"
                                    >
                                        <CheckCircle2 class="h-3.5 w-3.5" aria-hidden="true" />
                                        <span>Kelola</span>
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <Pagination :links="consultations.links" :from="consultations.from" :to="consultations.to" :total="consultations.total" />
            </section>
        </div>

        <!-- Propose Consultation Modal -->
        <ModalDialog :open="proposeOpen" title="Ajukan Jadwal Konsultasi" max-width="max-w-xl" @close="proposeOpen = false">
            <form id="propose-form" class="space-y-4" @submit.prevent="submitPropose">
                <div>
                    <label for="pc-target" class="mb-1 block text-sm font-medium text-slate-700">Peserta / Pembimbing *</label>
                    <select id="pc-target" v-model="selectedTargetIndex" class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                        <option v-for="(t, idx) in proposableTargets" :key="idx" :value="idx">{{ t.label }}</option>
                    </select>
                </div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="pc-date" class="mb-1 block text-sm font-medium text-slate-700">Tanggal &amp; Jam *</label>
                        <input id="pc-date" v-model="proposeForm.scheduled_at" type="datetime-local" required class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm" />
                        <p v-if="proposeForm.errors.scheduled_at" role="alert" class="mt-1 text-xs text-rose-600">{{ proposeForm.errors.scheduled_at }}</p>
                    </div>
                    <div>
                        <label for="pc-mode" class="mb-1 block text-sm font-medium text-slate-700">Mode Pertemuan *</label>
                        <select id="pc-mode" v-model="proposeForm.mode" class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                            <option value="offline">Luring (Tatap Muka)</option>
                            <option value="online">Daring (Zoom / Google Meet)</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label for="pc-loc" class="mb-1 block text-sm font-medium text-slate-700">Lokasi Ruang atau Tautan Meeting *</label>
                    <input id="pc-loc" v-model="proposeForm.location_or_link" type="text" required placeholder="Contoh: Ruang Dosen FT Lt.2 atau https://meet.google.com/..." class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm" />
                </div>
                <div>
                    <label for="pc-topic" class="mb-1 block text-sm font-medium text-slate-700">Pokok Bahasan *</label>
                    <input id="pc-topic" v-model="proposeForm.topic" type="text" required placeholder="Contoh: Review Bab Pendahuluan dan Metodologi Artikel" class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm" />
                </div>
            </form>
            <template #footer>
                <button type="button" class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700" @click="proposeOpen = false">Batal</button>
                <button type="submit" form="propose-form" :disabled="proposeForm.processing" class="rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white">Kirim Usulan</button>
            </template>
        </ModalDialog>

        <!-- Respond Consultation Modal -->
        <ModalDialog :open="Boolean(respondTarget)" title="Kelola Jadwal Konsultasi" :subtitle="respondTarget ? `${respondTarget.student_name} — ${respondTarget.topic}` : ''" @close="respondTarget = null">
            <form id="respond-form" class="space-y-4" @submit.prevent="submitRespond">
                <div>
                    <label for="rc-status" class="mb-1 block text-sm font-medium text-slate-700">Keputusan Jadwal *</label>
                    <select id="rc-status" v-model="respondForm.status" class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                        <option value="approved">Setujui Jadwal</option>
                        <option value="rescheduled">Jadwalkan Ulang</option>
                        <option value="completed">Tandai Selesai</option>
                        <option value="cancelled">Batalkan</option>
                    </select>
                </div>
                <div v-if="respondForm.status === 'rescheduled'" class="space-y-3 rounded-xl bg-amber-50 p-3.5">
                    <div>
                        <label for="rc-date" class="mb-1 block text-xs font-semibold text-amber-900">Waktu Pengganti *</label>
                        <input id="rc-date" v-model="respondForm.scheduled_at" type="datetime-local" required class="block w-full rounded-xl border border-amber-300 bg-white px-3 py-2 text-sm" />
                        <p v-if="respondForm.errors.scheduled_at" role="alert" class="mt-1 text-xs text-rose-600">{{ respondForm.errors.scheduled_at }}</p>
                    </div>
                    <div>
                        <label for="rc-reason" class="mb-1 block text-xs font-semibold text-amber-900">Alasan Penjadwalan Ulang *</label>
                        <textarea id="rc-reason" v-model="respondForm.reschedule_reason" rows="2" required class="block w-full rounded-xl border border-amber-300 bg-white px-3 py-2 text-sm" />
                        <p v-if="respondForm.errors.reschedule_reason" role="alert" class="mt-1 text-xs text-rose-600">{{ respondForm.errors.reschedule_reason }}</p>
                    </div>
                </div>
                <div>
                    <label for="rc-notes" class="mb-1 block text-sm font-medium text-slate-700">Catatan Pembimbing</label>
                    <textarea id="rc-notes" v-model="respondForm.lecturer_notes" rows="3" class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm" />
                </div>
            </form>
            <template #footer>
                <button type="button" class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700" @click="respondTarget = null">Batal</button>
                <button type="submit" form="respond-form" :disabled="respondForm.processing" class="rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white">Simpan</button>
            </template>
        </ModalDialog>
    </AppLayout>
</template>
