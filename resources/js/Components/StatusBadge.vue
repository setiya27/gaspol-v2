<script setup>
import { computed } from 'vue';

const props = defineProps({
    label: {
        type: String,
        required: true,
    },
    color: {
        type: String,
        default: 'slate',
    },
    dot: {
        type: Boolean,
        default: true,
    },
});

const colorClasses = computed(() => {
    const map = {
        slate: 'bg-slate-100 text-slate-700 ring-slate-600/20',
        indigo: 'bg-indigo-50 text-indigo-700 ring-indigo-600/20',
        violet: 'bg-violet-50 text-violet-700 ring-violet-600/20',
        sky: 'bg-sky-50 text-sky-700 ring-sky-600/20',
        emerald: 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
        amber: 'bg-amber-50 text-amber-800 ring-amber-600/20',
        rose: 'bg-rose-50 text-rose-700 ring-rose-600/20',
    };

    return map[props.color] ?? map.slate;
});

const dotClasses = computed(() => {
    const map = {
        slate: 'bg-slate-500',
        indigo: 'bg-indigo-600',
        violet: 'bg-violet-600',
        sky: 'bg-sky-500',
        emerald: 'bg-emerald-500',
        amber: 'bg-amber-500',
        rose: 'bg-rose-500',
    };

    return map[props.color] ?? map.slate;
});
</script>

<template>
    <span
        class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset"
        :class="colorClasses"
    >
        <span
            v-if="dot"
            class="h-1.5 w-1.5 shrink-0 rounded-full"
            :class="dotClasses"
            aria-hidden="true"
        />
        <span>{{ label }}</span>
    </span>
</template>
