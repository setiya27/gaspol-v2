<script setup>
import { GraduationCap, ShieldCheck } from 'lucide-vue-next';
import { useAuth } from '@/Composables/useAuth';

const { appConfig } = useAuth();
</script>

<template>
    <div class="min-h-screen bg-slate-50 lg:grid lg:grid-cols-12">
        <!-- Left Institutional Panel -->
        <aside class="relative hidden overflow-hidden bg-slate-900 text-white lg:col-span-5 lg:flex lg:flex-col lg:justify-between lg:p-10 xl:p-14">
            <div
                class="pointer-events-none absolute inset-0 opacity-20"
                style="background-image: radial-gradient(circle at 20% 20%, #6366f1 0%, transparent 45%), radial-gradient(circle at 80% 80%, #10b981 0%, transparent 40%);"
                aria-hidden="true"
            />

            <div class="relative z-10 flex items-center gap-3">
                <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-indigo-500/20 text-indigo-300 ring-1 ring-indigo-400/30">
                    <GraduationCap class="h-6 w-6" aria-hidden="true" />
                </div>
                <div>
                    <p class="text-sm font-bold tracking-wide text-white">GASPOL</p>
                    <p class="text-xs text-slate-400">Teknik Informatika S1 — UNIMMA</p>
                </div>
            </div>

            <div class="relative z-10 my-auto space-y-6">
                <span class="inline-flex items-center gap-2 rounded-full bg-indigo-500/15 px-3 py-1 text-xs font-medium text-indigo-200 ring-1 ring-indigo-400/30">
                    <ShieldCheck class="h-3.5 w-3.5" aria-hidden="true" />
                    Sistem Informasi Internal Program Studi
                </span>

                <h1 class="text-3xl font-bold leading-tight tracking-tight text-white xl:text-4xl">
                    Gerakan Akselerasi Studi &amp; Publikasi untuk Optimalisasi Kelulusan
                </h1>

                <p class="text-sm leading-relaxed text-slate-300">
                    Platform terpusat untuk pendaftaran internal, penetapan dosen pembimbing, pencatatan logbook pendampingan akademik, monitoring progres publikasi ilmiah, dan evaluasi kesiapan rekognisi sebelum pengajuan formal di MBKM UNIMMA.
                </p>

                <dl class="grid grid-cols-2 gap-4 border-t border-slate-800 pt-6">
                    <div>
                        <dt class="text-xs font-medium text-slate-400">Acuan Pedoman</dt>
                        <dd class="mt-1 font-mono text-xs text-slate-200">
                            {{ appConfig.policy_reference || 'Form/Unimma/STD/04.01-03.01' }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-slate-400">Portal Formal Universitas</dt>
                        <dd class="mt-1 text-xs text-indigo-300">
                            <a
                                :href="appConfig.mbkm_url || 'https://mbkm.unimma.ac.id/'"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="underline decoration-indigo-400/50 underline-offset-4 hover:text-indigo-200"
                            >
                                mbkm.unimma.ac.id
                            </a>
                        </dd>
                    </div>
                </dl>
            </div>

            <p class="relative z-10 text-xs text-slate-500">
                &copy; {{ new Date().getFullYear() }} Program Studi Teknik Informatika S1, Fakultas Teknik, Universitas Muhammadiyah Magelang.
            </p>
        </aside>

        <!-- Right Auth Container -->
        <main class="flex min-h-screen flex-col justify-center px-4 py-10 sm:px-6 lg:col-span-7 lg:px-12 xl:px-20">
            <div class="mx-auto w-full max-w-md">
                <!-- Mobile brand header -->
                <div class="mb-8 flex items-center gap-3 lg:hidden">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-600 text-white shadow-sm">
                        <GraduationCap class="h-5 w-5" aria-hidden="true" />
                    </div>
                    <div>
                        <p class="text-base font-bold text-slate-900">Sistem Informasi GASPOL</p>
                        <p class="text-xs text-slate-500">Teknik Informatika S1 — UNIMMA</p>
                    </div>
                </div>

                <slot />
            </div>
        </main>
    </div>
</template>
