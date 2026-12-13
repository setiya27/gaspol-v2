<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import {
    Bell,
    BookOpenCheck,
    CalendarClock,
    CalendarRange,
    ClipboardCheck,
    ClipboardList,
    ExternalLink,
    FileSpreadsheet,
    GraduationCap,
    IdCard,
    LayoutDashboard,
    LogOut,
    Megaphone,
    Menu,
    NotebookPen,
    ScrollText,
    Shield,
    UserCheck,
    UserCircle2,
    UserCog,
    Users,
    X,
} from 'lucide-vue-next';
import StatusBadge from '@/Components/StatusBadge.vue';
import { useAuth } from '@/Composables/useAuth';
import { confirmAction, toast } from '@/utils/swal';

defineProps({
    title: {
        type: String,
        default: 'Dashboard',
    },
});

const page = usePage();
const { user, can, hasRole, appConfig } = useAuth();

const drawerRef = ref(null);
const drawerOpen = ref(false);

const openDrawer = () => {
    const el = drawerRef.value;
    if (!el || el.open) return;
    drawerOpen.value = true;
    el.showModal();
};

const closeDrawer = () => {
    const el = drawerRef.value;
    drawerOpen.value = false;
    if (el?.open) {
        el.close();
    }
};

const handleDrawerBackdropClick = (event) => {
    if (event.target === drawerRef.value) {
        closeDrawer();
    }
};

const handleDrawerClose = () => {
    drawerOpen.value = false;
};

onBeforeUnmount(() => {
    if (drawerRef.value?.open) {
        drawerRef.value.close();
    }
});

watch(
    () => page.props.flash,
    (flash) => {
        if (!flash) return;
        if (flash.success) toast.fire({ icon: 'success', title: flash.success });
        if (flash.error) toast.fire({ icon: 'error', title: flash.error });
        if (flash.warning) toast.fire({ icon: 'warning', title: flash.warning });
        if (flash.info) toast.fire({ icon: 'info', title: flash.info });
    },
    { deep: true, immediate: true },
);

const isActive = (routeName) => {
    try {
        return route().current(routeName);
    } catch {
        return false;
    }
};

const primaryNavigation = computed(() =>
    [
        {
            name: 'Dashboard',
            href: route('dashboard'),
            active: isActive('dashboard'),
            icon: LayoutDashboard,
            visible: true,
        },
        {
            name: 'Pengumuman',
            href: route('announcements.index'),
            active: isActive('announcements.*'),
            icon: Megaphone,
            visible: can('announcements.view'),
        },
        {
            name: 'Profil Akademik',
            href: route('student.profile.edit'),
            active: isActive('student.profile.*'),
            icon: IdCard,
            visible: hasRole('mahasiswa'),
        },
        {
            name: 'Profil Akun',
            href: route('profile.edit'),
            active: isActive('profile.*'),
            icon: UserCircle2,
            visible: true,
        },
    ].filter((item) => item.visible),
);

const programNavigation = computed(() =>
    [
        {
            name: 'Periode GASPOL',
            href: route('periods.index'),
            active: isActive('periods.*'),
            icon: CalendarRange,
            visible: can('periods.view'),
        },
        {
            name: 'Pendaftaran Internal',
            href: route('registrations.index'),
            active: isActive('registrations.*'),
            icon: ClipboardList,
            visible: can('registrations.view'),
        },
        {
            name: hasRole('dosen_pembimbing') ? 'Mahasiswa Bimbingan' : 'Peserta GASPOL',
            href: route('participants.index'),
            active: isActive('participants.*'),
            icon: UserCheck,
            visible: can('participants.view'),
        },
        {
            name: 'Dosen Pembimbing',
            href: route('lecturers.index'),
            active: isActive('lecturers.*'),
            icon: UserCog,
            visible: can('lecturers.view'),
        },
        {
            name: 'Jadwal Konsultasi',
            href: route('consultations.index'),
            active: isActive('consultations.*'),
            icon: CalendarClock,
            visible: can('consultations.view'),
        },
        {
            name: 'Logbook Bimbingan',
            href: route('supervision-logs.index'),
            active: isActive('supervision-logs.*'),
            icon: NotebookPen,
            visible: can('supervision_logs.view'),
        },
        {
            name: 'Monitoring Publikasi',
            href: route('publications.index'),
            active: isActive('publications.*'),
            icon: BookOpenCheck,
            visible: can('publications.view'),
        },
        {
            name: 'Kesiapan Rekognisi',
            href: route('readiness.index'),
            active: isActive('readiness.*'),
            icon: ClipboardCheck,
            visible: can('readiness.view'),
        },
        {
            name: 'Laporan & Ekspor',
            href: route('reports.index'),
            active: isActive('reports.*'),
            icon: FileSpreadsheet,
            visible: can('reports.view'),
        },
    ].filter((item) => item.visible),
);

const adminNavigation = computed(() =>
    [
        {
            name: 'Manajemen Pengguna',
            href: route('admin.users.index'),
            active: isActive('admin.users.*'),
            icon: Users,
            visible: can('users.manage'),
        },
        {
            name: 'Peran & Hak Akses',
            href: route('admin.roles.index'),
            active: isActive('admin.roles.*'),
            icon: Shield,
            visible: can('roles.view'),
        },
        {
            name: 'Audit Trail',
            href: route('admin.audit-logs.index'),
            active: isActive('admin.audit-logs.*'),
            icon: ScrollText,
            visible: can('audit_logs.view'),
        },
        {
            name: 'Master Status Publikasi',
            href: route('admin.publication-statuses.index'),
            active: isActive('admin.publication-statuses.*'),
            icon: BookOpenCheck,
            visible: can('periods.manage'),
        },
        {
            name: 'Template Checklist',
            href: route('admin.readiness-templates.index'),
            active: isActive('admin.readiness-templates.*'),
            icon: ClipboardCheck,
            visible: can('readiness.templates.manage'),
        },
    ].filter((item) => item.visible),
);

const upcomingModules = computed(() => []);

const handleLogout = async () => {
    const confirmed = await confirmAction({
        title: 'Keluar dari Sistem?',
        text: 'Sesi Anda di Sistem Informasi GASPOL akan diakhiri.',
        confirmButtonText: 'Ya, Keluar',
        cancelButtonText: 'Batal',
        icon: 'question',
    });

    if (confirmed) {
        closeDrawer();
        router.post(route('logout'));
    }
};
</script>

<template>
    <div class="min-h-screen bg-slate-50">
        <!-- Desktop Fixed Sidebar -->
        <aside
            aria-label="Navigasi sidebar utama"
            class="fixed inset-y-0 left-0 z-30 hidden w-72 flex-col border-r border-slate-200/80 bg-slate-900 text-slate-200 lg:flex"
        >
            <div class="flex h-16 items-center gap-3 border-b border-slate-800 px-6">
                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-indigo-500 text-white shadow-sm">
                    <GraduationCap class="h-5 w-5" aria-hidden="true" />
                </div>
                <div class="min-w-0">
                    <p class="truncate text-sm font-bold tracking-wide text-white">GASPOL UNIMMA</p>
                    <p class="truncate text-[11px] text-slate-400">Teknik Informatika S1</p>
                </div>
            </div>

            <nav class="flex-1 space-y-6 overflow-y-auto px-4 py-5" aria-label="Menu aplikasi">
                <div>
                    <p class="px-3 text-[11px] font-semibold tracking-wider text-slate-400 uppercase">Menu Utama</p>
                    <ul class="mt-2 space-y-1">
                        <li v-for="item in primaryNavigation" :key="item.name">
                            <Link
                                :href="item.href"
                                class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition"
                                :class="
                                    item.active
                                        ? 'bg-indigo-600 text-white shadow-xs'
                                        : 'text-slate-300 hover:bg-slate-800 hover:text-white'
                                "
                                :aria-current="item.active ? 'page' : undefined"
                            >
                                <component :is="item.icon" class="h-4 w-4 shrink-0" aria-hidden="true" />
                                <span>{{ item.name }}</span>
                            </Link>
                        </li>
                    </ul>
                </div>

                <div v-if="programNavigation.length > 0">
                    <p class="px-3 text-[11px] font-semibold tracking-wider text-slate-400 uppercase">Program GASPOL</p>
                    <ul class="mt-2 space-y-1">
                        <li v-for="item in programNavigation" :key="item.name">
                            <Link
                                :href="item.href"
                                class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition"
                                :class="
                                    item.active
                                        ? 'bg-indigo-600 text-white shadow-xs'
                                        : 'text-slate-300 hover:bg-slate-800 hover:text-white'
                                "
                                :aria-current="item.active ? 'page' : undefined"
                            >
                                <component :is="item.icon" class="h-4 w-4 shrink-0" aria-hidden="true" />
                                <span>{{ item.name }}</span>
                            </Link>
                        </li>
                    </ul>
                </div>

                <div v-if="adminNavigation.length > 0">
                    <p class="px-3 text-[11px] font-semibold tracking-wider text-slate-400 uppercase">Administrasi &amp; Keamanan</p>
                    <ul class="mt-2 space-y-1">
                        <li v-for="item in adminNavigation" :key="item.name">
                            <Link
                                :href="item.href"
                                class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition"
                                :class="
                                    item.active
                                        ? 'bg-indigo-600 text-white shadow-xs'
                                        : 'text-slate-300 hover:bg-slate-800 hover:text-white'
                                "
                                :aria-current="item.active ? 'page' : undefined"
                            >
                                <component :is="item.icon" class="h-4 w-4 shrink-0" aria-hidden="true" />
                                <span>{{ item.name }}</span>
                            </Link>
                        </li>
                    </ul>
                </div>

                <div v-if="upcomingModules.length > 0">
                    <p class="px-3 text-[11px] font-semibold tracking-wider text-slate-500 uppercase">Tahap Berikutnya</p>
                    <ul class="mt-2 space-y-1">
                        <li
                            v-for="item in upcomingModules"
                            :key="item.name"
                            class="flex items-center justify-between gap-2 rounded-xl px-3 py-2 text-xs text-slate-500"
                        >
                            <span class="flex items-center gap-3 truncate">
                                <component :is="item.icon" class="h-4 w-4 shrink-0 opacity-60" aria-hidden="true" />
                                <span class="truncate">{{ item.name }}</span>
                            </span>
                            <span class="shrink-0 rounded-md bg-slate-800 px-1.5 py-0.5 text-[10px] font-medium text-slate-400">
                                {{ item.phase }}
                            </span>
                        </li>
                    </ul>
                </div>
            </nav>

            <div class="space-y-2 border-t border-slate-800 p-4">
                <a
                    :href="appConfig.mbkm_url || 'https://mbkm.unimma.ac.id/'"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="flex items-center justify-between rounded-xl bg-slate-800/80 px-3 py-2.5 text-xs font-medium text-indigo-300 transition hover:bg-slate-800 hover:text-indigo-200"
                >
                    <span>Portal MBKM UNIMMA</span>
                    <ExternalLink class="h-3.5 w-3.5" aria-hidden="true" />
                </a>

                <button
                    type="button"
                    class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium text-slate-300 transition hover:bg-rose-500/15 hover:text-rose-300"
                    @click="handleLogout"
                >
                    <LogOut class="h-4 w-4 shrink-0" aria-hidden="true" />
                    <span>Keluar</span>
                </button>
            </div>
        </aside>

        <!-- Native <dialog> Mobile Drawer -->
        <dialog
            ref="drawerRef"
            id="mobile-nav-drawer"
            class="gaspol-drawer lg:hidden"
            aria-label="Navigasi utama mobile"
            @click="handleDrawerBackdropClick"
            @close="handleDrawerClose"
        >
            <div class="flex h-dvh w-72 max-w-[82vw] flex-col bg-slate-900 text-slate-200 shadow-2xl">
                <div class="flex h-16 items-center justify-between border-b border-slate-800 px-5">
                    <div class="flex items-center gap-2.5">
                        <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-indigo-500 text-white">
                            <GraduationCap class="h-4 w-4" aria-hidden="true" />
                        </div>
                        <span class="text-sm font-bold text-white">GASPOL UNIMMA</span>
                    </div>
                    <button
                        type="button"
                        autofocus
                        class="inline-flex h-10 w-10 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-800 hover:text-white"
                        aria-label="Tutup menu navigasi"
                        @click="closeDrawer"
                    >
                        <X class="h-5 w-5" aria-hidden="true" />
                    </button>
                </div>

                <nav class="flex-1 space-y-5 overflow-y-auto px-4 py-5" aria-label="Menu mobile">
                    <div>
                        <p class="px-3 text-[11px] font-semibold tracking-wider text-slate-400 uppercase">Menu Utama</p>
                        <ul class="mt-2 space-y-1">
                            <li v-for="item in primaryNavigation" :key="item.name">
                                <Link
                                    :href="item.href"
                                    class="flex items-center gap-3 rounded-xl px-3 py-3 text-sm font-medium transition"
                                    :class="item.active ? 'bg-indigo-600 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white'"
                                    @click="closeDrawer"
                                >
                                    <component :is="item.icon" class="h-4 w-4 shrink-0" aria-hidden="true" />
                                    <span>{{ item.name }}</span>
                                </Link>
                            </li>
                        </ul>
                    </div>

                    <div v-if="programNavigation.length > 0">
                        <p class="px-3 text-[11px] font-semibold tracking-wider text-slate-400 uppercase">Program GASPOL</p>
                        <ul class="mt-2 space-y-1">
                            <li v-for="item in programNavigation" :key="item.name">
                                <Link
                                    :href="item.href"
                                    class="flex items-center gap-3 rounded-xl px-3 py-3 text-sm font-medium transition"
                                    :class="item.active ? 'bg-indigo-600 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white'"
                                    @click="closeDrawer"
                                >
                                    <component :is="item.icon" class="h-4 w-4 shrink-0" aria-hidden="true" />
                                    <span>{{ item.name }}</span>
                                </Link>
                            </li>
                        </ul>
                    </div>

                    <div v-if="adminNavigation.length > 0">
                        <p class="px-3 text-[11px] font-semibold tracking-wider text-slate-400 uppercase">Administrasi</p>
                        <ul class="mt-2 space-y-1">
                            <li v-for="item in adminNavigation" :key="item.name">
                                <Link
                                    :href="item.href"
                                    class="flex items-center gap-3 rounded-xl px-3 py-3 text-sm font-medium transition"
                                    :class="item.active ? 'bg-indigo-600 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white'"
                                    @click="closeDrawer"
                                >
                                    <component :is="item.icon" class="h-4 w-4 shrink-0" aria-hidden="true" />
                                    <span>{{ item.name }}</span>
                                </Link>
                            </li>
                        </ul>
                    </div>
                </nav>

                <div class="space-y-2 border-t border-slate-800 p-4">
                    <a
                        :href="appConfig.mbkm_url || 'https://mbkm.unimma.ac.id/'"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="flex items-center justify-between rounded-xl bg-slate-800 px-3 py-3 text-xs font-medium text-indigo-300"
                    >
                        <span>Portal MBKM UNIMMA</span>
                        <ExternalLink class="h-3.5 w-3.5" aria-hidden="true" />
                    </a>
                    <button
                        type="button"
                        class="flex w-full items-center gap-3 rounded-xl px-3 py-3 text-sm font-medium text-rose-300 hover:bg-rose-500/15"
                        @click="handleLogout"
                    >
                        <LogOut class="h-4 w-4 shrink-0" aria-hidden="true" />
                        <span>Keluar</span>
                    </button>
                </div>
            </div>
        </dialog>

        <!-- Main Content -->
        <div class="flex min-h-screen flex-col lg:pl-72">
            <header class="sticky top-0 z-20 flex h-16 items-center justify-between gap-4 border-b border-slate-200/80 bg-white/90 px-4 backdrop-blur-md sm:px-6 lg:px-8">
                <div class="flex min-w-0 items-center gap-3">
                    <button
                        type="button"
                        class="inline-flex h-10 w-10 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-700 hover:bg-slate-50 lg:hidden"
                        aria-label="Buka menu navigasi"
                        aria-controls="mobile-nav-drawer"
                        :aria-expanded="drawerOpen"
                        @click="openDrawer"
                    >
                        <Menu class="h-5 w-5" aria-hidden="true" />
                    </button>
                    <h1 class="truncate text-base font-semibold text-slate-900 sm:text-lg">{{ title }}</h1>
                </div>

                <div v-if="user" class="flex items-center gap-3">
                    <Link
                        :href="route('notifications.index')"
                        class="relative inline-flex h-10 w-10 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-600 transition hover:border-indigo-200 hover:bg-indigo-50 hover:text-indigo-700"
                        aria-label="Pusat notifikasi"
                    >
                        <Bell class="h-4 w-4" aria-hidden="true" />
                        <span
                            v-if="user.unread_notifications_count > 0"
                            class="absolute -right-1 -top-1 inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-rose-600 px-1 text-[10px] font-bold text-white"
                        >
                            {{ user.unread_notifications_count > 99 ? '99+' : user.unread_notifications_count }}
                        </span>
                    </Link>

                    <StatusBadge
                        class="hidden sm:inline-flex"
                        :label="user.primary_role_label"
                        :color="user.primary_role_color"
                    />
                    <Link
                        :href="route('profile.edit')"
                        class="flex items-center gap-2.5 rounded-xl border border-slate-200/80 bg-slate-50/70 px-2.5 py-1.5 transition hover:border-indigo-200 hover:bg-indigo-50/40"
                    >
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-indigo-600 text-xs font-bold text-white">
                            {{ user.name.slice(0, 2).toUpperCase() }}
                        </span>
                        <div class="hidden text-left md:block">
                            <p class="max-w-40 truncate text-xs font-semibold text-slate-800">{{ user.name }}</p>
                            <p class="max-w-40 truncate text-[11px] text-slate-500">{{ user.email }}</p>
                        </div>
                    </Link>
                </div>
            </header>

            <main class="mx-auto w-full max-w-7xl flex-1 px-4 py-6 sm:px-6 lg:px-8">
                <slot />
            </main>

            <footer class="border-t border-slate-200/80 bg-white px-4 py-4 text-xs text-slate-500 sm:px-6 lg:px-8">
                <div class="mx-auto flex max-w-7xl flex-col items-center justify-between gap-2 sm:flex-row">
                    <p>Sistem Informasi GASPOL — {{ appConfig.study_program || 'Teknik Informatika S1' }}, {{ appConfig.institution || 'UNIMMA' }}</p>
                    <p class="font-mono text-[11px] text-slate-400">Acuan: {{ appConfig.policy_reference || 'Form/Unimma/STD/04.01-03.01' }}</p>
                </div>
            </footer>
        </div>
    </div>
</template>
