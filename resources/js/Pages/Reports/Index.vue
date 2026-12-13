<script setup>
import { computed, ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { Download, FileSpreadsheet, FileText, GraduationCap } from 'lucide-vue-next';
import AppLayout from '@/Layouts/AppLayout.vue';
import MbkmDisclaimerBanner from '@/Components/MbkmDisclaimerBanner.vue';
import ModalDialog from '@/Components/ModalDialog.vue';

const props = defineProps({
    catalog: { type: Array, required: true },
    report: { type: Object, required: true },
    filters: { type: Object, required: true },
    filterOptions: { type: Object, required: true },
    isLecturer: { type: Boolean, default: false },
    canManageGraduation: { type: Boolean, default: false },
    studentsForGraduation: { type: Array, default: () => [] },
});

const reportType = ref(props.filters.report_type ?? 'registrations');
const periodId = ref(props.filters.period_id ?? '');
const angkatan = ref(props.filters.angkatan ?? '');
const lecturerId = ref(props.filters.lecturer_id ?? '');

const queryParams = computed(() => ({
    report_type: reportType.value,
    period_id: periodId.value || undefined,
    angkatan: angkatan.value || undefined,
    lecturer_id: lecturerId.value || undefined,
}));

const applyReport = () => {
    router.get(route('reports.index'), queryParams.value, { preserveState: true, replace: true });
};

const pdfUrl = computed(() => route('reports.export.pdf', queryParams.value));
const excelUrl = computed(() => route('reports.export.excel', queryParams.value));

// Graduation input modal (Admin Prodi only, for Report #10)
const gradModalOpen = ref(false);
const selectedStudentId = ref(props.studentsForGraduation[0]?.id ?? '');
const gradForm = useForm({
    graduation_status: 'lulus',
    graduated_at: new Date().toISOString().slice(0, 10),
    is_on_time_graduation: true,
});

const openGradModal = () => {
    selectedStudentId.value = props.studentsForGraduation[0]?.id ?? '';
    gradModalOpen.value = true;
};

const submitGraduation = () => {
    if (!selectedStudentId.value) return;
    gradForm.patch(route('admin.students.graduation', selectedStudentId.value), {
        preserveScroll: true,
        onSuccess: () => {
            gradModalOpen.value = false;
        },
    });
};
</script>

<template>
    <Head title="Laporan & Ekspor" />

    <AppLayout title="Laporan &amp; Analitik Program GASPOL">
        <div class="space-y-6">
            <MbkmDisclaimerBanner compact />

            <!-- Report Selector & Filters -->
            <section class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs">
                <form class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-12" @submit.prevent="applyReport">
                    <div class="lg:col-span-4">
                        <label for="rp-type" class="mb-1 block text-xs font-medium text-slate-600">Pilih Jenis Laporan (10 Laporan PRD)</label>
                        <select id="rp-type" v-model="reportType" class="block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                            <option v-for="c in catalog" :key="c.key" :value="c.key">{{ c.title }}</option>
                        </select>
                    </div>
                    <div class="lg:col-span-3">
                        <label for="rp-period" class="mb-1 block text-xs font-medium text-slate-600">Periode GASPOL</label>
                        <select id="rp-period" v-model="periodId" class="block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                            <option value="">Semua Periode</option>
                            <option v-for="p in filterOptions.periods" :key="p.id" :value="String(p.id)">{{ p.name }}</option>
                        </select>
                    </div>
                    <div class="lg:col-span-2">
                        <label for="rp-angk" class="mb-1 block text-xs font-medium text-slate-600">Angkatan</label>
                        <select id="rp-angk" v-model="angkatan" class="block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                            <option value="">Semua</option>
                            <option v-for="a in filterOptions.angkatans" :key="a" :value="String(a)">{{ a }}</option>
                        </select>
                    </div>
                    <div v-if="!isLecturer" class="lg:col-span-2">
                        <label for="rp-lec" class="mb-1 block text-xs font-medium text-slate-600">Pembimbing</label>
                        <select id="rp-lec" v-model="lecturerId" class="block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                            <option value="">Semua</option>
                            <option v-for="l in filterOptions.lecturers" :key="l.id" :value="String(l.id)">{{ l.name }}</option>
                        </select>
                    </div>
                    <div class="flex items-end lg:col-span-1">
                        <button type="submit" class="inline-flex w-full items-center justify-center rounded-xl bg-slate-900 px-3 py-2 text-xs font-semibold text-white hover:bg-slate-800">
                            Muat
                        </button>
                    </div>
                </form>

                <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-4">
                    <div>
                        <h2 class="text-base font-bold text-slate-900">{{ report.title }}</h2>
                        <p class="text-xs text-slate-500">Total {{ report.rows.length }} baris data dari database MySQL</p>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        <button
                            v-if="canManageGraduation && studentsForGraduation.length > 0"
                            type="button"
                            class="inline-flex items-center gap-1.5 rounded-xl border border-indigo-200 bg-indigo-50 px-3.5 py-2 text-xs font-semibold text-indigo-700 hover:bg-indigo-100"
                            @click="openGradModal"
                        >
                            <GraduationCap class="h-4 w-4" aria-hidden="true" />
                            <span>Input Data Kelulusan</span>
                        </button>
                        <a
                            :href="pdfUrl"
                            class="inline-flex items-center gap-1.5 rounded-xl bg-rose-600 px-4 py-2 text-xs font-semibold text-white shadow-xs hover:bg-rose-700"
                        >
                            <FileText class="h-4 w-4" aria-hidden="true" />
                            <span>Ekspor PDF</span>
                        </a>
                        <a
                            :href="excelUrl"
                            class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 px-4 py-2 text-xs font-semibold text-white shadow-xs hover:bg-emerald-700"
                        >
                            <FileSpreadsheet class="h-4 w-4" aria-hidden="true" />
                            <span>Ekspor Excel (.xlsx)</span>
                        </a>
                    </div>
                </div>
            </section>

            <!-- Report Preview Table -->
            <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-xs">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-xs sm:text-sm">
                        <thead class="bg-slate-50/80 text-xs font-semibold tracking-wide text-slate-500 uppercase">
                            <tr>
                                <th scope="col" class="w-12 px-4 py-3.5">No</th>
                                <th v-for="heading in report.headings" :key="heading" scope="col" class="px-4 py-3.5">
                                    {{ heading }}
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            <tr v-if="report.rows.length === 0">
                                <td :colspan="report.headings.length + 1" class="px-6 py-12 text-center text-sm text-slate-500">
                                    Tidak ada data untuk filter laporan yang dipilih.
                                </td>
                            </tr>
                            <tr v-for="(row, rIdx) in report.rows" :key="rIdx" class="hover:bg-slate-50/70">
                                <td class="px-4 py-3 font-mono text-xs text-slate-400">{{ rIdx + 1 }}</td>
                                <td v-for="(cell, cIdx) in row" :key="cIdx" class="px-4 py-3 text-slate-700">
                                    {{ cell }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>

        <!-- Limited Graduation Status Input Modal (Admin Prodi) -->
        <ModalDialog :open="gradModalOpen" title="Input Terbatas Status Kelulusan Peserta" subtitle="Digunakan untuk mendukung Laporan #10 (Kontribusi terhadap Kelulusan Tepat Waktu) tanpa mengubah data SIAKAD." @close="gradModalOpen = false">
            <form id="grad-form" class="space-y-4" @submit.prevent="submitGraduation">
                <div>
                    <label for="gr-st" class="mb-1 block text-sm font-medium text-slate-700">Mahasiswa Peserta *</label>
                    <select id="gr-st" v-model="selectedStudentId" required class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                        <option v-for="st in studentsForGraduation" :key="st.id" :value="st.id">
                            {{ st.nim }} — {{ st.name }} (Angk. {{ st.angkatan }})
                        </option>
                    </select>
                </div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="gr-status" class="mb-1 block text-sm font-medium text-slate-700">Status Kelulusan *</label>
                        <select id="gr-status" v-model="gradForm.graduation_status" class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                            <option value="aktif">Masih Aktif</option>
                            <option value="lulus">Lulus</option>
                        </select>
                    </div>
                    <div>
                        <label for="gr-date" class="mb-1 block text-sm font-medium text-slate-700">Tanggal Lulus</label>
                        <input id="gr-date" v-model="gradForm.graduated_at" type="date" class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm" />
                    </div>
                </div>
                <label class="inline-flex cursor-pointer items-center gap-2 text-sm text-slate-700">
                    <input v-model="gradForm.is_on_time_graduation" type="checkbox" class="h-4 w-4 rounded accent-emerald-600" />
                    <span>Menyelesaikan studi tepat waktu</span>
                </label>
            </form>
            <template #footer>
                <button type="button" class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700" @click="gradModalOpen = false">Batal</button>
                <button type="submit" form="grad-form" :disabled="gradForm.processing" class="rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white">Simpan</button>
            </template>
        </ModalDialog>
    </AppLayout>
</template>
