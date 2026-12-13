<script setup>
import { computed } from 'vue';

const props = defineProps({
    title: {
        type: String,
        required: true,
    },
    value: {
        type: [String, Number],
        required: true,
    },
    subtitle: {
        type: String,
        default: '',
    },
    tone: {
        type: String,
        default: 'indigo',
    },
});

const toneClasses = computed(() => {
    const map = {
        indigo: 'bg-indigo-50 text-indigo-700 ring-indigo-100',
        emerald: 'bg-emerald-50 text-emerald-700 ring-emerald-100',
        amber: 'bg-amber-50 text-amber-700 ring-amber-100',
        rose: 'bg-rose-50 text-rose-700 ring-rose-100',
        sky: 'bg-sky-50 text-sky-700 ring-sky-100',
        violet: 'bg-violet-50 text-violet-700 ring-violet-100',
    };

    return map[props.tone] ?? map.indigo;
});
</script>

<template>
    <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs transition hover:border-slate-300">
        <div class="flex items-start justify-between gap-4">
            <div class="min-w-0">
                <p class="text-sm font-medium text-slate-500">{{ title }}</p>
                <p class="mt-2 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">
                    {{ value }}
                </p>
                <p v-if="subtitle" class="mt-1.5 text-xs text-slate-500">
                    {{ subtitle }}
                </p>
            </div>
            <div
                v-if="$slots.icon"
                class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl ring-1"
                :class="toneClasses"
                aria-hidden="true"
            >
                <slot name="icon" />
            </div>
        </div>
    </div>
</template>
