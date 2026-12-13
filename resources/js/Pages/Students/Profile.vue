<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowRight, IdCard, Save } from 'lucide-vue-next';
import AppLayout from '@/Layouts/AppLayout.vue';

const props = defineProps({
    student: { type: Object, default: null },
    defaultEmail: { type: String, required: true },
    defaultPhone: { type: String, default: '' },
});

const form = useForm({
    nim: props.student?.nim ?? '',
    program_studi: props.student?.program_studi ?? 'Teknik Informatika S1',
    angkatan: props.student?.angkatan ?? new Date().getFullYear() - 3,
    semester: props.student?.semester ?? 6,
    kelas: props.student?.kelas ?? '',
    institution_email: props.student?.institution_email ?? props.defaultEmail,
    phone: props.student?.phone ?? props.defaultPhone,
    gpa: props.student?.gpa ?? '',
});

const submit = () => {
    form.put(route('student.profile.update'), { preserveScroll: true });
};
</script>

<template>
    <Head title="Profil Akademik Mahasiswa" />

    <AppLayout title="Profil Akademik Mahasiswa">
        <div class="mx-auto max-w-3xl space-y-6">
            <section class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs">
                <div class="mb-6 flex flex-col gap-3 border-b border-slate-100 pb-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-center gap-3">
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600">
                            <IdCard class="h-5 w-5" aria-hidden="true" />
                        </div>
                        <div>
                            <h2 class="text-base font-semibold text-slate-900">Data Akademik Mahasiswa</h2>
                            <p class="text-xs text-slate-500">Data ini wajib dilengkapi sebelum mengajukan pendaftaran internal GASPOL.</p>
                        </div>
                    </div>

                    <Link
                        :href="route('registrations.index')"
                        class="inline-flex items-center gap-1.5 text-xs font-semibold text-indigo-600 hover:text-indigo-700"
                    >
                        <span>Ke Pendaftaran GASPOL</span>
                        <ArrowRight class="h-3.5 w-3.5" aria-hidden="true" />
                    </Link>
                </div>

                <form class="space-y-4" @submit.prevent="submit">
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="st-nim" class="mb-1 block text-sm font-medium text-slate-700">NIM *</label>
                            <input id="st-nim" v-model="form.nim" type="text" required placeholder="Contoh: 2205040001" class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm" />
                            <p v-if="form.errors.nim" role="alert" class="mt-1 text-xs text-rose-600">{{ form.errors.nim }}</p>
                        </div>
                        <div>
                            <label for="st-prodi" class="mb-1 block text-sm font-medium text-slate-700">Program Studi *</label>
                            <input id="st-prodi" v-model="form.program_studi" type="text" required class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm" />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                        <div>
                            <label for="st-angkatan" class="mb-1 block text-sm font-medium text-slate-700">Angkatan *</label>
                            <input id="st-angkatan" v-model="form.angkatan" type="number" min="2015" max="2030" required class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm" />
                            <p v-if="form.errors.angkatan" role="alert" class="mt-1 text-xs text-rose-600">{{ form.errors.angkatan }}</p>
                        </div>
                        <div>
                            <label for="st-semester" class="mb-1 block text-sm font-medium text-slate-700">Semester Saat Ini *</label>
                            <input id="st-semester" v-model="form.semester" type="number" min="1" max="14" required class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm" />
                            <p v-if="form.errors.semester" role="alert" class="mt-1 text-xs text-rose-600">{{ form.errors.semester }}</p>
                        </div>
                        <div>
                            <label for="st-kelas" class="mb-1 block text-sm font-medium text-slate-700">Kelas</label>
                            <input id="st-kelas" v-model="form.kelas" type="text" placeholder="Contoh: TI-7A" class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm" />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                        <div>
                            <label for="st-gpa" class="mb-1 block text-sm font-medium text-slate-700">IPK Terakhir</label>
                            <input id="st-gpa" v-model="form.gpa" type="number" step="0.01" min="0" max="4" placeholder="Contoh: 3.65" class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm" />
                            <p v-if="form.errors.gpa" role="alert" class="mt-1 text-xs text-rose-600">{{ form.errors.gpa }}</p>
                        </div>
                        <div>
                            <label for="st-email" class="mb-1 block text-sm font-medium text-slate-700">Email Institusi</label>
                            <input id="st-email" v-model="form.institution_email" type="email" class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm" />
                        </div>
                        <div>
                            <label for="st-phone" class="mb-1 block text-sm font-medium text-slate-700">Nomor Kontak / WA</label>
                            <input id="st-phone" v-model="form.phone" type="tel" inputmode="tel" placeholder="08xxxxxxxxxx" class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm" />
                        </div>
                    </div>

                    <div class="pt-2">
                        <button type="submit" :disabled="form.processing" class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white shadow-xs hover:bg-indigo-700 disabled:opacity-60">
                            <Save class="h-4 w-4" aria-hidden="true" />
                            <span>{{ form.processing ? 'Menyimpan...' : 'Simpan Profil Akademik' }}</span>
                        </button>
                    </div>
                </form>
            </section>
        </div>
    </AppLayout>
</template>
