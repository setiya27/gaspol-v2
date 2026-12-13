<script setup>
import { computed, ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Download, History, RefreshCw, Save, UserPlus } from 'lucide-vue-next';
import AppLayout from '@/Layouts/AppLayout.vue';
import MbkmDisclaimerBanner from '@/Components/MbkmDisclaimerBanner.vue';
import ModalDialog from '@/Components/ModalDialog.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { useAuth } from '@/Composables/useAuth';

const props = defineProps({
    participant: { type: Object, required: true },
    participationHistory: { type: Array, required: true },
    availableLecturers: { type: Array, default: () => [] },
    statusOptions: { type: Array, required: true },
    canUpdateStatus: { type: Boolean, default: false },
    canAssignSupervisor: { type: Boolean, default: false },
});

const { formatDateTime } = useAuth();

const activeSupervisors = computed(() =>
    (props.participant.supervisors ?? []).filter((s) => s.is_active),
);

const statusForm = useForm({
    status: props.participant.status,
    note: props.participant.mbkm_report_note ?? '',
});

const updateStatus = () => {
    statusForm.patch(route('participants.status', props.participant.id), {
        preserveScroll: true,
    });
};

// Assign supervisor modal
const assignModalOpen = ref(false);
const assignForm = useForm({
    lecturer_id: '',
    role_type: 'primary',
});

const openAssignModal = () => {
    assignForm.reset();
    assignForm.clearErrors();
    assignForm.role_type = activeSupervisors.value.some((s) => s.role_type === 'primary') ? 'co_supervisor' : 'primary';
    assignModalOpen.value = true;
};

const submitAssign = () => {
    assignForm.post(route('supervisors.assign', props.participant.id), {
        preserveScroll: true,
        onSuccess: () => {
            assignModalOpen.value = false;
        },
    });
};

// Replace supervisor modal (with mandatory reason)
const replaceTarget = ref(null);
const replaceForm = useForm({
    new_lecturer_id: '',
    role_type: 'primary',
    change_reason: '',
});

const openReplaceModal = (assignment) => {
    replaceTarget.value = assignment;
    replaceForm.reset();
    replaceForm.clearErrors();
    replaceForm.role_type = assignment.role_type;
};

const submitReplace = () => {
    replaceForm.put(route('supervisors.replace', props.participant.id), {
        preserveScroll: true,
        onSuccess: () => {
            replaceTarget.value = null;
        },
    });
};
</script>

<template>
    <Head :title="`Peserta — ${participant.student.name}`" />

    <AppLayout :title="`Detail Peserta: ${participant.student.name}`">
        <div class="space-y-6">
            <div>
                <Link :href="route('participants.index')" class="inline-flex items-center gap-1.5 text-xs font-semibold text-indigo-600 hover:text-indigo-700">
                    <ArrowLeft class="h-3.5 w-3.5" aria-hidden="true" />
                    <span>Kembali ke Daftar Peserta</span>
                </Link>
            </div>

            <MbkmDisclaimerBanner compact />

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
                <!-- Left Main Info -->
                <div class="space-y-6 lg:col-span-8">
                    <section class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs">
                        <div class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 pb-4">
                            <div>
                                <h2 class="text-lg font-bold text-slate-900">{{ participant.student.name }}</h2>
                                <p class="text-xs text-slate-500">
                                    NIM {{ participant.student.nim }} · {{ participant.student.program_studi }}
                                </p>
                            </div>
                            <StatusBadge :label="participant.status_label" :color="participant.status_color" />
                        </div>

                        <dl class="mt-4 grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
                            <div>
                                <dt class="text-xs font-medium text-slate-500">Periode GASPOL</dt>
                                <dd class="mt-0.5 font-semibold text-slate-900">{{ participant.period.name }} ({{ participant.period.code }})</dd>
                            </div>
                            <div>
                                <dt class="text-xs font-medium text-slate-500">Angkatan / Semester / Kelas</dt>
                                <dd class="mt-0.5 text-slate-800">
                                    {{ participant.student.angkatan }} / Semester {{ participant.student.semester }}
                                    <span v-if="participant.student.kelas"> / {{ participant.student.kelas }}</span>
                                </dd>
                            </div>
                            <div>
                                <dt class="text-xs font-medium text-slate-500">Email &amp; Kontak</dt>
                                <dd class="mt-0.5 text-slate-800">{{ participant.student.email }} <span v-if="participant.student.phone">· {{ participant.student.phone }}</span></dd>
                            </div>
                            <div>
                                <dt class="text-xs font-medium text-slate-500">IPK &amp; Ditetapkan Pada</dt>
                                <dd class="mt-0.5 text-slate-800">{{ participant.student.gpa ?? '—' }} · {{ formatDateTime(participant.enrolled_at) }}</dd>
                            </div>
                        </dl>
                    </section>

                    <!-- Dosen Pembimbing & Riwayat Perubahan -->
                    <section class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs">
                        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4">
                            <div>
                                <h3 class="text-base font-semibold text-slate-900">Dosen Pembimbing Internal</h3>
                                <p class="text-xs text-slate-500">Penetapan pembimbing internal Prodi beserta riwayat &amp; alasan perubahan.</p>
                            </div>
                            <button
                                v-if="canAssignSupervisor"
                                type="button"
                                class="inline-flex items-center gap-1.5 rounded-xl bg-indigo-600 px-3.5 py-2 text-xs font-semibold text-white hover:bg-indigo-700"
                                @click="openAssignModal"
                            >
                                <UserPlus class="h-3.5 w-3.5" aria-hidden="true" />
                                <span>Tetapkan Pembimbing</span>
                            </button>
                        </div>

                        <div v-if="participant.supervisors.length === 0" class="py-6 text-center text-sm text-slate-500">
                            Belum ada dosen pembimbing yang ditetapkan untuk peserta ini.
                        </div>

                        <ul v-else class="mt-4 space-y-3">
                            <li
                                v-for="sup in participant.supervisors"
                                :key="sup.id"
                                class="rounded-xl border p-4"
                                :class="sup.is_active ? 'border-emerald-200 bg-emerald-50/40' : 'border-slate-200 bg-slate-50/70 opacity-80'"
                            >
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div>
                                        <div class="flex flex-wrap items-center gap-2">
                                            <p class="text-sm font-bold text-slate-900">{{ sup.lecturer_name }}</p>
                                            <StatusBadge :label="sup.role_label" :color="sup.role_type === 'primary' ? 'indigo' : 'sky'" :dot="false" />
                                            <StatusBadge :label="sup.is_active ? 'Aktif' : 'Riwayat'" :color="sup.is_active ? 'emerald' : 'slate'" />
                                        </div>
                                        <p class="mt-1 text-xs text-slate-500">
                                            NIDN {{ sup.lecturer_nidn }} · Ditetapkan {{ formatDateTime(sup.assigned_at) }}
                                            <span v-if="sup.ended_at"> · Berakhir {{ formatDateTime(sup.ended_at) }}</span>
                                        </p>
                                        <p v-if="sup.change_reason" class="mt-1.5 rounded-lg bg-amber-50 px-2.5 py-1.5 text-xs text-amber-900">
                                            <strong>Alasan Perubahan:</strong> {{ sup.change_reason }}
                                        </p>
                                    </div>

                                    <button
                                        v-if="canAssignSupervisor && sup.is_active"
                                        type="button"
                                        class="inline-flex items-center gap-1 rounded-lg border border-amber-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-amber-800 hover:bg-amber-50"
                                        @click="openReplaceModal(sup)"
                                    >
                                        <RefreshCw class="h-3.5 w-3.5" aria-hidden="true" />
                                        <span>Ganti Pembimbing</span>
                                    </button>
                                </div>
                            </li>
                        </ul>
                    </section>

                    <!-- Registration Plan & Docs -->
                    <section class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs">
                        <h3 class="text-base font-semibold text-slate-900">Rencana Karya &amp; Pendaftaran Internal</h3>
                        <p class="mt-0.5 font-mono text-xs text-indigo-600">{{ participant.registration.code }}</p>

                        <dl class="mt-4 space-y-3 text-sm">
                            <div>
                                <dt class="text-xs font-medium text-slate-500">Topik / Minat Penelitian</dt>
                                <dd class="mt-0.5 font-medium text-slate-900">{{ participant.registration.research_topic }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs font-medium text-slate-500">Rencana Publikasi</dt>
                                <dd class="mt-0.5 whitespace-pre-line text-slate-700">{{ participant.registration.publication_plan }}</dd>
                            </div>
                            <div v-if="participant.registration.target_venue">
                                <dt class="text-xs font-medium text-slate-500">Target Jurnal / Konferensi</dt>
                                <dd class="mt-0.5 text-slate-800">{{ participant.registration.target_venue }}</dd>
                            </div>
                        </dl>

                        <div v-if="participant.documents.length > 0" class="mt-5 border-t border-slate-100 pt-4">
                            <p class="mb-2 text-xs font-semibold text-slate-700">Dokumen Pendaftaran Privat</p>
                            <ul class="space-y-2">
                                <li v-for="doc in participant.documents" :key="doc.id">
                                    <a :href="doc.download_url" class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold text-indigo-700 hover:bg-indigo-50">
                                        <Download class="h-4 w-4" aria-hidden="true" />
                                        <span>v{{ doc.version_number }} — {{ doc.original_filename }}</span>
                                    </a>
                                </li>
                            </ul>
                        </div>
                    </section>
                </div>

                <!-- Right Sidebar -->
                <div class="space-y-6 lg:col-span-4">
                    <section v-if="canUpdateStatus" class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs">
                        <h3 class="text-sm font-semibold text-slate-900">Perbarui Status Peserta (Internal)</h3>
                        <p class="mt-1 text-xs text-slate-500">Status ini adalah monitoring internal Prodi, bukan keputusan resmi Universitas.</p>

                        <form class="mt-4 space-y-3" @submit.prevent="updateStatus">
                            <div>
                                <label for="ps-status" class="mb-1 block text-xs font-medium text-slate-600">Status Peserta</label>
                                <select id="ps-status" v-model="statusForm.status" class="block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                                    <option v-for="opt in statusOptions" :key="opt.value" :value="opt.value">{{ opt.label }}</option>
                                </select>
                            </div>
                            <div>
                                <label for="ps-note" class="mb-1 block text-xs font-medium text-slate-600">Catatan Status (Opsional)</label>
                                <textarea id="ps-note" v-model="statusForm.note" rows="3" class="block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm" />
                            </div>
                            <button type="submit" :disabled="statusForm.processing" class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-xs font-semibold text-white hover:bg-indigo-700">
                                <Save class="h-3.5 w-3.5" aria-hidden="true" />
                                <span>Simpan Status</span>
                            </button>
                        </form>
                    </section>

                    <section class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs">
                        <div class="flex items-center gap-2">
                            <History class="h-4 w-4 text-indigo-600" aria-hidden="true" />
                            <h3 class="text-sm font-semibold text-slate-900">Riwayat Keikutsertaan Periode</h3>
                        </div>

                        <ul class="mt-4 space-y-3">
                            <li v-for="item in participationHistory" :key="item.id" class="rounded-xl border border-slate-100 bg-slate-50/70 p-3">
                                <p class="text-xs font-semibold text-slate-900">{{ item.period_name }}</p>
                                <div class="mt-1.5 flex items-center justify-between gap-2">
                                    <StatusBadge :label="item.status_label" :color="item.status_color" />
                                    <span class="text-[11px] text-slate-400">{{ formatDateTime(item.enrolled_at) }}</span>
                                </div>
                            </li>
                        </ul>
                    </section>
                </div>
            </div>
        </div>

        <!-- Assign Supervisor Modal -->
        <ModalDialog :open="assignModalOpen" title="Tetapkan Dosen Pembimbing" subtitle="Pilih dosen pembimbing internal beserta perannya." @close="assignModalOpen = false">
            <form id="assign-sup-form" class="space-y-4" @submit.prevent="submitAssign">
                <div>
                    <label for="as-role" class="mb-1 block text-sm font-medium text-slate-700">Peran Pembimbing *</label>
                    <select id="as-role" v-model="assignForm.role_type" class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                        <option value="primary">Pembimbing Utama</option>
                        <option value="co_supervisor">Pembimbing Pendamping</option>
                    </select>
                    <p v-if="assignForm.errors.role_type" role="alert" class="mt-1 text-xs text-rose-600">{{ assignForm.errors.role_type }}</p>
                </div>
                <div>
                    <label for="as-lec" class="mb-1 block text-sm font-medium text-slate-700">Dosen Pembimbing *</label>
                    <select id="as-lec" v-model="assignForm.lecturer_id" required class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                        <option value="" disabled>-- Pilih Dosen --</option>
                        <option v-for="l in availableLecturers" :key="l.id" :value="l.id">
                            {{ l.name }} (Beban: {{ l.active_count }}/{{ l.max_supervisees }})
                        </option>
                    </select>
                    <p v-if="assignForm.errors.lecturer_id" role="alert" class="mt-1 text-xs text-rose-600">{{ assignForm.errors.lecturer_id }}</p>
                </div>
            </form>
            <template #footer>
                <button type="button" class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700" @click="assignModalOpen = false">Batal</button>
                <button type="submit" form="assign-sup-form" :disabled="assignForm.processing" class="rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white">Tetapkan</button>
            </template>
        </ModalDialog>

        <!-- Replace Supervisor Modal -->
        <ModalDialog :open="Boolean(replaceTarget)" title="Ganti Dosen Pembimbing" :subtitle="replaceTarget ? `Mengganti ${replaceTarget.lecturer_name} (${replaceTarget.role_label})` : ''" @close="replaceTarget = null">
            <form id="replace-sup-form" class="space-y-4" @submit.prevent="submitReplace">
                <div>
                    <label for="rp-lec" class="mb-1 block text-sm font-medium text-slate-700">Dosen Pembimbing Pengganti *</label>
                    <select id="rp-lec" v-model="replaceForm.new_lecturer_id" required class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                        <option value="" disabled>-- Pilih Dosen Pengganti --</option>
                        <option v-for="l in availableLecturers" :key="l.id" :value="l.id">
                            {{ l.name }} (Beban: {{ l.active_count }}/{{ l.max_supervisees }})
                        </option>
                    </select>
                    <p v-if="replaceForm.errors.new_lecturer_id || replaceForm.errors.lecturer_id" role="alert" class="mt-1 text-xs text-rose-600">
                        {{ replaceForm.errors.new_lecturer_id || replaceForm.errors.lecturer_id }}
                    </p>
                </div>
                <div>
                    <label for="rp-reason" class="mb-1 block text-sm font-medium text-slate-700">Alasan Perubahan Pembimbing * (Min. 10 karakter)</label>
                    <textarea id="rp-reason" v-model="replaceForm.change_reason" rows="3" required minlength="10" placeholder="Jelaskan alasan pergantian pembimbing untuk arsip riwayat Prodi..." class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm" />
                    <p v-if="replaceForm.errors.change_reason" role="alert" class="mt-1 text-xs text-rose-600">{{ replaceForm.errors.change_reason }}</p>
                </div>
            </form>
            <template #footer>
                <button type="button" class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700" @click="replaceTarget = null">Batal</button>
                <button type="submit" form="replace-sup-form" :disabled="replaceForm.processing" class="rounded-xl bg-amber-600 px-4 py-2 text-sm font-semibold text-white hover:bg-amber-700">Simpan Pergantian</button>
            </template>
        </ModalDialog>
    </AppLayout>
</template>
