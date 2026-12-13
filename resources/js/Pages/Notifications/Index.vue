<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import { Bell, CheckCheck, CheckCircle2, ExternalLink } from 'lucide-vue-next';
import AppLayout from '@/Layouts/AppLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import { useAuth } from '@/Composables/useAuth';

defineProps({
    notifications: { type: Object, required: true },
    unreadCount: { type: Number, default: 0 },
});

const { formatDateTime } = useAuth();

const markAsRead = (id) => {
    router.patch(route('notifications.read', id), {}, { preserveScroll: true });
};

const markAllAsRead = () => {
    router.patch(route('notifications.read-all'), {}, { preserveScroll: true });
};
</script>

<template>
    <Head title="Notifikasi" />

    <AppLayout title="Pusat Notifikasi">
        <div class="mx-auto max-w-4xl space-y-6">
            <section class="rounded-2xl border border-slate-200/80 bg-white shadow-xs">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200/80 p-5">
                    <div class="flex items-center gap-3">
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600">
                            <Bell class="h-5 w-5" aria-hidden="true" />
                        </div>
                        <div>
                            <h2 class="text-base font-semibold text-slate-900">Aktivitas &amp; Pengingat</h2>
                            <p class="text-xs text-slate-500">{{ unreadCount }} notifikasi belum dibaca</p>
                        </div>
                    </div>

                    <button
                        v-if="unreadCount > 0"
                        type="button"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-indigo-200 bg-indigo-50 px-3.5 py-2 text-xs font-semibold text-indigo-700 hover:bg-indigo-100"
                        @click="markAllAsRead"
                    >
                        <CheckCheck class="h-4 w-4" aria-hidden="true" />
                        <span>Tandai Semua Dibaca</span>
                    </button>
                </div>

                <div v-if="notifications.data.length === 0" class="p-12 text-center text-sm text-slate-500">
                    Belum ada notifikasi aktivitas untuk akun Anda.
                </div>

                <ul v-else class="divide-y divide-slate-100">
                    <li
                        v-for="item in notifications.data"
                        :key="item.id"
                        class="flex flex-col gap-3 p-5 sm:flex-row sm:items-start sm:justify-between"
                        :class="item.read_at ? 'bg-white' : 'bg-indigo-50/40'"
                    >
                        <div class="min-w-0">
                            <div class="flex items-center gap-2">
                                <span v-if="!item.read_at" class="h-2 w-2 shrink-0 rounded-full bg-indigo-600" aria-hidden="true" />
                                <p class="text-sm font-semibold text-slate-900">{{ item.title }}</p>
                            </div>
                            <p class="mt-1 text-xs leading-relaxed text-slate-600">{{ item.message }}</p>
                            <p class="mt-1.5 text-[11px] text-slate-400">{{ formatDateTime(item.created_at) }}</p>
                        </div>

                        <div class="flex shrink-0 items-center gap-2">
                            <Link
                                v-if="item.action_url"
                                :href="item.action_url"
                                class="inline-flex items-center gap-1 rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                            >
                                <span>Buka</span>
                                <ExternalLink class="h-3 w-3" aria-hidden="true" />
                            </Link>
                            <button
                                v-if="!item.read_at"
                                type="button"
                                class="inline-flex items-center gap-1 rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-indigo-700"
                                @click="markAsRead(item.id)"
                            >
                                <CheckCircle2 class="h-3.5 w-3.5" aria-hidden="true" />
                                <span>Tandai Dibaca</span>
                            </button>
                        </div>
                    </li>
                </ul>

                <Pagination :links="notifications.links" :from="notifications.from" :to="notifications.to" :total="notifications.total" />
            </section>
        </div>
    </AppLayout>
</template>
