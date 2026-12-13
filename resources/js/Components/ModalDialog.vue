<script setup>
import { onBeforeUnmount, ref, useId, watch } from 'vue';
import { X } from 'lucide-vue-next';

const props = defineProps({
    open: {
        type: Boolean,
        default: false,
    },
    title: {
        type: String,
        required: true,
    },
    subtitle: {
        type: String,
        default: '',
    },
    maxWidth: {
        type: String,
        default: 'max-w-xl',
    },
    closeOnBackdrop: {
        type: Boolean,
        default: true,
    },
});

const emit = defineEmits(['close']);
const dialogRef = ref(null);
const titleId = useId();
let pointerStartedOutside = false;

const isOutsideRect = (event, el) => {
    const rect = el.getBoundingClientRect();
    return (
        event.clientX < rect.left ||
        event.clientX > rect.right ||
        event.clientY < rect.top ||
        event.clientY > rect.bottom
    );
};

const handlePointerDown = (event) => {
    if (!props.closeOnBackdrop || !dialogRef.value) return;
    pointerStartedOutside = isOutsideRect(event, dialogRef.value);
};

const handlePointerUp = (event) => {
    if (!props.closeOnBackdrop || !dialogRef.value) return;
    if (pointerStartedOutside && isOutsideRect(event, dialogRef.value)) {
        emit('close');
    }
    pointerStartedOutside = false;
};

const handleClose = () => {
    if (dialogRef.value) {
        dialogRef.value.returnValue = '';
    }
    if (props.open) {
        emit('close');
    }
};

watch(
    () => props.open,
    (isOpen) => {
        const el = dialogRef.value;
        if (!el) return;

        if (isOpen && !el.open) {
            el.showModal();
        } else if (!isOpen && el.open) {
            el.close();
        }
    },
    { flush: 'post' },
);

onBeforeUnmount(() => {
    if (dialogRef.value?.open) {
        dialogRef.value.close();
    }
});
</script>

<template>
    <dialog
        ref="dialogRef"
        :aria-labelledby="titleId"
        :closedby="closeOnBackdrop ? 'any' : 'closerequest'"
        class="m-auto w-[calc(100%-2rem)] rounded-2xl border border-slate-200 bg-white p-0 text-slate-800 shadow-2xl"
        :class="maxWidth"
        @close="handleClose"
        @pointerdown="handlePointerDown"
        @pointerup="handlePointerUp"
    >
        <div class="flex items-start justify-between gap-4 border-b border-slate-100 px-6 py-4">
            <div>
                <h1 :id="titleId" class="text-lg font-semibold text-slate-900">
                    {{ title }}
                </h1>
                <p v-if="subtitle" class="mt-0.5 text-sm text-slate-500">
                    {{ subtitle }}
                </p>
            </div>
            <button
                type="button"
                class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700"
                aria-label="Tutup dialog"
                @click="emit('close')"
            >
                <X class="h-5 w-5" aria-hidden="true" />
            </button>
        </div>

        <div class="max-h-[75vh] overflow-y-auto px-6 py-5">
            <slot />
        </div>

        <div
            v-if="$slots.footer"
            class="flex flex-wrap items-center justify-end gap-2 border-t border-slate-100 bg-slate-50/70 px-6 py-3.5"
        >
            <slot name="footer" />
        </div>
    </dialog>
</template>
