<script setup>
import { ref } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import { Eye, EyeOff, KeyRound, Save, UserCheck } from 'lucide-vue-next';
import AppLayout from '@/Layouts/AppLayout.vue';
import { useAuth } from '@/Composables/useAuth';

const props = defineProps({
    profile: {
        type: Object,
        required: true,
    },
});

const { formatDateTime } = useAuth();

const showCurrent = ref(false);
const showNew = ref(false);

const profileForm = useForm({
    name: props.profile.name,
    email: props.profile.email,
    phone: props.profile.phone ?? '',
});

const passwordForm = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

const submitProfile = () => {
    profileForm.put(route('profile.update'), {
        preserveScroll: true,
    });
};

const submitPassword = () => {
    passwordForm.put(route('profile.password.update'), {
        preserveScroll: true,
        onSuccess: () => passwordForm.reset(),
    });
};
</script>

<template>
    <Head title="Profil Akun" />

    <AppLayout title="Profil Akun">
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <!-- Profile Details -->
            <section class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs">
                <div class="mb-5 flex items-center gap-3 border-b border-slate-100 pb-4">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600">
                        <UserCheck class="h-5 w-5" aria-hidden="true" />
                    </div>
                    <div>
                        <h2 id="profile-heading" class="text-base font-semibold text-slate-900">
                            Informasi Akun
                        </h2>
                        <p class="text-xs text-slate-500">
                            Peran: {{ profile.role_label }} &middot; Login terakhir: {{ formatDateTime(profile.last_login_at) }}
                        </p>
                    </div>
                </div>

                <form aria-labelledby="profile-heading" class="space-y-4" @submit.prevent="submitProfile">
                    <div>
                        <label for="profile-name" class="mb-1.5 block text-sm font-medium text-slate-700">
                            Nama Lengkap <span class="text-rose-600" aria-hidden="true">*</span>
                        </label>
                        <input
                            id="profile-name"
                            v-model="profileForm.name"
                            name="name"
                            type="text"
                            required
                            autocomplete="name"
                            :aria-invalid="Boolean(profileForm.errors.name)"
                            class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                        />
                        <p v-if="profileForm.errors.name" role="alert" class="mt-1 text-xs font-medium text-rose-600">
                            {{ profileForm.errors.name }}
                        </p>
                    </div>

                    <div>
                        <label for="profile-email" class="mb-1.5 block text-sm font-medium text-slate-700">
                            Alamat Email <span class="text-rose-600" aria-hidden="true">*</span>
                        </label>
                        <input
                            id="profile-email"
                            v-model="profileForm.email"
                            name="email"
                            type="email"
                            required
                            autocomplete="email"
                            autocorrect="off"
                            autocapitalize="none"
                            spellcheck="false"
                            :aria-invalid="Boolean(profileForm.errors.email)"
                            class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                        />
                        <p v-if="profileForm.errors.email" role="alert" class="mt-1 text-xs font-medium text-rose-600">
                            {{ profileForm.errors.email }}
                        </p>
                    </div>

                    <div>
                        <label for="profile-phone" class="mb-1.5 block text-sm font-medium text-slate-700">
                            Nomor Kontak (Opsional)
                        </label>
                        <input
                            id="profile-phone"
                            v-model="profileForm.phone"
                            name="phone"
                            type="tel"
                            inputmode="tel"
                            autocomplete="tel"
                            placeholder="08xxxxxxxxxx"
                            :aria-invalid="Boolean(profileForm.errors.phone)"
                            class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                        />
                        <p v-if="profileForm.errors.phone" role="alert" class="mt-1 text-xs font-medium text-rose-600">
                            {{ profileForm.errors.phone }}
                        </p>
                    </div>

                    <div class="pt-2">
                        <button
                            type="submit"
                            :disabled="profileForm.processing"
                            class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-indigo-700 disabled:opacity-60"
                        >
                            <Save class="h-4 w-4" aria-hidden="true" />
                            <span>{{ profileForm.processing ? 'Menyimpan...' : 'Simpan Perubahan' }}</span>
                        </button>
                    </div>
                </form>
            </section>

            <!-- Password Update -->
            <section class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs">
                <div class="mb-5 flex items-center gap-3 border-b border-slate-100 pb-4">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-amber-50 text-amber-700">
                        <KeyRound class="h-5 w-5" aria-hidden="true" />
                    </div>
                    <div>
                        <h2 id="password-heading" class="text-base font-semibold text-slate-900">
                            Ubah Kata Sandi
                        </h2>
                        <p class="text-xs text-slate-500">
                            Gunakan minimal 8 karakter dengan kombinasi huruf dan angka.
                        </p>
                    </div>
                </div>

                <form aria-labelledby="password-heading" class="space-y-4" @submit.prevent="submitPassword">
                    <div>
                        <label for="current-password" class="mb-1.5 block text-sm font-medium text-slate-700">
                            Kata Sandi Saat Ini <span class="text-rose-600" aria-hidden="true">*</span>
                        </label>
                        <div class="relative">
                            <input
                                id="current-password"
                                v-model="passwordForm.current_password"
                                name="current_password"
                                :type="showCurrent ? 'text' : 'password'"
                                required
                                autocomplete="current-password"
                                class="block w-full rounded-xl border border-slate-300 py-2.5 pl-3.5 pr-11 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                            />
                            <button
                                type="button"
                                class="absolute right-2 top-1/2 inline-flex h-8 w-8 -translate-y-1/2 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100"
                                :aria-pressed="showCurrent"
                                aria-label="Tampilkan atau sembunyikan kata sandi saat ini"
                                @click="showCurrent = !showCurrent"
                            >
                                <EyeOff v-if="showCurrent" class="h-4 w-4" aria-hidden="true" />
                                <Eye v-else class="h-4 w-4" aria-hidden="true" />
                            </button>
                        </div>
                        <p v-if="passwordForm.errors.current_password" role="alert" class="mt-1 text-xs font-medium text-rose-600">
                            {{ passwordForm.errors.current_password }}
                        </p>
                    </div>

                    <div>
                        <label for="new-password" class="mb-1.5 block text-sm font-medium text-slate-700">
                            Kata Sandi Baru <span class="text-rose-600" aria-hidden="true">*</span>
                        </label>
                        <div class="relative">
                            <input
                                id="new-password"
                                v-model="passwordForm.password"
                                name="password"
                                :type="showNew ? 'text' : 'password'"
                                required
                                minlength="8"
                                autocomplete="new-password"
                                class="block w-full rounded-xl border border-slate-300 py-2.5 pl-3.5 pr-11 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                            />
                            <button
                                type="button"
                                class="absolute right-2 top-1/2 inline-flex h-8 w-8 -translate-y-1/2 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100"
                                :aria-pressed="showNew"
                                aria-label="Tampilkan atau sembunyikan kata sandi baru"
                                @click="showNew = !showNew"
                            >
                                <EyeOff v-if="showNew" class="h-4 w-4" aria-hidden="true" />
                                <Eye v-else class="h-4 w-4" aria-hidden="true" />
                            </button>
                        </div>
                        <p v-if="passwordForm.errors.password" role="alert" class="mt-1 text-xs font-medium text-rose-600">
                            {{ passwordForm.errors.password }}
                        </p>
                    </div>

                    <div>
                        <label for="new-password-confirm" class="mb-1.5 block text-sm font-medium text-slate-700">
                            Konfirmasi Kata Sandi Baru <span class="text-rose-600" aria-hidden="true">*</span>
                        </label>
                        <input
                            id="new-password-confirm"
                            v-model="passwordForm.password_confirmation"
                            name="password_confirmation"
                            :type="showNew ? 'text' : 'password'"
                            required
                            minlength="8"
                            autocomplete="new-password"
                            class="block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                        />
                    </div>

                    <div class="pt-2">
                        <button
                            type="submit"
                            :disabled="passwordForm.processing"
                            class="inline-flex items-center gap-2 rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-slate-800 disabled:opacity-60"
                        >
                            <KeyRound class="h-4 w-4" aria-hidden="true" />
                            <span>{{ passwordForm.processing ? 'Memperbarui...' : 'Perbarui Kata Sandi' }}</span>
                        </button>
                    </div>
                </form>
            </section>
        </div>
    </AppLayout>
</template>
