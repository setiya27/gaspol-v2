<script setup>
import { Head } from '@inertiajs/vue3';
import { Shield, Users } from 'lucide-vue-next';
import AppLayout from '@/Layouts/AppLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';

defineProps({
    roles: {
        type: Array,
        required: true,
    },
});
</script>

<template>
    <Head title="Peran & Hak Akses" />

    <AppLayout title="Peran & Hak Akses (RBAC)">
        <div class="space-y-6">
            <section class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs">
                <div class="flex items-start gap-3">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600">
                        <Shield class="h-5 w-5" aria-hidden="true" />
                    </div>
                    <div>
                        <h2 class="text-base font-semibold text-slate-900">
                            Matriks Role-Based Access Control (RBAC) GASPOL
                        </h2>
                        <p class="mt-1 text-sm text-slate-500">
                            Konfigurasi 6 peran resmi sesuai PRD Sistem Informasi GASPOL. Hak akses diterapkan pada sisi server melalui Spatie Permission &amp; Laravel Policies.
                        </p>
                    </div>
                </div>
            </section>

            <div class="grid grid-cols-1 gap-5 md:grid-cols-2 xl:grid-cols-3">
                <article
                    v-for="role in roles"
                    :key="role.name"
                    class="flex flex-col rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs"
                >
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <StatusBadge :label="role.label" :color="role.badge_color" />
                            <p class="mt-2 font-mono text-xs text-slate-400">{{ role.name }}</p>
                        </div>
                        <span class="inline-flex items-center gap-1.5 rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700">
                            <Users class="h-3.5 w-3.5" aria-hidden="true" />
                            <span>{{ role.users_count }} akun</span>
                        </span>
                    </div>

                    <p class="mt-3 text-xs leading-relaxed text-slate-600">
                        {{ role.description }}
                    </p>

                    <div class="mt-4 flex-1 border-t border-slate-100 pt-4">
                        <p class="mb-2 text-[11px] font-semibold tracking-wide text-slate-500 uppercase">
                            Hak Akses ({{ role.permissions.length }})
                        </p>
                        <div class="flex flex-wrap gap-1.5">
                            <span
                                v-for="perm in role.permissions"
                                :key="perm"
                                class="rounded-md bg-slate-100 px-2 py-0.5 font-mono text-[11px] text-slate-700"
                            >
                                {{ perm }}
                            </span>
                        </div>
                    </div>
                </article>
            </div>
        </div>
    </AppLayout>
</template>
