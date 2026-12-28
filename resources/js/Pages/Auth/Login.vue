<script setup>
import { ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Eye, EyeOff, Loader2, Lock, LogIn, Mail, ShieldCheck, UserRound } from 'lucide-vue-next';
import GuestLayout from '@/Layouts/GuestLayout.vue';

const props = defineProps({
    demoAccounts: { type: Array, default: () => [] },
});

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const showPassword = ref(false);
const activeDemo = ref(null);

function fillDemo(account) {
    form.email = account.email;
    form.password = account.password;
    form.clearErrors();
    activeDemo.value = account.email;
}

function submit() {
    form.post('/login', {
        onFinish: () => form.reset('password'),
    });
}
</script>

<template>
    <Head title="Masuk" />

    <GuestLayout
        title="Masuk ke akun Anda"
        subtitle="Gunakan email dan kata sandi yang terdaftar. Pemilik dan penyewa masuk melalui halaman yang sama."
    >
        <form class="space-y-5" @submit.prevent="submit">
            <div>
                <label for="email" class="form-label">Email</label>
                <div class="relative">
                    <Mail class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                    <input
                        id="email"
                        v-model="form.email"
                        type="email"
                        name="email"
                        autocomplete="username"
                        required
                        autofocus
                        placeholder="nama@email.com"
                        class="form-input pl-10"
                        :class="{ 'form-input-error': form.errors.email }"
                    />
                </div>
                <p v-if="form.errors.email" class="form-error">{{ form.errors.email }}</p>
            </div>

            <div>
                <div class="flex items-center justify-between">
                    <label for="password" class="form-label">Kata sandi</label>
                </div>
                <div class="relative">
                    <Lock class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                    <input
                        id="password"
                        v-model="form.password"
                        :type="showPassword ? 'text' : 'password'"
                        name="password"
                        autocomplete="current-password"
                        required
                        placeholder="••••••••"
                        class="form-input pl-10 pr-11"
                        :class="{ 'form-input-error': form.errors.password }"
                    />
                    <button
                        type="button"
                        class="absolute right-2 top-1/2 -translate-y-1/2 rounded-lg p-2 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600"
                        :aria-label="showPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                        @click="showPassword = !showPassword"
                    >
                        <component :is="showPassword ? EyeOff : Eye" class="h-4 w-4" />
                    </button>
                </div>
                <p v-if="form.errors.password" class="form-error">{{ form.errors.password }}</p>
            </div>

            <label class="flex cursor-pointer items-center gap-2.5 text-sm text-slate-600">
                <input v-model="form.remember" type="checkbox" class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500" />
                Ingat saya di perangkat ini
            </label>

            <button type="submit" class="btn-primary h-12 w-full text-base" :disabled="form.processing">
                <Loader2 v-if="form.processing" class="h-4 w-4 animate-spin" />
                <LogIn v-else class="h-4 w-4" />
                Masuk
            </button>
        </form>

        <p class="mt-6 text-center text-sm text-slate-500">
            Belum punya akun penyewa?
            <Link href="/register" class="font-bold text-emerald-700 transition hover:text-emerald-800">Daftar di sini</Link>
        </p>

        <!-- Akun demo -->
        <div v-if="demoAccounts.length" class="mt-8 rounded-2xl border border-dashed border-slate-300 bg-slate-50/80 p-4">
            <p class="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-slate-500">
                <ShieldCheck class="h-4 w-4 text-emerald-600" />
                Akun demo (klik untuk mengisi otomatis)
            </p>
            <div class="mt-3 grid gap-2 sm:grid-cols-2">
                <button
                    v-for="account in demoAccounts"
                    :key="account.email"
                    type="button"
                    class="flex items-start gap-2.5 rounded-xl border bg-white px-3 py-2.5 text-left transition hover:border-emerald-400 hover:shadow-sm"
                    :class="activeDemo === account.email ? 'border-emerald-500 ring-2 ring-emerald-500/20' : 'border-slate-200'"
                    @click="fillDemo(account)"
                >
                    <UserRound class="mt-0.5 h-4 w-4 shrink-0 text-emerald-600" />
                    <span class="min-w-0">
                        <span class="block text-sm font-bold text-slate-800">{{ account.role }}</span>
                        <span class="block truncate text-xs text-slate-500">{{ account.email }}</span>
                        <span class="block text-xs text-slate-400">sandi: {{ account.password }}</span>
                    </span>
                </button>
            </div>
        </div>
    </GuestLayout>
</template>
