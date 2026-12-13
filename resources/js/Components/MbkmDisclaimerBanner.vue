<script setup>
import { ExternalLink, Info } from 'lucide-vue-next';
import { useAuth } from '@/Composables/useAuth';

defineProps({
    compact: {
        type: Boolean,
        default: false,
    },
});

const { appConfig } = useAuth();
</script>

<template>
    <div
        class="rounded-2xl border border-indigo-200/80 bg-indigo-50/70 text-indigo-950"
        :class="compact ? 'p-3.5' : 'p-4 sm:p-5'"
        role="note"
        aria-label="Informasi batas kewenangan GASPOL dan MBKM UNIMMA"
    >
        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div class="flex items-start gap-3">
                <div class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-indigo-100 text-indigo-700">
                    <Info class="h-4 w-4" aria-hidden="true" />
                </div>
                <div class="text-xs leading-relaxed sm:text-sm">
                    <p class="font-semibold text-indigo-950">
                        Batas Ruang Lingkup Sistem Internal GASPOL
                    </p>
                    <p class="mt-0.5 text-indigo-900/85">
                        GASPOL mengelola persiapan, pendampingan, monitoring publikasi, dan pemeriksaan kesiapan internal Program Studi.
                        Pengajuan formal rekognisi/penyetaraan, verifikasi Universitas, dan penerbitan SK tetap dilakukan melalui
                        <strong>Sistem MBKM UNIMMA</strong> sesuai pedoman
                        <span class="font-mono text-xs font-medium">{{ appConfig.policy_reference }}</span>.
                    </p>
                </div>
            </div>

            <a
                :href="appConfig.mbkm_url || 'https://mbkm.unimma.ac.id/'"
                target="_blank"
                rel="noopener noreferrer"
                class="inline-flex shrink-0 items-center justify-center gap-1.5 rounded-xl bg-indigo-600 px-3.5 py-2 text-xs font-semibold text-white shadow-xs transition hover:bg-indigo-700 sm:self-center"
            >
                <span>Buka MBKM UNIMMA</span>
                <ExternalLink class="h-3.5 w-3.5" aria-hidden="true" />
            </a>
        </div>
    </div>
</template>
