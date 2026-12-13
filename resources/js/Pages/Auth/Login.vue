<script setup>
import { ref } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import { Eye, EyeOff, Lock, LogIn, Mail } from 'lucide-vue-next';
import GuestLayout from '@/Layouts/GuestLayout.vue';

defineProps({
    status: {
        type: String,
        default: null,
    },
});

const showPassword = ref(false);

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const submit = () => {
    form.post(route('login.store'), {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <Head title="Masuk" />

    <GuestLayout>
        <div class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-sm sm:p-8">
            <div class="mb-6">
                <h2 class="text-xl font-bold tracking-tight text-slate-900 sm:text-2xl">
                    Masuk ke GASPOL
                </h2>
                <p class="mt-1 text-sm text-slate-500">
                    Gunakan akun institusi atau akun yang terdaftar pada Program Studi Teknik Informatika S1.
                </p>
            </div>

            <div
                v-if="status"
                role="status"
                class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800"
            >
                {{ status }}
            </div>

            <form method="POST" :action="route('login.store')" class="space-y-5" @submit.prevent="submit" novalidate>
                <div>
                    <label for="email" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Alamat Email <span class="text-rose-600" aria-hidden="true">*</span>
                    </label>
                    <div class="relative">
                        <Mail class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" aria-hidden="true" />
                        <input
                            id="email"
                            v-model="form.email"
                            name="email"
                            type="email"
                            required
                            autofocus
                            autocomplete="username"
                            autocorrect="off"
                            autocapitalize="none"
                            spellcheck="false"
                            enterkeyhint="next"
                            placeholder="nama@unimma.ac.id"
                            :aria-invalid="Boolean(form.errors.email)"
                            :aria-describedby="form.errors.email ? 'email-error' : undefined"
                            class="block w-full rounded-xl border bg-white py-2.5 pl-10 pr-3.5 text-sm text-slate-900 shadow-2xs transition placeholder:text-slate-400"
                            :class="
                                form.errors.email
                                    ? 'border-rose-400 focus:border-rose-500 focus:ring-2 focus:ring-rose-500/20'
                                    : 'border-slate-300 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20'
                            "
                            @input="form.clearErrors('email')"
                        />
                    </div>
                    <p
                        v-if="form.errors.email"
                        id="email-error"
                        role="alert"
                        class="mt-1.5 text-xs font-medium text-rose-600"
                    >
                        {{ form.errors.email }}
                    </p>
                </div>

                <div>
                    <label for="password" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Kata Sandi <span class="text-rose-600" aria-hidden="true">*</span>
                    </label>
                    <div class="relative">
                        <Lock class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" aria-hidden="true" />
                        <input
                            id="password"
                            v-model="form.password"
                            name="password"
                            :type="showPassword ? 'text' : 'password'"
                            required
                            autocomplete="current-password"
                            enterkeyhint="done"
                            placeholder="Masukkan kata sandi"
                            :aria-invalid="Boolean(form.errors.password)"
                            :aria-describedby="form.errors.password ? 'password-error' : undefined"
                            class="block w-full rounded-xl border bg-white py-2.5 pl-10 pr-11 text-sm text-slate-900 shadow-2xs transition placeholder:text-slate-400"
                            :class="
                                form.errors.password
                                    ? 'border-rose-400 focus:border-rose-500 focus:ring-2 focus:ring-rose-500/20'
                                    : 'border-slate-300 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20'
                            "
                            @input="form.clearErrors('password')"
                        />
                        <button
                            type="button"
                            class="absolute right-2 top-1/2 inline-flex h-8 w-8 -translate-y-1/2 items-center justify-center rounded-lg text-slate-500 transition hover:bg-slate-100 hover:text-slate-700"
                            :aria-pressed="showPassword"
                            :aria-label="showPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                            @click="showPassword = !showPassword"
                        >
                            <EyeOff v-if="showPassword" class="h-4 w-4" aria-hidden="true" />
                            <Eye v-else class="h-4 w-4" aria-hidden="true" />
                        </button>
                    </div>
                    <p
                        v-if="form.errors.password"
                        id="password-error"
                        role="alert"
                        class="mt-1.5 text-xs font-medium text-rose-600"
                    >
                        {{ form.errors.password }}
                    </p>
                </div>

                <div class="flex items-center justify-between">
                    <label for="remember" class="inline-flex cursor-pointer items-center gap-2.5 text-sm text-slate-600">
                        <input
                            id="remember"
                            v-model="form.remember"
                            name="remember"
                            type="checkbox"
                            class="h-4 w-4 rounded border-slate-300 accent-indigo-600"
                        />
                        <span>Ingat sesi saya</span>
                    </label>
                </div>

                <button
                    type="submit"
                    :disabled="form.processing"
                    class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-indigo-600 px-4 py-3 text-sm font-semibold text-white shadow-xs transition hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-60"
                >
                    <LogIn class="h-4 w-4" aria-hidden="true" />
                    <span>{{ form.processing ? 'Memverifikasi...' : 'Masuk ke Sistem' }}</span>
                </button>
            </form>
        </div>

        <p class="mt-6 text-center text-xs leading-relaxed text-slate-500">
            Mengalami kendala login atau akun belum terdaftar? Hubungi Admin Program Studi Teknik Informatika S1 UNIMMA.
        </p>
    </GuestLayout>
</template>
