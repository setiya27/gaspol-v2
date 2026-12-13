<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import {
    Activity,
    ArrowRight,
    BookOpenCheck,
    CheckCircle2,
    ClipboardCheck,
    ClipboardList,
    ExternalLink,
    Megaphone,
    NotebookPen,
    RotateCcw,
    Send,
    Users,
} from 'lucide-vue-next';
import AppLayout from '@/Layouts/AppLayout.vue';
import MbkmDisclaimerBanner from '@/Components/MbkmDisclaimerBanner.vue';
import StatCard from '@/Components/StatCard.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { useAuth } from '@/Composables/useAuth';

const props = defineProps({
    mode: { type: String, default: 'manager' },
    canViewAdminMetrics: { type: Boolean, default: false },
    canViewAuditLogs: { type: Boolean, default: false },
    stats: { type: Object, required: true },
    programMetrics: { type: Object, default: () => ({}) },
    studentSummary: { type: Object, default: null },
    publicationStatusChart: { type: Array, default: () => [] },
    periodTrend: { type: Array, default: () => [] },
    supervisorRecap: { type: Array, default: () => [] },
    roleDistribution: { type: Array, default: () => [] },
    recentAuditLogs: { type: Array, default: () => [] },
    filterOptions: { type: Object, default: () => ({}) },
    filters: { type: Object, default: () => ({}) },
    announcements: { type: Array, default: () => [] },
});

const { user, can, formatDateTime } = useAuth();

const periodId = ref(props.filters.period_id ?? '');
const angkatan = ref(props.filters.angkatan ?? '');
const kelas = ref(props.filters.kelas ?? '');
const lecturerId = ref(props.filters.lecturer_id ?? '');
const participantStatus = ref(props.filters.participant_status ?? '');

const applyFilters = () => {
    router.get(
        route('dashboard'),
        {
            period_id: periodId.value || undefined,
            angkatan: angkatan.value || undefined,
            kelas: kelas.value || undefined,
            lecturer_id: lecturerId.value || undefined,
            participant_status: participantStatus.value || undefined,
        },
        { preserveState: true, replace: true },
    );
};

const resetFilters = () => {
    periodId.value = '';
    angkatan.value = '';
    kelas.value = '';
    lecturerId.value = '';
    participantStatus.value = '';
    router.get(route('dashboard'), {}, { preserveState: true, replace: true });
};

// Chart 1: Publication Status Distribution
const pubSeries = computed(() => [
    {
        name: 'Jumlah Artikel',
        data: props.publicationStatusChart.map((item) => item.count),
    },
]);

const pubChartOptions = computed(() => ({
    chart: { type: 'bar', toolbar: { show: false }, fontFamily: 'inherit' },
    plotOptions: { bar: { borderRadius: 6, horizontal: true, barHeight: '65%' } },
    colors: ['#4f46e5'],
    dataLabels: { enabled: true, style: { fontSize: '11px' } },
    xaxis: { categories: props.publicationStatusChart.map((item) => item.name) },
    grid: { borderColor: '#e2e8f0', strokeDashArray: 4 },
}));

// Chart 2: Period Trend
const trendSeries = computed(() => [
    { name: 'Pendaftar', data: props.periodTrend.map((p) => p.registrations) },
    { name: 'Peserta Diterima', data: props.periodTrend.map((p) => p.participants) },
    { name: 'Siap Rekognisi', data: props.periodTrend.map((p) => p.ready) },
    { name: 'Lapor MBKM', data: props.periodTrend.map((p) => p.mbkm) },
]);

const trendChartOptions = computed(() => ({
    chart: { type: 'bar', toolbar: { show: false }, fontFamily: 'inherit' },
    plotOptions: { bar: { borderRadius: 5, columnWidth: '60%' } },
    colors: ['#64748b', '#4f46e5', '#10b981', '#7c3aed'],
    dataLabels: { enabled: false },
    xaxis: { categories: props.periodTrend.map((p) => p.code) },
    legend: { position: 'top' },
    grid: { borderColor: '#e2e8f0', strokeDashArray: 4 },
}));

// Chart 3: Supervisor Workload & Logs
const supSeries = computed(() => [
    { name: 'Mahasiswa Bimbingan', data: props.supervisorRecap.map((s) => s.supervisees) },
    { name: 'Catatan Logbook', data: props.supervisorRecap.map((s) => s.logs) },
]);

const supChartOptions = computed(() => ({
    chart: { type: 'bar', toolbar: { show: false }, fontFamily: 'inherit' },
    plotOptions: { bar: { borderRadius: 5, columnWidth: '55%' } },
    colors: ['#0284c7', '#10b981'],
    dataLabels: { enabled: false },
    xaxis: { categories: props.supervisorRecap.map((s) => s.name) },
    legend: { position: 'top' },
    grid: { borderColor: '#e2e8f0', strokeDashArray: 4 },
}));
</script>

<template>
    <Head title="Dashboard" />

    <AppLayout title="Dashboard Analitik GASPOL">
        <div class="space-y-6">
            <!-- Greeting Header -->
            <section class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-xl font-bold text-slate-900">Selamat datang, {{ user?.name }}</h2>
                            <StatusBadge v-if="user" :label="user.primary_role_label" :color="user.primary_role_color" />
                        </div>
                        <p class="mt-1 text-sm text-slate-500">
                            Ringkasan operasional &amp; analitik internal Program GASPOL Teknik Informatika S1 UNIMMA.
                        </p>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        <Link
                            v-if="can('reports.view')"
                            :href="route('reports.index')"
                            class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-xs font-semibold text-white hover:bg-indigo-700"
                        >
                            <span>Buka Laporan PDF/Excel</span>
                            <ArrowRight class="h-3.5 w-3.5" aria-hidden="true" />
                        </Link>
                        <Link
                            v-if="mode === 'student'"
                            :href="route('registrations.index')"
                            class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-xs font-semibold text-white hover:bg-indigo-700"
                        >
                            <span>Pendaftaran &amp; Progres</span>
                            <ArrowRight class="h-3.5 w-3.5" aria-hidden="true" />
                        </Link>
                    </div>
                </div>
            </section>

            <MbkmDisclaimerBanner compact />

            <!-- MANAGER & LECTURER ANALYTICS MODE -->
            <template v-if="mode !== 'student'">
                <!-- Dashboard Filter Bar -->
                <section class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs">
                    <search>
                        <form class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-12" @submit.prevent="applyFilters">
                            <div class="lg:col-span-3">
                                <label for="df-period" class="mb-1 block text-xs font-medium text-slate-600">Periode GASPOL</label>
                                <select id="df-period" v-model="periodId" class="block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                                    <option value="">Semua Periode</option>
                                    <option v-for="p in filterOptions.periods" :key="p.id" :value="String(p.id)">{{ p.name }}</option>
                                </select>
                            </div>
                            <div class="lg:col-span-2">
                                <label for="df-angk" class="mb-1 block text-xs font-medium text-slate-600">Angkatan</label>
                                <select id="df-angk" v-model="angkatan" class="block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                                    <option value="">Semua</option>
                                    <option v-for="a in filterOptions.angkatans" :key="a" :value="String(a)">{{ a }}</option>
                                </select>
                            </div>
                            <div class="lg:col-span-2">
                                <label for="df-kelas" class="mb-1 block text-xs font-medium text-slate-600">Kelas</label>
                                <select id="df-kelas" v-model="kelas" class="block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                                    <option value="">Semua</option>
                                    <option v-for="k in filterOptions.kelasList" :key="k" :value="k">{{ k }}</option>
                                </select>
                            </div>
                            <div v-if="canViewAdminMetrics" class="lg:col-span-2">
                                <label for="df-lec" class="mb-1 block text-xs font-medium text-slate-600">Pembimbing</label>
                                <select id="df-lec" v-model="lecturerId" class="block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                                    <option value="">Semua Dosen</option>
                                    <option v-for="l in filterOptions.lecturers" :key="l.id" :value="String(l.id)">{{ l.name }}</option>
                                </select>
                            </div>
                            <div class="lg:col-span-2">
                                <label for="df-st" class="mb-1 block text-xs font-medium text-slate-600">Status Peserta</label>
                                <select id="df-st" v-model="participantStatus" class="block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                                    <option value="">Semua Status</option>
                                    <option v-for="s in filterOptions.statuses" :key="s.value" :value="s.value">{{ s.label }}</option>
                                </select>
                            </div>
                            <div class="flex items-end gap-1.5 lg:col-span-1">
                                <button type="submit" class="inline-flex flex-1 items-center justify-center rounded-xl bg-slate-900 px-3 py-2 text-xs font-semibold text-white">OK</button>
                                <button type="button" class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-slate-300 text-slate-600" aria-label="Reset filter" @click="resetFilters">
                                    <RotateCcw class="h-4 w-4" aria-hidden="true" />
                                </button>
                            </div>
                        </form>
                    </search>
                </section>

                <!-- KPI Grid -->
                <section aria-label="Ringkasan indikator program">
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                        <StatCard title="Jumlah Pendaftar" :value="programMetrics.registrants ?? 0" :subtitle="`${programMetrics.accepted_participants ?? 0} ditetapkan diterima`" tone="indigo">
                            <template #icon><ClipboardList class="h-5 w-5" /></template>
                        </StatCard>
                        <StatCard title="Peserta Aktif &amp; Pendampingan" :value="programMetrics.active_participants ?? 0" :subtitle="`${programMetrics.mentoring_participants ?? 0} dalam pendampingan`" tone="sky">
                            <template #icon><Users class="h-5 w-5" /></template>
                        </StatCard>
                        <StatCard title="Siap Rekognisi (Internal)" :value="programMetrics.ready_for_recognition ?? 0" :subtitle="`${programMetrics.mbkm_reported ?? 0} melaporkan ke MBKM`" tone="emerald">
                            <template #icon><ClipboardCheck class="h-5 w-5" /></template>
                        </StatCard>
                        <StatCard title="Karya Ilmiah &amp; Logbook" :value="programMetrics.total_publications ?? 0" :subtitle="`${programMetrics.total_supervision_logs ?? 0} catatan bimbingan tercatat`" tone="violet">
                            <template #icon><BookOpenCheck class="h-5 w-5" /></template>
                        </StatCard>
                    </div>
                </section>

                <!-- Charts Grid -->
                <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
                    <section class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs lg:col-span-6">
                        <h3 class="text-base font-semibold text-slate-900">Distribusi Artikel per Status Publikasi</h3>
                        <p class="mb-4 text-xs text-slate-500">Agregasi langsung 13 status publikasi dari MySQL</p>
                        <apexchart type="bar" height="330" :options="pubChartOptions" :series="pubSeries" />
                    </section>

                    <section class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs lg:col-span-6">
                        <h3 class="text-base font-semibold text-slate-900">Tren Progres Peserta Antar Periode</h3>
                        <p class="mb-4 text-xs text-slate-500">Perbandingan pendaftar, peserta, siap rekognisi, dan lapor MBKM</p>
                        <apexchart type="bar" height="330" :options="trendChartOptions" :series="trendSeries" />
                    </section>
                </div>

                <!-- Supervisor Recap + Audit / Announcements -->
                <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
                    <section class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs lg:col-span-7">
                        <h3 class="text-base font-semibold text-slate-900">Rekap Beban &amp; Aktivitas per Dosen Pembimbing</h3>
                        <p class="mb-4 text-xs text-slate-500">Jumlah mahasiswa bimbingan aktif vs catatan logbook bimbingan</p>
                        <apexchart type="bar" height="270" :options="supChartOptions" :series="supSeries" />
                    </section>

                    <section v-if="canViewAuditLogs" class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs lg:col-span-5">
                        <div class="mb-4 flex items-center justify-between">
                            <div>
                                <h3 class="text-base font-semibold text-slate-900">Aktivitas Audit Terbaru</h3>
                                <p class="text-xs text-slate-500">{{ stats.audit_logs_today }} aktivitas hari ini</p>
                            </div>
                            <Link :href="route('admin.audit-logs.index')" class="text-xs font-semibold text-indigo-600 hover:text-indigo-700">Semua Log</Link>
                        </div>
                        <ul class="divide-y divide-slate-100">
                            <li v-for="log in recentAuditLogs" :key="log.id" class="py-2.5 first:pt-0 last:pb-0">
                                <div class="flex items-center justify-between gap-2">
                                    <p class="text-xs font-semibold text-slate-800">{{ log.actor_name }}</p>
                                    <span class="rounded bg-slate-100 px-1.5 py-0.5 font-mono text-[10px] text-slate-600">{{ log.action }}</span>
                                </div>
                                <p class="mt-0.5 text-xs text-slate-600">{{ log.description }}</p>
                                <p class="mt-0.5 text-[11px] text-slate-400">{{ formatDateTime(log.created_at) }}</p>
                            </li>
                        </ul>
                    </section>
                </div>
            </template>

            <!-- STUDENT PERSONAL DASHBOARD MODE -->
            <template v-else-if="studentSummary">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <StatCard title="Status Kepesertaan" :value="studentSummary.participant_status_label" :subtitle="studentSummary.active_period || 'Belum terdaftar periode aktif'" tone="indigo">
                        <template #icon><CheckCircle2 class="h-5 w-5" /></template>
                    </StatCard>
                    <StatCard title="Catatan Bimbingan" :value="studentSummary.logs_count" :subtitle="studentSummary.supervisors.length ? studentSummary.supervisors.join(', ') : 'Menunggu penetapan pembimbing'" tone="sky">
                        <template #icon><NotebookPen class="h-5 w-5" /></template>
                    </StatCard>
                    <StatCard title="Karya Ilmiah Tercatat" :value="studentSummary.publications_count" subtitle="Target publikasi GASPOL" tone="emerald">
                        <template #icon><BookOpenCheck class="h-5 w-5" /></template>
                    </StatCard>
                    <StatCard title="Kesiapan Rekognisi" :value="studentSummary.readiness_label" subtitle="Status pemeriksaan internal" tone="violet">
                        <template #icon><Send class="h-5 w-5" /></template>
                    </StatCard>
                </div>
            </template>

            <!-- Announcements Widget (All Roles) -->
            <section v-if="announcements.length > 0" class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs">
                <div class="mb-4 flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <Megaphone class="h-4 w-4 text-indigo-600" aria-hidden="true" />
                        <h3 class="text-base font-semibold text-slate-900">Pengumuman Program Terbaru</h3>
                    </div>
                    <Link :href="route('announcements.index')" class="text-xs font-semibold text-indigo-600 hover:text-indigo-700">Lihat Semua</Link>
                </div>
                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                    <article v-for="ann in announcements" :key="ann.id" class="rounded-xl border border-slate-100 bg-slate-50/70 p-4">
                        <p class="text-sm font-bold text-slate-900">{{ ann.title }}</p>
                        <p class="mt-1 line-clamp-3 text-xs text-slate-600">{{ ann.content }}</p>
                        <p class="mt-2 text-[11px] text-slate-400">{{ formatDateTime(ann.published_at) }}</p>
                    </article>
                </div>
            </section>
        </div>
    </AppLayout>
</template>
