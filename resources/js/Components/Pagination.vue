<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({
    links: {
        type: Array,
        required: true,
    },
    from: {
        type: Number,
        default: null,
    },
    to: {
        type: Number,
        default: null,
    },
    total: {
        type: Number,
        default: 0,
    },
});
</script>

<template>
    <div
        v-if="links && links.length > 3"
        class="flex flex-col items-center justify-between gap-3 border-t border-slate-200 px-4 py-3.5 sm:flex-row sm:px-6"
    >
        <p class="text-xs text-slate-500 sm:text-sm">
            Menampilkan
            <span class="font-semibold text-slate-700">{{ from ?? 0 }}</span>
            sampai
            <span class="font-semibold text-slate-700">{{ to ?? 0 }}</span>
            dari
            <span class="font-semibold text-slate-700">{{ total }}</span>
            data
        </p>

        <nav aria-label="Navigasi halaman" class="flex flex-wrap items-center gap-1">
            <template v-for="(link, index) in links" :key="index">
                <span
                    v-if="!link.url"
                    class="inline-flex min-h-9 min-w-9 items-center justify-center rounded-lg border border-slate-200 bg-slate-50 px-3 text-xs font-medium text-slate-400"
                    v-html="link.label"
                />
                <Link
                    v-else
                    :href="link.url"
                    preserve-scroll
                    class="inline-flex min-h-9 min-w-9 items-center justify-center rounded-lg border px-3 text-xs font-medium transition"
                    :class="
                        link.active
                            ? 'border-indigo-600 bg-indigo-600 text-white shadow-xs'
                            : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50'
                    "
                    :aria-current="link.active ? 'page' : undefined"
                    v-html="link.label"
                />
            </template>
        </nav>
    </div>
</template>
